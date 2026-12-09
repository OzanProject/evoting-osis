<?php

namespace App\Models;

use App\Enums\ElectionStatus;
use Database\Factories\ElectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'start_at',
    'end_at',
    'status',
    'committee_chair_name',
])]
class Election extends Model
{
    /** @use HasFactory<ElectionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'status' => ElectionStatus::class,
        ];
    }

    /**
     * @return HasMany<Voter, $this>
     */
    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }

    /**
     * @return HasMany<Candidate, $this>
     */
    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class)->orderBy('number');
    }

    /**
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * @param  Builder<Election>  $query
     * @return Builder<Election>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ElectionStatus::Active);
    }

    public function isDraft(): bool
    {
        return $this->status === ElectionStatus::Draft;
    }

    public function isActive(): bool
    {
        return $this->status === ElectionStatus::Active;
    }

    public function isClosed(): bool
    {
        return $this->status === ElectionStatus::Closed;
    }
}
