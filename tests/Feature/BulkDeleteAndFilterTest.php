<?php

namespace Tests\Feature;

use App\Enums\ElectionStatus;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkDeleteAndFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_classrooms_can_be_filtered_and_safely_bulk_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $election = Election::factory()->create();

        $emptyClassA = Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        $emptyClassB = Classroom::factory()->create(['name' => '7B', 'grade_level' => 7]);
        $occupiedClass = Classroom::factory()->create(['name' => '8A', 'grade_level' => 8]);

        Voter::factory()->create([
            'election_id' => $election->id,
            'classroom_id' => $occupiedClass->id,
        ]);

        // Filter by grade_level and allow-listed per_page
        $this->actingAs($admin)
            ->get(route('admin.classrooms.index', ['grade_level' => 7, 'per_page' => 10]))
            ->assertOk()
            ->assertSee('7A')
            ->assertSee('7B')
            ->assertDontSee('8A');

        // Bulk delete attempts to delete all 3, must delete only the 2 empty classrooms and keep occupiedClass
        $this->actingAs($admin)
            ->delete(route('admin.classrooms.bulk-destroy'), [
                'ids' => [$emptyClassA->id, $emptyClassB->id, $occupiedClass->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('classrooms', ['id' => $emptyClassA->id]);
        $this->assertDatabaseMissing('classrooms', ['id' => $emptyClassB->id]);
        $this->assertDatabaseHas('classrooms', ['id' => $occupiedClass->id]);
    }

    public function test_voters_can_be_filtered_by_token_status_and_safely_bulk_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $panitia = User::factory()->panitia()->create();
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);

        $unvotedWithToken = Voter::factory()->withToken('ABC234')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
            'name' => 'Siswa Bertoken',
        ]);
        $unvotedNoToken = Voter::factory()->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
            'token' => null,
            'name' => 'Siswa Tanpa Token',
        ]);
        $votedStudent = Voter::factory()->voted()->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
            'name' => 'Siswa Sudah Memilih',
        ]);

        // Filter by token_status = no_token
        $this->actingAs($admin)
            ->get(route('admin.voters.index', [
                'election_id' => $election->id,
                'token_status' => 'no_token',
                'per_page' => 10,
            ]))
            ->assertOk()
            ->assertSee('Siswa Tanpa Token')
            ->assertDontSee('Siswa Bertoken');

        // Panitia cannot bulk delete voters
        $this->actingAs($panitia)
            ->delete(route('admin.voters.bulk-destroy'), [
                'ids' => [$unvotedWithToken->id],
            ])
            ->assertForbidden();

        // While election is ACTIVE, even Admin CANNOT delete voters (single or bulk)
        $this->actingAs($admin)
            ->delete(route('admin.voters.destroy', $unvotedWithToken))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.voters.bulk-destroy'), [
                'ids' => [$unvotedWithToken->id, $unvotedNoToken->id, $votedStudent->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('voters', ['id' => $unvotedWithToken->id]);
        $this->assertDatabaseHas('voters', ['id' => $unvotedNoToken->id]);
        $this->assertDatabaseHas('voters', ['id' => $votedStudent->id]);

        // HOWEVER, while election is ACTIVE, bulk token reset IS allowed (for Admin & Panitia) on unvoted voters
        $this->actingAs($panitia)
            ->post(route('admin.voters.bulk-reset-tokens'), [
                'ids' => [$unvotedWithToken->id, $unvotedNoToken->id, $votedStudent->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotSame('ABC234', $unvotedWithToken->fresh()->token);
        $this->assertNotNull($unvotedNoToken->fresh()->token);
        $this->assertNull($votedStudent->fresh()->token);

        // Once the election is CLOSED, Admin CAN delete all selected DPT records (unvoted and voted)
        $election->update(['status' => ElectionStatus::Closed]);

        $this->actingAs($admin)
            ->delete(route('admin.voters.bulk-destroy'), [
                'ids' => [$unvotedWithToken->id, $unvotedNoToken->id, $votedStudent->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('voters', ['id' => $unvotedWithToken->id]);
        $this->assertDatabaseMissing('voters', ['id' => $unvotedNoToken->id]);
        $this->assertDatabaseMissing('voters', ['id' => $votedStudent->id]);
    }

    public function test_elections_bulk_delete_skips_active_election(): void
    {
        $admin = User::factory()->admin()->create();
        $active = Election::factory()->active()->create();
        $draft = Election::factory()->create();
        $closed = Election::factory()->closed()->create();

        $this->actingAs($admin)
            ->delete(route('admin.elections.bulk-destroy'), [
                'ids' => [$active->id, $draft->id, $closed->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('elections', ['id' => $active->id]);
        $this->assertDatabaseMissing('elections', ['id' => $draft->id]);
        $this->assertDatabaseMissing('elections', ['id' => $closed->id]);
    }

    public function test_users_bulk_delete_skips_currently_authenticated_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $panitia1 = User::factory()->panitia()->create();
        $panitia2 = User::factory()->panitia()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.bulk-destroy'), [
                'ids' => [$admin->id, $panitia1->id, $panitia2->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseMissing('users', ['id' => $panitia1->id]);
        $this->assertDatabaseMissing('users', ['id' => $panitia2->id]);
    }

    public function test_classrooms_supports_a_to_z_sorting_and_displays_gender_and_total_summary(): void
    {
        $admin = User::factory()->admin()->create();
        $election = Election::factory()->active()->create();

        $class7A = Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        $class7B = Classroom::factory()->create(['name' => '7B', 'grade_level' => 7]);
        $class9Z = Classroom::factory()->create(['name' => '9Z', 'grade_level' => 9]);

        // 7A: L = 3, P = 2 (Total = 5)
        Voter::factory()->count(3)->male()->create([
            'election_id' => $election->id,
            'classroom_id' => $class7A->id,
        ]);
        Voter::factory()->count(2)->female()->create([
            'election_id' => $election->id,
            'classroom_id' => $class7A->id,
        ]);

        // 7B: L = 1, P = 4 (Total = 5)
        Voter::factory()->count(1)->male()->create([
            'election_id' => $election->id,
            'classroom_id' => $class7B->id,
        ]);
        Voter::factory()->count(4)->female()->create([
            'election_id' => $election->id,
            'classroom_id' => $class7B->id,
        ]);

        // 9Z: L = 2, P = 1 (Total = 3)
        Voter::factory()->count(2)->male()->create([
            'election_id' => $election->id,
            'classroom_id' => $class9Z->id,
        ]);
        Voter::factory()->count(1)->female()->create([
            'election_id' => $election->id,
            'classroom_id' => $class9Z->id,
        ]);

        // Sort A-Z (7A -> 7B -> 9Z) and verify Grand Totals: L = 6, P = 7, Total = 13
        $ascResponse = $this->actingAs($admin)
            ->get(route('admin.classrooms.index', ['sort' => 'name_asc', 'election_id' => $election->id]));

        $ascResponse->assertOk()
            ->assertSeeInOrder(['7A', '7B', '9Z'])
            ->assertSee('L = 6')
            ->assertSee('P = 7')
            ->assertSee('13 siswa');

        // Sort Z-A (9Z -> 7B -> 7A)
        $descResponse = $this->actingAs($admin)
            ->get(route('admin.classrooms.index', ['sort' => 'name_desc', 'election_id' => $election->id]));

        $descResponse->assertOk()
            ->assertSeeInOrder(['9Z', '7B', '7A']);
    }
}
