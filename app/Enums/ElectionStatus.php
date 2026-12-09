<?php

namespace App\Enums;

enum ElectionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Active => 'Aktif (Berlangsung)',
            self::Closed => 'Ditutup (Selesai)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-secondary',
            self::Active => 'bg-success',
            self::Closed => 'bg-dark',
        };
    }
}
