<?php

namespace App\Services\Auth;

final class ResetCodeResult
{
    private function __construct(
        public readonly ResetCodeStatus $status,
        public readonly int $retryAfter = 0,
    ) {
    }

    public static function valid(): self
    {
        return new self(ResetCodeStatus::Valid);
    }

    public static function invalid(): self
    {
        return new self(ResetCodeStatus::Invalid);
    }

    public static function locked(int $retryAfterSeconds): self
    {
        return new self(ResetCodeStatus::Locked, max(1, $retryAfterSeconds));
    }
}
