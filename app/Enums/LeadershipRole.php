<?php

namespace App\Enums;

enum LeadershipRole: string
{
    case ProjectHead = 'project_head';
    case ProjectDeputy = 'project_deputy';

    public function label(): string
    {
        return match ($this) {
            self::ProjectHead => 'Kepala Proyek / CM',
            self::ProjectDeputy => 'Wakil Kepala Proyek / Deputy CM',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
