<?php

namespace App\Enums;

enum SchoolLevel: string
{
    case Sd = 'SD';
    case Smp = 'SMP';
    case Sma = 'SMA';
    case Smk = 'SMK';
    case Mi = 'MI';
    case Mts = 'MTs';
    case Ma = 'MA';
    case Mak = 'MAK';
    case Slb = 'SLB';
    case Pkbm = 'PKBM';
    case Pesantren = 'Pondok Pesantren';
    case PerguruanTinggi = 'Perguruan Tinggi';

    public const CUSTOM_OPTION = '__custom__';

    public function label(): string
    {
        return match ($this) {
            self::Sd => 'SD (Sekolah Dasar)',
            self::Smp => 'SMP (Sekolah Menengah Pertama)',
            self::Sma => 'SMA (Sekolah Menengah Atas)',
            self::Smk => 'SMK (Sekolah Menengah Kejuruan)',
            self::Mi => 'MI (Madrasah Ibtidaiyah)',
            self::Mts => 'MTs (Madrasah Tsanawiyah)',
            self::Ma => 'MA (Madrasah Aliyah)',
            self::Mak => 'MAK (Madrasah Aliyah Kejuruan)',
            self::Slb => 'SLB (Sekolah Luar Biasa)',
            self::Pkbm => 'PKBM (Paket A / B / C)',
            self::Pesantren => 'Pondok Pesantren / Dayah',
            self::PerguruanTinggi => 'Perguruan Tinggi (BEM / HMJ / Kampus)',
        };
    }

    /**
     * @return array<string, list<self>>
     */
    public static function groupedOptions(): array
    {
        return [
            'Pendidikan Umum (Kemendikbud)' => [
                self::Sd,
                self::Smp,
                self::Sma,
                self::Smk,
            ],
            'Madrasah (Kemenag)' => [
                self::Mi,
                self::Mts,
                self::Ma,
                self::Mak,
            ],
            'Pendidikan Khusus, Non-Formal & Tinggi' => [
                self::Slb,
                self::Pkbm,
                self::Pesantren,
                self::PerguruanTinggi,
            ],
        ];
    }

    public static function isPreset(?string $value): bool
    {
        return $value !== null && self::tryFrom($value) !== null;
    }

    public static function labelFor(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return '-';
        }

        return self::tryFrom($value)?->label() ?? $value;
    }

    /**
     * @return list<int>
     */
    public function gradeLevels(): array
    {
        return match ($this) {
            self::Sd, self::Mi => [1, 2, 3, 4, 5, 6],
            self::Smp, self::Mts => [7, 8, 9],
            self::Sma, self::Smk, self::Ma, self::Mak => [10, 11, 12],
            self::Slb, self::Pkbm, self::Pesantren, self::PerguruanTinggi => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        };
    }
}
