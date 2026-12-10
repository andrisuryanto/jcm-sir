<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TemporaryPasswordService
{
    /** ASSUMPTION: panjang 10 karakter sesuai rekomendasi dokumen. */
    public function generate(string $nrp): string
    {
        do {
            $password = Str::password(10);
        } while ($password === $nrp);

        return $password;
    }

    public function hash(string $temporaryPassword): string
    {
        return Hash::make($temporaryPassword);
    }
}
