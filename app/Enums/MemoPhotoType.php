<?php

namespace App\Enums;

enum MemoPhotoType: string
{
    case Documentation = 'documentation';
    case Evidence = 'evidence';

    public function label(): string
    {
        return match ($this) {
            self::Documentation => 'Dokumentasi',
            self::Evidence => 'Bukti closing',
        };
    }
}
