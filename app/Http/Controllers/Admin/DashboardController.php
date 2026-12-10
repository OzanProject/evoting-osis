<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionStatus;
use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('staff-access');

        $elections = Election::query()->latest()->get();
        $selectedElection = $this->resolveElection($request, $elections);
        $stats = $selectedElection !== null ? $this->getElectionStats($selectedElection) : null;

        return view('admin.dashboard', [
            'elections' => $elections,
            'selectedElection' => $selectedElection,
            'stats' => $stats,
            'canViewQuickCount' => $request->user()?->isAdmin() ?? false,
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        Gate::authorize('staff-access');

        $elections = Election::query()->latest()->get();
        $selectedElection = $this->resolveElection($request, $elections);

        if ($selectedElection === null) {
            return response()->json(['election' => null, 'stats' => null]);
        }

        $stats = $this->getElectionStats($selectedElection);

        if (! ($request->user()?->isAdmin() ?? false)) {
            $stats['candidates'] = [];
        }

        return response()->json([
            'election' => [
                'id' => $selectedElection->id,
                'title' => $selectedElection->title,
                'status' => $selectedElection->status->value,
                'status_label' => $selectedElection->status->label(),
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * @param  Collection<int, Election>  $elections
     */
    private function resolveElection(Request $request, $elections): ?Election
    {
        $requestedId = $request->integer('election_id');

        if ($requestedId > 0) {
            return $elections->firstWhere('id', $requestedId);
        }

        return $elections->firstWhere('status', ElectionStatus::Active) ?? $elections->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function getElectionStats(Election $election): array
    {
        return Cache::remember(
            "dashboard.stats.election.{$election->id}",
            now()->addSeconds(20),
            static function () use ($election): array {
                $totalVoters = Voter::query()
                    ->where('election_id', $election->id)
                    ->count();

                $votedCount = Voter::query()
                    ->where('election_id', $election->id)
                    ->where('has_voted', true)
                    ->count();

                $notVotedCount = max(0, $totalVoters - $votedCount);
                $participationRate = $totalVoters > 0
                    ? round(($votedCount / $totalVoters) * 100, 1)
                    : 0.0;

                $totalVotes = Vote::query()
                    ->where('election_id', $election->id)
                    ->count();

                $voteCountsByCandidate = Vote::query()
                    ->select('candidate_id', DB::raw('COUNT(*) as aggregate'))
                    ->where('election_id', $election->id)
                    ->groupBy('candidate_id')
                    ->pluck('aggregate', 'candidate_id');

                $candidates = Candidate::query()
                    ->where('election_id', $election->id)
                    ->orderBy('number')
                    ->get()
                    ->map(static function (Candidate $candidate) use ($voteCountsByCandidate, $totalVotes): array {
                        $votes = (int) ($voteCountsByCandidate[$candidate->id] ?? 0);
                        $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0.0;

                        return [
                            'id' => $candidate->id,
                            'number' => $candidate->number,
                            'label' => "{$candidate->numberedLabel()}: {$candidate->displayName()}",
                            'short_label' => ($candidate->hasVice() ? 'Paslon' : 'Calon')." #{$candidate->number}",
                            'display_name' => $candidate->displayName(),
                            'chairman_name' => $candidate->chairman_name,
                            'vice_name' => $candidate->vice_name,
                            'votes' => $votes,
                            'percentage' => $percentage,
                        ];
                    })
                    ->values()
                    ->all();

                $classAttendance = Classroom::query()
                    ->select([
                        'classrooms.id',
                        'classrooms.name',
                        'classrooms.grade_level',
                        DB::raw('COUNT(voters.id) as total_voters'),
                        DB::raw('SUM(CASE WHEN voters.has_voted = 1 THEN 1 ELSE 0 END) as voted_count'),
                    ])
                    ->join('voters', function ($join) use ($election): void {
                        $join->on('voters.classroom_id', '=', 'classrooms.id')
                            ->where('voters.election_id', '=', $election->id);
                    })
                    ->groupBy('classrooms.id', 'classrooms.name', 'classrooms.grade_level')
                    ->orderBy('classrooms.grade_level')
                    ->orderBy('classrooms.name')
                    ->get()
                    ->map(static function ($row): array {
                        $total = (int) $row->total_voters;
                        $voted = (int) $row->voted_count;
                        $remaining = max(0, $total - $voted);
                        $percent = $total > 0 ? round(($voted / $total) * 100, 1) : 0.0;

                        return [
                            'id' => (int) $row->id,
                            'name' => (string) $row->name,
                            'grade_level' => (int) $row->grade_level,
                            'total' => $total,
                            'voted' => $voted,
                            'remaining' => $remaining,
                            'percentage' => $percent,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'total_voters' => $totalVoters,
                    'voted_count' => $votedCount,
                    'not_voted_count' => $notVotedCount,
                    'total_votes' => $totalVotes,
                    'participation_rate' => $participationRate,
                    'candidates' => $candidates,
                    'class_attendance' => $classAttendance,
                    'updated_at' => now()->format('H:i:s'),
                ];
            },
        );
    }
}
