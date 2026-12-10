<?php

namespace App\Enums;

enum ProjectActivationRequestStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';

    public function isProcessed(): bool
    {
        return $this === self::Processed;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum diproses',
            self::Processed => 'Sudah diproses',
        };
    }
}
