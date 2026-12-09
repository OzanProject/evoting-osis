<?php

namespace App\Actions\Election;

use App\Enums\ElectionStatus;
use App\Models\Election;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ChangeElectionStatusAction
{
    public function execute(Election $election, ElectionStatus $newStatus): Election
    {
        return DB::transaction(function () use ($election, $newStatus): Election {
            /** @var Election $lockedElection */
            $lockedElection = Election::query()
                ->whereKey($election->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($newStatus === ElectionStatus::Active) {
                $otherActive = Election::query()
                    ->where('status', ElectionStatus::Active)
                    ->whereKeyNot($lockedElection->id)
                    ->lockForUpdate()
                    ->first();

                if ($otherActive !== null) {
                    throw new DomainException(
                        "Tidak dapat mengaktifkan pemilihan ini karena periode \"{$otherActive->title}\" masih berstatus aktif. Tutup periode aktif tersebut terlebih dahulu."
                    );
                }

                if ($lockedElection->candidates()->count() < 1) {
                    throw new DomainException('Pemilihan belum memiliki kandidat/paslon. Tambahkan minimal 1 paslon sebelum mengaktifkan pemilihan.');
                }
            }

            $lockedElection->update([
                'status' => $newStatus,
            ]);

            Cache::forget("dashboard.stats.election.{$lockedElection->id}");

            return $lockedElection->refresh();
        });
    }
}
