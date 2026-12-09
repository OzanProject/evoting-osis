<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use Database\Factories\SchoolSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'level',
    'logo_path',
    'address',
    'principal_name',
    'principal_nip',
    'advisor_name',
    'advisor_nip',
    'committee_chair_name',
])]
class SchoolSetting extends Model
{
    /** @use HasFactory<SchoolSettingFactory> */
    use HasFactory;

    public static function current(): ?self
    {
        return self::query()->first();
    }

    public function levelLabel(): string
    {
        return SchoolLevel::labelFor($this->level);
    }

    public function hasLogo(): bool
    {
        return is_string($this->logo_path) && $this->logo_path !== '';
    }

    public function logoVersion(): string
    {
        return (string) ($this->updated_at?->timestamp ?? 1);
    }

    public function logoUrl(): ?string
    {
        if (! $this->hasLogo()) {
            return null;
        }

        return Storage::url($this->logo_path).'?v='.$this->logoVersion();
    }

    public function logoAssetPath(): ?string
    {
        if (! $this->hasLogo()) {
            return null;
        }

        return 'storage/'.ltrim((string) $this->logo_path, '/').'?v='.$this->logoVersion();
    }

    public function faviconMimeType(): string
    {
        $extension = strtolower(pathinfo((string) $this->logo_path, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };
    }
}
