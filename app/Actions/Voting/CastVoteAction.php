<?php

namespace App\Actions\Voting;

use App\Enums\ElectionStatus;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Vote;
use App\Models\Voter;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CastVoteAction
{
    public function execute(int $voterId, int $candidateId, int $electionId): void
    {
        DB::transaction(function () use ($voterId, $candidateId, $electionId): void {
            /** @var Voter $voter */
            $voter = Voter::query()
                ->whereKey($voterId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($voter->election_id !== $electionId) {
                throw new DomainException('Data pemilih tidak sesuai dengan periode pemilihan aktif.');
            }

            if ($voter->has_voted) {
                throw new DomainException('Hak suara Anda telah digunakan sebelumnya.');
            }

            $electionIsActive = Election::query()
                ->whereKey($electionId)
                ->where('status', ElectionStatus::Active)
                ->exists();

            if (! $electionIsActive) {
                throw new DomainException('Periode pemilihan sedang tidak aktif atau telah ditutup.');
            }

            $candidateExists = Candidate::query()
                ->whereKey($candidateId)
                ->where('election_id', $electionId)
                ->exists();

            if (! $candidateExists) {
                throw new DomainException('Kandidat yang dipilih tidak valid untuk periode pemilihan ini.');
            }

            // 1. Store anonymous vote (NO voter_id, NO classroom_id, hour-rounded timestamp to prevent timing correlation)
            Vote::query()->create([
                'election_id' => $electionId,
                'candidate_id' => $candidateId,
                'created_at' => now()->startOfHour(),
            ]);

            // 2. Mark voter as voted and immediately invalidate token
            $voter->update([
                'has_voted' => true,
                'voted_at' => now(),
                'token' => null,
            ]);
        });

        Cache::forget("dashboard.stats.election.{$electionId}");
    }
}
