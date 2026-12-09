<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Voter\GenerateTokenAction;
use App\Actions\Voter\ImportVotersAction;
use App\Enums\ElectionStatus;
use App\Enums\Gender;
use App\Exports\VoterTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\VoterImportRequest;
use App\Http\Requests\VoterRequest;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\SchoolSetting;
use App\Models\Voter;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoterController extends Controller
{
    /** @var list<int> */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Voter::class);

        $elections = Election::query()->latest()->get();
        $selectedElectionId = $request->integer('election_id')
            ?: ($elections->firstWhere('status', ElectionStatus::Active)?->id ?? $elections->first()?->id);

        $classrooms = Classroom::query()
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $search = trim((string) $request->input('search', ''));
        $classroomId = $request->integer('classroom_id');
        $voteStatus = (string) $request->input('status', '');
        $tokenStatus = (string) $request->input('token_status', '');
        $perPage = $request->integer('per_page', 25);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 25;
        }

        $voters = Voter::query()
            ->with(['classroom', 'election'])
            ->when($selectedElectionId, fn ($q) => $q->where('election_id', $selectedElectionId))
            ->when($classroomId > 0, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($voteStatus === 'voted', fn ($q) => $q->where('has_voted', true))
            ->when($voteStatus === 'unvoted', fn ($q) => $q->where('has_voted', false))
            ->when($tokenStatus === 'has_token', fn ($q) => $q->whereNotNull('token'))
            ->when($tokenStatus === 'no_token', fn ($q) => $q->whereNull('token')->where('has_voted', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nisn', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('classroom_id')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $selectedElection = $elections->firstWhere('id', $selectedElectionId);

        return view('admin.voters.index', [
            'voters' => $voters,
            'elections' => $elections,
            'selectedElection' => $selectedElection,
            'classrooms' => $classrooms,
            'selectedElectionId' => $selectedElectionId,
            'selectedClassroomId' => $classroomId,
            'voteStatus' => $voteStatus,
            'tokenStatus' => $tokenStatus,
            'search' => $search,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Voter::class);

        $elections = Election::query()->latest()->get();

        return view('admin.voters.form', [
            'voter' => new Voter([
                'election_id' => $request->integer('election_id') ?: $elections->first()?->id,
            ]),
            'elections' => $elections,
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
            'genders' => Gender::cases(),
        ]);
    }

    public function store(VoterRequest $request): RedirectResponse
    {
        Gate::authorize('create', Voter::class);

        $voter = Voter::query()->create($request->validated());

        return redirect()
            ->route('admin.voters.index', ['election_id' => $voter->election_id])
            ->with('success', "Pemilih \"{$voter->name}\" berhasil ditambahkan ke DPT.");
    }

    public function edit(Voter $voter): View
    {
        Gate::authorize('update', $voter);

        return view('admin.voters.form', [
            'voter' => $voter,
            'elections' => Election::query()->latest()->get(),
            'classrooms' => Classroom::query()->orderBy('grade_level')->orderBy('name')->get(),
            'genders' => Gender::cases(),
        ]);
    }

    public function update(VoterRequest $request, Voter $voter): RedirectResponse
    {
        Gate::authorize('update', $voter);

        $voter->update($request->validated());

        return redirect()
            ->route('admin.voters.index', ['election_id' => $voter->election_id])
            ->with('success', 'Data pemilih berhasil diperbarui.');
    }

    public function destroy(Voter $voter): RedirectResponse
    {
        Gate::authorize('delete', $voter);

        $electionId = $voter->election_id;
        $voter->delete();
        Cache::forget("dashboard.stats.election.{$electionId}");

        return redirect()
            ->route('admin.voters.index', ['election_id' => $electionId])
            ->with('success', 'Data pemilih berhasil dihapus dari DPT.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('admin-only');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:voters,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deletedCount = 0;
        $skippedCount = 0;
        $affectedElectionIds = [];

        DB::transaction(function () use ($ids, &$deletedCount, &$skippedCount, &$affectedElectionIds): void {
            $voters = Voter::query()
                ->with('election:id,status')
                ->whereIn('id', $ids)
                ->get(['id', 'election_id', 'has_voted']);

            $deletableIds = [];
            foreach ($voters as $voter) {
                if ($voter->election->isActive()) {
                    $skippedCount++;
                } else {
                    $deletableIds[] = $voter->id;
                    $affectedElectionIds[$voter->election_id] = true;
                }
            }

            if (! empty($deletableIds)) {
                $deletedCount = Voter::query()->whereIn('id', $deletableIds)->delete();
            }
        });

        foreach (array_keys($affectedElectionIds) as $electionId) {
            Cache::forget("dashboard.stats.election.{$electionId}");
        }

        if ($deletedCount === 0 && $skippedCount > 0) {
            return redirect()
                ->back()
                ->with('error', 'Data siswa tidak dapat dihapus saat periode pemilihan sedang Aktif. Tutup periode terlebih dahulu jika ingin menghapus DPT.');
        }

        $message = "{$deletedCount} data pemilih berhasil dihapus dari DPT.";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} pemilih pada periode aktif dilewati.)";
        }

        return redirect()->back()->with('success', $message);
    }

    public function bulkResetTokens(Request $request, GenerateTokenAction $generateTokenAction): RedirectResponse
    {
        Gate::authorize('bulkResetTokens', Voter::class);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:voters,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $resetCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($ids, $generateTokenAction, &$resetCount, &$skippedCount): void {
            $voters = Voter::query()->whereIn('id', $ids)->get();

            foreach ($voters as $voter) {
                if ($voter->has_voted) {
                    $skippedCount++;
                } else {
                    $generateTokenAction->generateForVoter($voter);
                    $resetCount++;
                }
            }
        });

        if ($resetCount === 0 && $skippedCount > 0) {
            return redirect()
                ->back()
                ->with('error', 'Token tidak dapat di-reset karena seluruh pemilih yang dipilih sudah menggunakan hak suaranya.');
        }

        $message = "Berhasil mereset token baru untuk {$resetCount} pemilih terpilih.";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} pemilih dilewati karena sudah memilih.)";
        }

        return redirect()->back()->with('success', $message);
    }

    public function import(VoterImportRequest $request, ImportVotersAction $importVotersAction): RedirectResponse
    {
        Gate::authorize('import', Voter::class);

        /** @var Election $election */
        $election = Election::query()->findOrFail($request->integer('election_id'));

        $result = $importVotersAction->execute(
            election: $election,
            file: $request->file('file'),
            autoCreateClassrooms: $request->boolean('auto_create_classrooms'),
            generateTokensImmediately: $request->boolean('generate_tokens'),
        );

        $message = "Impor selesai: {$result['imported']} pemilih berhasil ditambahkan";

        if ($result['tokens_generated'] > 0) {
            $message .= ", {$result['tokens_generated']} token dibuat";
        }

        if ($result['duplicates'] > 0) {
            $message .= ", {$result['duplicates']} duplikat NISN dilewati";
        }

        $redirect = redirect()->route('admin.voters.index', ['election_id' => $election->id]);

        if (! empty($result['errors'])) {
            return $redirect
                ->with('success', $message.'.')
                ->with('import_errors', $result['errors']);
        }

        return $redirect->with('success', $message.'.');
    }

    public function downloadTemplate(Request $request): BinaryFileResponse|StreamedResponse
    {
        Gate::authorize('import', Voter::class);

        $format = strtolower((string) $request->query('format', 'xlsx'));

        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-dpt-evoting.csv"',
            ];

            $rows = (new VoterTemplateExport)->array();

            return response()->stream(static function () use ($rows): void {
                $handle = fopen('php://output', 'w');

                if ($handle === false) {
                    return;
                }

                fputcsv($handle, ['nisn', 'nama_lengkap', 'jenis_kelamin', 'nama_kelas']);
                foreach ($rows as $row) {
                    fputcsv($handle, $row);
                }
                fclose($handle);
            }, 200, $headers);
        }

        return Excel::download(
            new VoterTemplateExport,
            'template-dpt-evoting.xlsx',
            ExcelWriter::XLSX,
        );
    }

    public function generateTokens(Request $request, GenerateTokenAction $generateTokenAction): RedirectResponse
    {
        Gate::authorize('generateTokens', Voter::class);

        $validated = $request->validate([
            'election_id' => ['required', 'exists:elections,id'],
            'overwrite' => ['nullable', 'boolean'],
        ]);

        /** @var Election $election */
        $election = Election::query()->findOrFail((int) $validated['election_id']);
        $count = $generateTokenAction->generateBulkForElection($election, $request->boolean('overwrite'));

        return redirect()
            ->route('admin.voters.index', ['election_id' => $election->id])
            ->with('success', "Berhasil men-generate {$count} token unik 6 karakter untuk pemilih yang belum memilih.");
    }

    public function resetToken(Voter $voter, GenerateTokenAction $generateTokenAction): RedirectResponse
    {
        Gate::authorize('resetToken', $voter);

        try {
            $newToken = $generateTokenAction->generateForVoter($voter);
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', "Token baru untuk {$voter->name} ({$voter->nisn}): {$newToken}");
    }

    public function printCards(Request $request): Response|RedirectResponse
    {
        Gate::authorize('printCards', Voter::class);

        $electionId = $request->integer('election_id')
            ?: Election::query()->active()->value('id')
            ?: Election::query()->latest()->value('id');

        if (! $electionId) {
            return redirect()
                ->route('admin.voters.index')
                ->with('error', 'Belum ada periode pemilihan yang dipilih.');
        }

        /** @var Election $election */
        $election = Election::query()->findOrFail($electionId);
        $classroomId = $request->integer('classroom_id');

        $voters = Voter::query()
            ->with('classroom')
            ->where('election_id', $election->id)
            ->where('has_voted', false)
            ->whereNotNull('token')
            ->when($classroomId > 0, fn ($q) => $q->where('classroom_id', $classroomId))
            ->orderBy('classroom_id')
            ->orderBy('name')
            ->get();

        if ($voters->isEmpty()) {
            return redirect()
                ->route('admin.voters.index', ['election_id' => $election->id])
                ->with('error', 'Tidak ada pemilih bertoken yang belum memilih untuk dicetak. Pastikan Anda sudah men-generate token.');
        }

        $school = SchoolSetting::current();

        $pdf = Pdf::loadView('pdf.voter-cards', [
            'school' => $school,
            'election' => $election,
            'voters' => $voters,
        ])->setPaper('a4', 'portrait');

        $filename = 'kartu-pemilih-'.str()->slug($election->title).'.pdf';

        return $pdf->stream($filename);
    }
}
