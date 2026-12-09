<?php

namespace App\Http\Controllers\Voting;

use App\Actions\Voting\CastVoteAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CastVoteRequest;
use App\Models\Election;
use App\Models\SchoolSetting;
use App\Models\Voter;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BallotController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Voter $voter */
        $voter = $request->attributes->get('voter');
        $voter->load('classroom');

        /** @var Election $election */
        $election = Election::query()
            ->with(['candidates' => fn ($q) => $q->orderBy('number')])
            ->findOrFail($voter->election_id);

        return view('voting.ballot', [
            'school' => SchoolSetting::current(),
            'election' => $election,
            'voter' => $voter,
            'candidates' => $election->candidates,
        ]);
    }

    public function vote(CastVoteRequest $request, CastVoteAction $castVoteAction): RedirectResponse
    {
        $voterId = (int) $request->session()->get('voter_id');
        $electionId = (int) $request->session()->get('voter_election_id');
        $candidateId = (int) $request->validated('candidate_id');

        try {
            $castVoteAction->execute($voterId, $candidateId, $electionId);
        } catch (DomainException $e) {
            $this->clearVoterSession($request);

            return redirect()
                ->route('voting.login')
                ->withErrors(['nisn' => $e->getMessage()]);
        }

        $this->clearVoterSession($request);

        return redirect()
            ->route('voting.thank-you')
            ->with('vote_success', true);
    }

    public function thankYou(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('vote_success')) {
            return redirect()->route('voting.login');
        }

        return view('voting.thank-you', [
            'school' => SchoolSetting::current(),
        ]);
    }

    private function clearVoterSession(Request $request): void
    {
        if (! Auth::guard('web')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return;
        }

        $request->session()->forget(['voter_id', 'voter_election_id']);
        $request->session()->regenerate();
    }
}
