<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateRequest;
use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('create', Candidate::class);

        $elections = Election::query()->latest()->get();
        $selectedElectionId = $request->integer('election_id')
            ?: ($elections->firstWhere('status', ElectionStatus::Active)?->id ?? $elections->first()?->id);

        $candidates = Candidate::query()
            ->with('election')
            ->when($selectedElectionId, fn ($q) => $q->where('election_id', $selectedElectionId))
            ->orderBy('election_id', 'desc')
            ->orderBy('number')
            ->get();

        return view('admin.candidates.index', [
            'candidates' => $candidates,
            'elections' => $elections,
            'selectedElectionId' => $selectedElectionId,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Candidate::class);

        $elections = Election::query()->latest()->get();

        return view('admin.candidates.form', [
            'candidate' => new Candidate([
                'election_id' => $request->integer('election_id') ?: $elections->first()?->id,
            ]),
            'elections' => $elections,
        ]);
    }

    public function store(CandidateRequest $request): RedirectResponse
    {
        Gate::authorize('create', Candidate::class);

        $data = $request->safe()->except(['photo']);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('candidates', 'public');
        }

        Candidate::query()->create($data);

        return redirect()
            ->route('admin.candidates.index', ['election_id' => $data['election_id']])
            ->with('success', 'Pasangan calon berhasil ditambahkan.');
    }

    public function edit(Candidate $candidate): View
    {
        Gate::authorize('update', $candidate);

        return view('admin.candidates.form', [
            'candidate' => $candidate,
            'elections' => Election::query()->latest()->get(),
        ]);
    }

    public function update(CandidateRequest $request, Candidate $candidate): RedirectResponse
    {
        Gate::authorize('update', $candidate);

        $data = $request->safe()->except(['photo']);

        if ($request->hasFile('photo')) {
            if ($candidate->photo_path !== null) {
                Storage::disk('public')->delete($candidate->photo_path);
            }

            $data['photo_path'] = $request->file('photo')->store('candidates', 'public');
        }

        $candidate->update($data);

        return redirect()
            ->route('admin.candidates.index', ['election_id' => $candidate->election_id])
            ->with('success', 'Data pasangan calon berhasil diperbarui.');
    }

    public function destroy(Candidate $candidate): RedirectResponse
    {
        Gate::authorize('delete', $candidate);

        $electionId = $candidate->election_id;

        if ($candidate->votes()->exists()) {
            return redirect()
                ->route('admin.candidates.index', ['election_id' => $electionId])
                ->with('error', 'Pasangan calon tidak dapat dihapus karena sudah memiliki suara masuk.');
        }

        if ($candidate->photo_path !== null) {
            Storage::disk('public')->delete($candidate->photo_path);
        }

        $candidate->delete();

        return redirect()
            ->route('admin.candidates.index', ['election_id' => $electionId])
            ->with('success', 'Pasangan calon berhasil dihapus.');
    }
}
