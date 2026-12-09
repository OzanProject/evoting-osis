<?php

namespace Tests\Feature;

use App\Actions\Election\ChangeElectionStatusAction;
use App\Actions\Voter\GenerateTokenAction;
use App\Enums\ElectionStatus;
use App\Models\Candidate;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voter;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElectionAndTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_election_can_be_active_at_a_time(): void
    {
        $first = Election::factory()->active()->create(['title' => 'Pemilihan 2026']);
        $second = Election::factory()->create(['title' => 'Pemilihan 2027']);
        Candidate::factory()->create(['election_id' => $second->id, 'number' => 1]);

        $action = app(ChangeElectionStatusAction::class);

        $this->expectException(DomainException::class);
        try {
            $action->execute($second, ElectionStatus::Active);
        } finally {
            $this->assertSame(ElectionStatus::Active, $first->fresh()->status);
            $this->assertSame(ElectionStatus::Draft, $second->fresh()->status);
        }
    }

    public function test_cannot_activate_election_without_candidates(): void
    {
        $election = Election::factory()->create();
        $action = app(ChangeElectionStatusAction::class);

        $this->expectException(DomainException::class);
        $action->execute($election, ElectionStatus::Active);
    }

    public function test_generated_tokens_are_six_uppercase_chars_without_ambiguous_characters(): void
    {
        $generator = app(GenerateTokenAction::class);

        for ($i = 0; $i < 200; $i++) {
            $token = $generator->generateCode();
            $this->assertSame(6, strlen($token));
            $this->assertMatchesRegularExpression('/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}$/', $token);
            $this->assertDoesNotMatchRegularExpression('/[0O1IL]/', $token);
        }
    }

    public function test_bulk_token_generation_only_affects_unvoted_voters(): void
    {
        $election = Election::factory()->create();
        $classroom = Classroom::factory()->create();

        $unvoted = Voter::factory()->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
            'token' => null,
            'has_voted' => false,
        ]);

        $voted = Voter::factory()->voted()->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        $count = app(GenerateTokenAction::class)->generateBulkForElection($election);

        $this->assertSame(1, $count);
        $this->assertNotNull($unvoted->fresh()->token);
        $this->assertNull($voted->fresh()->token);
    }

    public function test_panitia_can_reset_token_for_unvoted_voter_but_not_voted_voter(): void
    {
        $panitia = User::factory()->panitia()->create();
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create();

        $unvoted = Voter::factory()->withToken('OLD234')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        $voted = Voter::factory()->voted()->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        $this->actingAs($panitia)
            ->post(route('admin.voters.reset-token', $unvoted))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotSame('OLD234', $unvoted->fresh()->token);
        $this->assertNotNull($unvoted->fresh()->token);

        $this->actingAs($panitia)
            ->post(route('admin.voters.reset-token', $voted))
            ->assertForbidden();
    }

    public function test_admin_can_reset_votes_on_closed_or_draft_election_but_not_while_active(): void
    {
        $admin = User::factory()->admin()->create();
        $panitia = User::factory()->panitia()->create();
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create();
        $candidate = Candidate::factory()->create(['election_id' => $election->id, 'number' => 1]);
        $voter = Voter::factory()->voted()->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        Vote::query()->create([
            'election_id' => $election->id,
            'candidate_id' => $candidate->id,
            'created_at' => now()->startOfHour(),
        ]);

        // Panitia is forbidden
        $this->actingAs($panitia)
            ->post(route('admin.elections.reset-votes', $election))
            ->assertForbidden();

        // Blocked while active
        $this->actingAs($admin)
            ->post(route('admin.elections.reset-votes', $election))
            ->assertRedirect(route('admin.elections.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('votes', 1);

        // Allowed once closed
        $election->update(['status' => ElectionStatus::Closed]);

        $this->actingAs($admin)
            ->post(route('admin.elections.reset-votes', $election))
            ->assertRedirect(route('admin.elections.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('votes', 0);
        $this->assertFalse($voter->fresh()->has_voted);
        $this->assertNull($voter->fresh()->voted_at);
    }
}
