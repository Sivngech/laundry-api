<?php

namespace App\Services\Auth;

enum ResetCodeStatus: string
{
    /** The code is correct (verify) or the password was reset (reset). */
    case Valid = 'valid';

    /** Wrong, expired or missing code, or unknown email. Deliberately indistinguishable. */
    case Invalid = 'invalid';

    /** Too many incorrect attempts; password recovery is locked for this email. */
    case Locked = 'locked';
}
