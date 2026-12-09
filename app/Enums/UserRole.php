<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Panitia = 'panitia';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin / Operator',
            self::Panitia => 'Panitia / Pengawas',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'bg-primary',
            self::Panitia => 'bg-info',
        };
    }
}
