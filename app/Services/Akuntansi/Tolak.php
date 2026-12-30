<?php

namespace App\Services\Akuntansi;

use Illuminate\Validation\ValidationException;

/** A business rule said no: a 422 with a sentence the user can act on. */
class Tolak
{
    public static function karena(string $pesan, string $field = 'umum'): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }

    public static function jika(bool $syarat, string $pesan, string $field = 'umum'): void
    {
        if ($syarat) {
            self::karena($pesan, $field);
        }
    }
}
