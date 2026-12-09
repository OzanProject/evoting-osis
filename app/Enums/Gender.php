<?php

namespace App\Enums;

enum Gender: string
{
    case Male = 'L';
    case Female = 'P';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Laki-laki',
            self::Female => 'Perempuan',
        };
    }

    public function shortLabel(): string
    {
        return $this->value;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Male => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::Female => 'bg-danger-subtle text-danger border border-danger-subtle',
        };
    }

    public static function fromFlexible(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper(trim($value));

        return match ($normalized) {
            'L', 'LK', 'LAKI', 'LAKI-LAKI', 'LAKI LAKI', 'M', 'MALE', 'PRIA' => self::Male,
            'P', 'PR', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE' => self::Female,
            default => null,
        };
    }
}
