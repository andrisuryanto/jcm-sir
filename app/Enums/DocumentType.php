<?php

namespace App\Enums;

use InvalidArgumentException;

enum DocumentType: string
{
    case Inspection = 'inspection';
    case Memo = 'memo';

    /** Alias `sir` diterima untuk kompatibilitas dengan dokumen spesifikasi. */
    public static function fromValue(string $value): self
    {
        return self::tryFrom($value) ?? match ($value) {
            'sir' => self::Inspection,
            default => throw new InvalidArgumentException("Jenis dokumen tidak dikenal: {$value}."),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Inspection => 'SIR',
            self::Memo => 'Memo',
        };
    }
}
