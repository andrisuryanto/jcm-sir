<?php

namespace App\Exceptions;

use Exception;

class MemberConfirmationRequired extends Exception
{
    /** @param array<string, mixed> $payload */
    public function __construct(public readonly array $payload)
    {
        parent::__construct('Konfirmasi penambahan personel diperlukan.');
    }
}
