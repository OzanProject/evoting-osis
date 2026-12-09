<?php

namespace App\Actions\Voter;

use App\Models\Election;
use App\Models\Voter;
use DomainException;

class GenerateTokenAction
{
    /**
     * Unambiguous uppercase alphanumeric characters (excludes 0, O, 1, I, L).
     */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const TOKEN_LENGTH = 6;

    public function generateCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $token = '';

        for ($i = 0; $i < self::TOKEN_LENGTH; $i++) {
            $token .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $token;
    }

    public function generateForVoter(Voter $voter): string
    {
        if ($voter->has_voted) {
            throw new DomainException('Token tidak dapat di-reset karena pemilih sudah menggunakan hak suaranya.');
        }

        $token = $this->generateUniqueCodeForElection($voter->election_id);

        $voter->update([
            'token' => $token,
        ]);

        return $token;
    }

    public function generateBulkForElection(Election $election, bool $overwriteExisting = false): int
    {
        $existingTokens = Voter::query()
            ->where('election_id', $election->id)
            ->whereNotNull('token')
            ->pluck('token')
            ->flip()
            ->all();

        $query = Voter::query()
            ->where('election_id', $election->id)
            ->where('has_voted', false);

        if (! $overwriteExisting) {
            $query->whereNull('token');
        }

        $updatedCount = 0;

        $query->chunkById(200, function ($voters) use (&$existingTokens, &$updatedCount): void {
            foreach ($voters as $voter) {
                do {
                    $code = $this->generateCode();
                } while (isset($existingTokens[$code]));

                $existingTokens[$code] = true;
                $voter->update(['token' => $code]);
                $updatedCount++;
            }
        });

        return $updatedCount;
    }

    private function generateUniqueCodeForElection(int $electionId): string
    {
        for ($attempt = 0; $attempt < 25; $attempt++) {
            $code = $this->generateCode();

            $exists = Voter::query()
                ->where('election_id', $electionId)
                ->where('token', $code)
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        return $this->generateCode();
    }
}
