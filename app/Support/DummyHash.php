<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

/**
 * Spends the same bcrypt work as a real password/code check when there is
 * nothing real to check, so response times do not reveal whether an email
 * address is registered.
 */
final class DummyHash
{
    /**
     * A bcrypt hash (cost 12, matching BCRYPT_ROUNDS) of a random, discarded value.
     */
    private const HASH = '$2y$12$cl7RXD15JsKSpWumiaiAM.iMUwrkQiljjMgUeid1qfFX6Ey/OP346';

    public static function check(#[\SensitiveParameter] string $value): void
    {
        Hash::check($value, self::HASH);
    }
}
