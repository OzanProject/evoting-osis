<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\SchoolSetting;
use App\Models\Vote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        Gate::authorize('admin-only');

        $elections = Election::query()
            ->withCount([
                'voters',
                'voters as voted_voters_count' => fn ($q) => $q->where('has_voted', true),
                'votes',
                'candidates',
            ])
            ->latest()
            ->get();

        return view('admin.reports.index', [
            'elections' => $elections,
            'school' => SchoolSetting::current(),
        ]);
    }

    public function downloadBeritaAcara(Election $election): Response
    {
        Gate::authorize('exportReport', $election);

        $school = SchoolSetting::current();

        $totalVoters = $election->voters()->count();
        $votedCount = $election->voters()->where('has_voted', true)->count();
        $notVotedCount = max(0, $totalVoters - $votedCount);
        $totalVotes = $election->votes()->count();
        $participationRate = $totalVoters > 0 ? round(($votedCount / $totalVoters) * 100, 2) : 0.0;

        $voteCounts = Vote::query()
            ->select('candidate_id', DB::raw('COUNT(*) as total'))
            ->where('election_id', $election->id)
            ->groupBy('candidate_id')
            ->pluck('total', 'candidate_id');

        $results = $election->candidates()
            ->orderBy('number')
            ->get()
            ->map(static function (Candidate $candidate) use ($voteCounts, $totalVotes): array {
                $votes = (int) ($voteCounts[$candidate->id] ?? 0);

                return [
                    'candidate' => $candidate,
                    'votes' => $votes,
                    'percentage' => $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 2) : 0.0,
                ];
            });

        $winner = $totalVotes > 0
            ? $results->sortByDesc('votes')->first()
            : null;

        $printedAt = now()->locale('id');
        $documentNumber = sprintf('BA/OSIS/%s/%03d', $printedAt->format('Y'), $election->id);

        $pdf = Pdf::loadView('pdf.berita-acara', [
            'school' => $school,
            'election' => $election,
            'documentNumber' => $documentNumber,
            'totalVoters' => $totalVoters,
            'votedCount' => $votedCount,
            'notVotedCount' => $notVotedCount,
            'totalVotes' => $totalVotes,
            'participationRate' => $participationRate,
            'results' => $results,
            'winner' => $winner,
            'printedAt' => $printedAt,
        ])->setPaper('a4', 'portrait');

        $filename = 'berita-acara-'.str()->slug($election->title).'.pdf';

        return $pdf->stream($filename);
    }
}
