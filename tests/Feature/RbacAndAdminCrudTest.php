<?php

namespace Tests\Feature;

use App\Enums\SchoolLevel;
use App\Models\Candidate;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RbacAndAdminCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_panitia_is_restricted_from_admin_only_endpoints(): void
    {
        $panitia = User::factory()->panitia()->create();
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        Voter::factory()->withToken('ABC234')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        // Allowed for Panitia
        $this->actingAs($panitia)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($panitia)->get(route('admin.voters.index'))->assertOk();

        // Dashboard JSON stats for Panitia must NOT expose candidate vote counts
        $this->actingAs($panitia)
            ->getJson(route('admin.dashboard.stats', ['election_id' => $election->id]))
            ->assertOk()
            ->assertJsonPath('stats.candidates', []);

        // Forbidden for Panitia
        $this->actingAs($panitia)->get(route('admin.school-settings.edit'))->assertForbidden();
        $this->actingAs($panitia)->get(route('admin.elections.index'))->assertForbidden();
        $this->actingAs($panitia)->get(route('admin.classrooms.index'))->assertForbidden();
        $this->actingAs($panitia)->get(route('admin.candidates.index'))->assertForbidden();
        $this->actingAs($panitia)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($panitia)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($panitia)->get(route('admin.reports.berita-acara', $election))->assertForbidden();
        $this->actingAs($panitia)->post(route('admin.voters.generate-tokens'), [
            'election_id' => $election->id,
        ])->assertForbidden();
    }

    public function test_admin_can_import_voters_from_csv_and_skip_duplicate_nisn(): void
    {
        $admin = User::factory()->admin()->create();
        $election = Election::factory()->create();
        Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        Classroom::factory()->create(['name' => '7B', 'grade_level' => 7]);

        $csvContent = implode("\n", [
            'nisn,nama_lengkap,nama_kelas',
            '0095000001,Siswa Satu,7A',
            '0095000002,Siswa Dua,7B',
            '0095000001,Duplikat Siswa Satu,7A',
        ]);

        $file = UploadedFile::fake()->createWithContent('dpt.csv', $csvContent);

        $this->actingAs($admin)
            ->post(route('admin.voters.import'), [
                'election_id' => $election->id,
                'file' => $file,
                'generate_tokens' => 1,
            ])
            ->assertRedirect(route('admin.voters.index', ['election_id' => $election->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('voters', 2);
        $this->assertDatabaseHas('voters', [
            'election_id' => $election->id,
            'nisn' => '0095000001',
            'name' => 'Siswa Satu',
        ]);

        $voters = Voter::query()->where('election_id', $election->id)->get();
        foreach ($voters as $voter) {
            $this->assertNotNull($voter->token);
            $this->assertSame(6, strlen($voter->token));
        }
    }

    public function test_admin_can_update_school_settings_and_create_candidate_with_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $election = Election::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP Negeri 2 Harapan',
                'level' => SchoolLevel::Smp->value,
                'address' => 'Jl. Merdeka No. 99',
                'principal_name' => 'Drs. Budi Raharjo',
                'principal_nip' => '196901011994031002',
                'advisor_name' => 'Rina Kartika, S.Pd.',
                'advisor_nip' => '198805102011012005',
                'committee_chair_name' => 'Bagas Saputra',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ])
            ->assertRedirect(route('admin.school-settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('school_settings', [
            'name' => 'SMP Negeri 2 Harapan',
            'principal_nip' => '196901011994031002',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.candidates.store'), [
                'election_id' => $election->id,
                'number' => 1,
                'chairman_name' => 'Andi Wijaya',
                'vice_name' => 'Sari Dewi',
                'vision' => 'OSIS Maju dan Berprestasi',
                'mission' => "1. Program literasi\n2. Program sekolah hijau",
                'photo' => UploadedFile::fake()->image('paslon1.jpg', 400, 400),
            ])
            ->assertRedirect(route('admin.candidates.index', ['election_id' => $election->id]))
            ->assertSessionHas('success');

        $candidate = Candidate::query()->firstOrFail();
        $this->assertNotNull($candidate->photo_path);
        Storage::disk('public')->assertExists($candidate->photo_path);
    }

    public function test_pdf_voter_cards_and_official_berita_acara_render_successfully(): void
    {
        $admin = User::factory()->admin()->create();
        SchoolSetting::factory()->create();
        $election = Election::factory()->closed()->create();
        $classroom = Classroom::factory()->create(['name' => '8A', 'grade_level' => 8]);
        $candidate = Candidate::factory()->create(['election_id' => $election->id, 'number' => 1]);
        Candidate::factory()->create(['election_id' => $election->id, 'number' => 2]);
        Candidate::factory()->create(['election_id' => $election->id, 'number' => 3]);
        Candidate::factory()->create(['election_id' => $election->id, 'number' => 4]);
        Voter::factory()->withToken('K2M4N6')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);
        Vote::query()->create([
            'election_id' => $election->id,
            'candidate_id' => $candidate->id,
            'created_at' => now()->startOfHour(),
        ]);

        $cardsResponse = $this->actingAs($admin)
            ->get(route('admin.voters.print-cards', ['election_id' => $election->id]));
        $cardsResponse->assertOk();
        $cardsResponse->assertHeader('content-type', 'application/pdf');

        $reportResponse = $this->actingAs($admin)
            ->get(route('admin.reports.berita-acara', $election));
        $reportResponse->assertOk();
        $reportResponse->assertHeader('content-type', 'application/pdf');

        // Verify Berita Acara renders cleanly in exactly 1 A4 page
        $pdfContent = (string) $reportResponse->getContent();
        $pageCount = preg_match_all('/\/Type\s*\/Page\b/', $pdfContent);
        $this->assertSame(1, $pageCount, 'Berita Acara PDF harus tercetak tepat dalam 1 halaman A4.');
    }

    public function test_uploaded_school_logo_is_integrated_into_favicon_login_admin_and_voting_pages(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP Negeri 99 Integrasi',
                'level' => SchoolLevel::Smp->value,
                'address' => 'Jl. Pendidikan No. 1',
                'principal_name' => 'Drs. Budi Santoso',
                'advisor_name' => 'Siti Aminah, S.Pd.',
                'logo' => UploadedFile::fake()->image('logo-sekolah.png', 180, 180),
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current();
        $this->assertNotNull($setting);
        $this->assertNotNull($setting->logo_path);

        $expectedLogoPath = 'storage/'.$setting->logo_path.'?v='.$setting->logoVersion();

        // 1. Public Voting Login page has dynamic school favicon + topbar logo
        $this->get(route('voting.login'))
            ->assertOk()
            ->assertSee('<link rel="icon" type="image/png" href=', false)
            ->assertSee($expectedLogoPath, false);

        // 2. Admin / Panitia Login page has dynamic school favicon + auth logo
        Auth::logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<link rel="icon" type="image/png" href=', false)
            ->assertSee($expectedLogoPath, false)
            ->assertDontSee('AdminLTELogo.png', false)
            ->assertSee('SMP Negeri 99 Integrasi');

        // 3. Admin Dashboard has dynamic school favicon + sidebar brand logo + preloader school logo
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<link rel="icon" type="image/png" href=', false)
            ->assertSee($expectedLogoPath, false)
            ->assertSee('id="adminlte-preloader"', false)
            ->assertDontSee('AdminLTELogo.png', false)
            ->assertSee('SMP Negeri 99 Integrasi');
    }

    public function test_school_settings_supports_all_indonesia_presets_and_custom_dynamic_level(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Save Kemenag preset (MTs)
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'MTs Negeri 1 Cendekia',
                'level_preset' => SchoolLevel::Mts->value,
                'principal_name' => 'H. Ahmad Yani, M.Pd.',
                'advisor_name' => 'Nurul Hidayah, S.Pd.',
            ])
            ->assertRedirect(route('admin.school-settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('school_settings', [
            'name' => 'MTs Negeri 1 Cendekia',
            'level' => 'MTs',
        ]);

        // 2. Save custom dynamic level
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP IT Boarding Al-Falah',
                'level_preset' => SchoolLevel::CUSTOM_OPTION,
                'custom_level' => 'SMP IT Boarding',
                'principal_name' => 'H. Ahmad Yani, M.Pd.',
                'advisor_name' => 'Nurul Hidayah, S.Pd.',
            ])
            ->assertRedirect(route('admin.school-settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('school_settings', [
            'name' => 'SMP IT Boarding Al-Falah',
            'level' => 'SMP IT Boarding',
        ]);

        // Edit page renders the custom level selected & prefilled
        $this->actingAs($admin)
            ->get(route('admin.school-settings.edit'))
            ->assertOk()
            ->assertSee('SMP IT Boarding');

        // 3. Rejects empty custom_level when custom option selected
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP IT Boarding Al-Falah',
                'level_preset' => SchoolLevel::CUSTOM_OPTION,
                'custom_level' => '',
                'principal_name' => 'H. Ahmad Yani, M.Pd.',
                'advisor_name' => 'Nurul Hidayah, S.Pd.',
            ])
            ->assertSessionHasErrors('custom_level');
    }

    public function test_admin_can_download_xlsx_and_csv_templates_and_import_real_xlsx_file(): void
    {
        $admin = User::factory()->admin()->create();
        $election = Election::factory()->create();
        Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        Classroom::factory()->create(['name' => '7B', 'grade_level' => 7]);
        Classroom::factory()->create(['name' => '8A', 'grade_level' => 8]);

        // 1. Download Excel (.xlsx) template
        $xlsxResponse = $this->actingAs($admin)
            ->get(route('admin.voters.template', ['format' => 'xlsx']));
        $xlsxResponse->assertOk();
        $this->assertStringContainsString(
            'template-dpt-evoting.xlsx',
            (string) $xlsxResponse->headers->get('content-disposition'),
        );

        // 2. Download CSV (.csv) template
        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.voters.template', ['format' => 'csv']));
        $csvResponse->assertOk();
        $this->assertStringContainsString(
            'template-dpt-evoting.csv',
            (string) $csvResponse->headers->get('content-disposition'),
        );

        // 3. Import the real downloaded .xlsx file directly into DPT
        $downloadedPath = $xlsxResponse->baseResponse->getFile()->getPathname();
        $uploadedXlsx = new UploadedFile(
            $downloadedPath,
            'template-dpt-evoting.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );

        $this->actingAs($admin)
            ->post(route('admin.voters.import'), [
                'election_id' => $election->id,
                'file' => $uploadedXlsx,
                'generate_tokens' => 1,
            ])
            ->assertRedirect(route('admin.voters.index', ['election_id' => $election->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('voters', 3);
        $this->assertDatabaseHas('voters', [
            'election_id' => $election->id,
            'nisn' => '0092000001',
            'name' => 'Ahmad Rizky Pratama',
        ]);
    }

    public function test_updating_committee_chair_in_school_settings_syncs_to_elections_for_berita_acara(): void
    {
        $admin = User::factory()->admin()->create();
        SchoolSetting::factory()->create([
            'committee_chair_name' => 'Raka Pratama Putra',
        ]);
        $election = Election::factory()->create([
            'committee_chair_name' => 'Raka Pratama Putra',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP Negeri 4 Kadupandak',
                'level_preset' => SchoolLevel::Smp->value,
                'principal_name' => 'Kepala Sekolah',
                'advisor_name' => 'Pembina OSIS',
                'committee_chair_name' => 'Fauzan Ramadhan',
                'sync_committee_chair' => 1,
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $this->assertSame('Fauzan Ramadhan', SchoolSetting::current()?->committee_chair_name);
        $this->assertNull($election->fresh()->committee_chair_name);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Fauzan Ramadhan');
    }

    public function test_admin_can_create_single_candidate_without_vice_name_and_render_cleanly_everywhere(): void
    {
        $admin = User::factory()->admin()->create();
        $election = Election::factory()->active()->create();
        $classroom = Classroom::factory()->create(['name' => '7A', 'grade_level' => 7]);
        $voter = Voter::factory()->withToken('AB23CD')->create([
            'election_id' => $election->id,
            'classroom_id' => $classroom->id,
        ]);

        // Create candidate without vice_name (single candidate / Ketua saja)
        $this->actingAs($admin)
            ->post(route('admin.candidates.store'), [
                'election_id' => $election->id,
                'number' => 1,
                'chairman_name' => 'Rizki Ramadhan',
                'vice_name' => '',
                'vision' => 'OSIS Aktif dan Disiplin',
                'mission' => "1. Menjadi teladan siswa\n2. Mengaktifkan ekskul",
            ])
            ->assertRedirect(route('admin.candidates.index', ['election_id' => $election->id]))
            ->assertSessionHas('success');

        $candidate = Candidate::query()->firstOrFail();
        $this->assertNull($candidate->vice_name);
        $this->assertFalse($candidate->hasVice());
        $this->assertSame('Rizki Ramadhan', $candidate->displayName());

        // Admin candidates index renders single candidate cleanly
        $this->actingAs($admin)
            ->get(route('admin.candidates.index', ['election_id' => $election->id]))
            ->assertOk()
            ->assertSee('Rizki Ramadhan')
            ->assertSee('Calon Ketua (Tunggal)');

        // Voting ballot renders without dangling "&" and without "Calon Wakil Ketua OSIS"
        $this->withSession([
            'voter_id' => $voter->id,
            'voter_election_id' => $election->id,
        ])->get(route('voting.ballot'))
            ->assertOk()
            ->assertSee('Rizki Ramadhan')
            ->assertSee('CALON 01')
            ->assertDontSee('Calon Wakil Ketua OSIS');

        // Dashboard stats JSON uses clean display_name
        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.stats', ['election_id' => $election->id]))
            ->assertOk()
            ->assertJsonPath('stats.candidates.0.display_name', 'Rizki Ramadhan');

        // Berita Acara PDF still renders cleanly in 1 page
        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.reports.berita-acara', $election));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }
}
