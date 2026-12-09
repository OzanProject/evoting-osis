<?php

namespace App\Models;

use Database\Factories\CandidateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'election_id',
    'number',
    'chairman_name',
    'vice_name',
    'photo_path',
    'vision',
    'mission',
])]
class Candidate extends Model
{
    /** @use HasFactory<CandidateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Election, $this>
     */
    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    /**
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * @return list<string>
     */
    public function missionPoints(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($this->mission)) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $line): string => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/', '', $line) ?? $line),
            $lines,
        )));
    }
}
