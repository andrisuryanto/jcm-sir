<?php

namespace App\Enums;

enum JobTitleLevel: int
{
    case Board = 1;
    case Division = 2;
    case ProjectLead = 3;
    case Employee = 4;

    public function label(): string
    {
        return match ($this) {
            self::Board => 'Komisaris & Direksi',
            self::Division => 'Kepala Divisi / Kepala Biro',
            self::ProjectLead => 'CM / Kepala Proyek / Kepala Bagian',
            self::Employee => 'Karyawan biasa',
        };
    }

    public function canJoinProject(): bool
    {
        return in_array($this, [self::ProjectLead, self::Employee], true);
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
