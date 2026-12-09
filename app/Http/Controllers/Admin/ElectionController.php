<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Election\ChangeElectionStatusAction;
use App\Enums\ElectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ElectionRequest;
use App\Models\Election;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ElectionController extends Controller
{
    /** @var list<int> */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public function index(Request $request): View
    {
        Gate::authorize('create', Election::class);

        $search = trim((string) $request->input('search', ''));
        $statusFilter = (string) $request->input('status', '');
        $perPage = $request->integer('per_page', 10);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $elections = Election::query()
            ->withCount(['candidates', 'voters', 'votes'])
            ->when(
                $statusFilter !== '' && ElectionStatus::tryFrom($statusFilter) !== null,
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.elections.index', [
            'elections' => $elections,
            'statuses' => ElectionStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Election::class);

        return view('admin.elections.form', [
            'election' => new Election,
        ]);
    }

    public function store(ElectionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Election::class);

        Election::query()->create([
            ...$request->validated(),
            'status' => ElectionStatus::Draft,
        ]);

        return redirect()
            ->route('admin.elections.index')
            ->with('success', 'Periode pemilihan baru berhasil dibuat dalam status Draft.');
    }

    public function edit(Election $election): View
    {
        Gate::authorize('update', $election);

        return view('admin.elections.form', [
            'election' => $election,
        ]);
    }

    public function update(ElectionRequest $request, Election $election): RedirectResponse
    {
        Gate::authorize('update', $election);

        $election->update($request->validated());

        return redirect()
            ->route('admin.elections.index')
            ->with('success', 'Data periode pemilihan berhasil diperbarui.');
    }

    public function updateStatus(
        Request $request,
        Election $election,
        ChangeElectionStatusAction $changeElectionStatusAction,
    ): RedirectResponse {
        Gate::authorize('changeStatus', $election);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ElectionStatus::class)],
        ]);

        $newStatus = ElectionStatus::from($validated['status']);

        try {
            $changeElectionStatusAction->execute($election, $newStatus);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.elections.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.elections.index')
            ->with('success', "Status periode \"{$election->title}\" berhasil diubah menjadi {$newStatus->label()}.");
    }

    public function destroy(Election $election): RedirectResponse
    {
        Gate::authorize('delete', $election);

        $election->delete();

        return redirect()
            ->route('admin.elections.index')
            ->with('success', 'Periode pemilihan berhasil dihapus.');
    }

    public function resetVotes(Election $election): RedirectResponse
    {
        Gate::authorize('changeStatus', $election);

        if ($election->isActive()) {
            return redirect()
                ->route('admin.elections.index')
                ->with('error', 'Tidak dapat mereset suara saat periode pemilihan sedang Aktif. Tutup periode terlebih dahulu.');
        }

        $deletedVotes = 0;

        DB::transaction(function () use ($election, &$deletedVotes): void {
            $deletedVotes = $election->votes()->delete();

            $election->voters()->where('has_voted', true)->update([
                'has_voted' => false,
                'voted_at' => null,
            ]);
        });

        Cache::forget("dashboard.stats.election.{$election->id}");

        return redirect()
            ->route('admin.elections.index')
            ->with('success', "Berhasil mereset {$deletedVotes} suara masuk pada periode \"{$election->title}\".");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('admin-only');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:elections,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deletedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($ids, &$deletedCount, &$skippedCount): void {
            $elections = Election::query()->whereIn('id', $ids)->get(['id', 'status']);

            $deletableIds = [];
            foreach ($elections as $election) {
                if ($election->isActive()) {
                    $skippedCount++;
                } else {
                    $deletableIds[] = $election->id;
                }
            }

            if (! empty($deletableIds)) {
                $deletedCount = Election::query()->whereIn('id', $deletableIds)->delete();
            }
        });

        if ($deletedCount === 0 && $skippedCount > 0) {
            return redirect()
                ->back()
                ->with('error', 'Periode pemilihan yang sedang Aktif tidak dapat dihapus. Tutup periode tersebut terlebih dahulu.');
        }

        $message = "{$deletedCount} periode pemilihan berhasil dihapus.";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} periode aktif dilewati.)";
        }

        return redirect()->back()->with('success', $message);
    }
}
