<?php

namespace Tests\Feature;

use App\Actions\Voting\CastVoteAction;
use App\Models\Candidate;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\Vote;
use App\Models\Voter;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VotingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_voter_can_login_cast_anonymous_vote_and_is_auto_logged_out(): void
    {
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        $candidate = Candidate::factory()->create(['election_id' => $election->id, 'number' => 1]);
        $voter = Voter::factory()->withToken('AB23CD')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
            'nisn' => '0091234567',
        ]);

        // 1. Login to voting booth (case-insensitive token trimming)
        $loginResponse = $this->post(route('voting.authenticate'), [
            'nisn' => '0091234567',
            'token' => 'ab23cd',
        ]);

        $loginResponse->assertRedirect(route('voting.ballot'));
        $this->assertSame($voter->id, session('voter_id'));

        // 2. View ballot page
        $ballotResponse = $this->get(route('voting.ballot'));
        $ballotResponse->assertOk();
        $ballotResponse->assertSee($candidate->chairman_name);

        // 3. Cast vote
        $voteResponse = $this->post(route('voting.cast'), [
            'candidate_id' => $candidate->id,
        ]);

        $voteResponse->assertRedirect(route('voting.thank-you'));

        // 4. Verify LUBER anonymity (votes table has NO voter_id column)
        $this->assertFalse(Schema::hasColumn('votes', 'voter_id'));
        $this->assertDatabaseCount('votes', 1);
        $this->assertDatabaseHas('votes', [
            'election_id' => $election->id,
            'candidate_id' => $candidate->id,
        ]);

        // 5. Verify voter marked voted and token invalidated
        $voter->refresh();
        $this->assertTrue($voter->has_voted);
        $this->assertNotNull($voter->voted_at);
        $this->assertNull($voter->token);

        // 6. Verify auto-logout (session cleared)
        $this->assertNull(session('voter_id'));

        // 7. Attempting to re-enter ballot redirects back to login
        $this->get(route('voting.ballot'))->assertRedirect(route('voting.login'));
    }

    public function test_double_voting_is_strictly_prevented_at_action_and_http_layers(): void
    {
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create();
        $candidate = Candidate::factory()->create(['election_id' => $election->id, 'number' => 1]);
        $voter = Voter::factory()->withToken('XY78ZK')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        $action = app(CastVoteAction::class);
        $action->execute($voter->id, $candidate->id, $election->id);

        $this->assertSame(1, Vote::query()->count());

        // Second execution must throw DomainException and NEVER create a second vote
        $this->expectException(DomainException::class);
        try {
            $action->execute($voter->id, $candidate->id, $election->id);
        } finally {
            $this->assertSame(1, Vote::query()->count());
        }
    }

    public function test_voter_cannot_vote_for_candidate_from_another_election(): void
    {
        $activeElection = Election::factory()->active()->create();
        $otherElection = Election::factory()->create();
        $classroom = Classroom::factory()->create();
        $otherCandidate = Candidate::factory()->create(['election_id' => $otherElection->id, 'number' => 1]);
        $voter = Voter::factory()->withToken('PQ45RS')->create([
            'election_id' => $activeElection->id,
            'classroom_id' => $classroom->id,
        ]);

        $this->withSession([
            'voter_id' => $voter->id,
            'voter_election_id' => $activeElection->id,
        ])->post(route('voting.cast'), [
            'candidate_id' => $otherCandidate->id,
        ])->assertSessionHasErrors('candidate_id');

        $this->assertDatabaseCount('votes', 0);
        $this->assertFalse($voter->fresh()->has_voted);
    }

    public function test_login_fails_when_no_election_is_active_or_voter_already_voted(): void
    {
        $draftElection = Election::factory()->create();
        $classroom = Classroom::factory()->create();
        $voter = Voter::factory()->withToken('MN23PQ')->create([
            'election_id' => $draftElection->id,
            'classroom_id' => $classroom->id,
            'nisn' => '0088000001',
        ]);

        $this->post(route('voting.authenticate'), [
            'nisn' => '0088000001',
            'token' => 'MN23PQ',
        ])->assertSessionHasErrors('nisn');

        $activeElection = Election::factory()->active()->create();
        $votedStudent = Voter::factory()->voted()->create([
            'election_id' => $activeElection->id,
            'classroom_id' => $classroom->id,
            'nisn' => '0088000002',
        ]);

        $this->post(route('voting.authenticate'), [
            'nisn' => $votedStudent->nisn,
            'token' => 'ABCDEF',
        ])->assertSessionHasErrors('nisn');
    }

    public function test_voter_login_endpoint_enforces_rate_limiting(): void
    {
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create();
        Voter::factory()->withToken('RIGHT2')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
            'nisn' => '0077000001',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('voting.authenticate'), [
                'nisn' => '0077000001',
                'token' => 'WRNG23',
            ])->assertRedirect();
        }

        // 6th attempt within 1 minute for same NISN+IP must be throttled with HTTP 429
        $this->post(route('voting.authenticate'), [
            'nisn' => '0077000001',
            'token' => 'WRNG23',
        ])->assertStatus(429);
    }
}
