<?php

namespace App\Http\Middleware;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\Voter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVoterAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $voterId = $request->session()->get('voter_id');
        $electionId = $request->session()->get('voter_election_id');

        if (! is_int($voterId) || ! is_int($electionId)) {
            return redirect()
                ->route('voting.login')
                ->withErrors(['nisn' => 'Silakan login menggunakan NISN dan token terlebih dahulu.']);
        }

        $electionActive = Election::query()
            ->whereKey($electionId)
            ->where('status', ElectionStatus::Active)
            ->exists();

        if (! $electionActive) {
            $request->session()->forget(['voter_id', 'voter_election_id']);

            return redirect()
                ->route('voting.login')
                ->withErrors(['nisn' => 'Sesi pemilihan telah ditutup atau belum dibuka.']);
        }

        $voter = Voter::query()
            ->whereKey($voterId)
            ->where('election_id', $electionId)
            ->first();

        if ($voter === null || $voter->has_voted) {
            $request->session()->forget(['voter_id', 'voter_election_id']);

            return redirect()
                ->route('voting.login')
                ->withErrors(['nisn' => 'Hak suara Anda telah digunakan atau sesi tidak valid.']);
        }

        $request->attributes->set('voter', $voter);

        return $next($request);
    }
}
