<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use App\Support\DummyHash;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Throwable;

/**
 * Password reset codes: issuing, verifying, brute-force lockout and resetting.
 *
 * Rules:
 * - 4-digit code, stored only as a bcrypt hash in password_reset_tokens, valid 10 minutes.
 * - Issuing (sendCode), verifying, resetting and failed-email cleanup for one email take
 *   one per-email mutex (a database cache lock with a MUTEX_SECONDS lease), so while the
 *   lease is held the "fewer than 5 failures?" check, the code comparison, the counting and
 *   every write to password_reset_tokens happen one at a time. A request that runs past
 *   its lease can overlap with the next owner (see MUTEX_SECONDS). Only incorrect attempts
 *   are counted (an atomic +1); the counter is never decremented, so it can never become
 *   negative, even when requests overlap.
 * - The reset email is sent after the mutex is released, so SMTP latency never holds it.
 * - On the 5th incorrect attempt: recovery is locked for 10 minutes and the code is deleted.
 * - Requesting a new code never resets the counter or the lock; during a lock no code is sent.
 * - The counter and lock are cleared only by a successful reset, or when they expire.
 * - New codes are not issued within 60 seconds of the previous one.
 * - The code is never logged and the notification is never queued.
 *
 * The counter and lock live in Laravel's cache (the `cache` support table), never in team tables.
 */
class PasswordResetCodeService
{
    public const CODE_TTL_MINUTES = 10;

    public const MAX_INCORRECT_ATTEMPTS = 5;

    public const ATTEMPT_WINDOW_SECONDS = 600;

    public const LOCK_SECONDS = 600;

    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Lease of the per-email mutex, in seconds.
     *
     * This is how long the mutex stays reserved for its owner before ANOTHER REQUEST MAY
     * TAKE IT OVER. It is not a limit on how long the owner runs: nothing stops or renews
     * a request that is still working when its lease ends. Such a request then overlaps
     * with the new owner, and the mutex no longer serializes the two. Normal requests take
     * well under a second and release the mutex as soon as they finish; the lease mainly
     * bounds how long a crashed request can block one email.
     *
     * Safety that does not depend on the mutex still holds during an overlap: each failure
     * is counted with an atomic +1 (never decremented), and a code can be used only once
     * (the reset transaction locks the code row and re-checks its hash).
     */
    public const MUTEX_SECONDS = 30;

    /** How long a request waits for the per-email mutex before giving up with a 429. */
    public const MUTEX_WAIT_SECONDS = 3;

    private const TABLE = 'password_reset_tokens';

    public function __construct(private readonly RateLimiter $limiter)
    {
    }

    /**
     * Issue and email a new code. Always silent: the caller returns the same
     * generic response whatever happens here, so nothing reveals whether the
     * email is registered, locked, in cooldown, busy, or whether sending failed.
     */
    public function sendCode(string $email): void
    {
        // Decide and store the code while holding the per-email mutex. A busy mutex
        // (another request for this email) means: do nothing, silently.
        $issued = $this->withEmailMutex($email, fn () => $this->issueCodeWhileHoldingMutex($email), null);

        if ($issued === null) {
            return;
        }

        [$user, $code, $tokenHash] = $issued;

        // The mutex is already released here: SMTP latency never holds it.
        try {
            // Sent synchronously; never queued (a queued job would store the plaintext code).
            $user->notifyNow(new PasswordResetCode($code, self::CODE_TTL_MINUTES));
        } catch (Throwable $e) {
            // Remove only the code this request stored, under the same per-email mutex so the
            // cleanup cannot interleave with a verify or reset. If another request has since
            // stored a newer code (or the row is gone), the WHERE matches nothing. If the
            // mutex is busy for MUTEX_WAIT_SECONDS, the row is left untouched; it then simply
            // expires after CODE_TTL_MINUTES.
            $this->withEmailMutex(
                $email,
                fn () => DB::table(self::TABLE)
                    ->where('email', $email)
                    ->where('token', $tokenHash)
                    ->delete(),
                null,
            );

            // Report only the exception class: never the code, its hash, the message body or the address.
            report(new RuntimeException('Password reset email could not be sent ('.$e::class.').'));
        }
    }

    /**
     * Must be called while holding the per-email mutex (see withEmailMutex()).
     *
     * @return array{0: User, 1: string, 2: string}|null the user, the plaintext code and its stored
     *                                                  hash; null when no code is issued
     */
    private function issueCodeWhileHoldingMutex(string $email): ?array
    {
        if ($this->lockedFor($email) > 0) {
            return null;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            DummyHash::check($email); // similar hashing cost to the real path

            return null;
        }

        $existing = DB::table(self::TABLE)->where('email', $email)->first();

        if ($existing?->created_at
            && Carbon::parse($existing->created_at)->addSeconds(self::RESEND_COOLDOWN_SECONDS)->isFuture()) {
            return null;
        }

        if (! $this->mailerCanDeliver()) {
            report(new RuntimeException(
                'Password reset code not issued: the "'.config('mail.default').'" mailer must not be used in production.'
            ));

            return null;
        }

        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $tokenHash = Hash::make($code);

        // While the mutex lease is held, no other request can insert or replace this email's
        // row between updateOrInsert()'s existence check and its insert/update.
        DB::table(self::TABLE)->updateOrInsert(
            ['email' => $email],
            ['token' => $tokenHash, 'created_at' => now()]
        );

        return [$user, $code, $tokenHash];
    }

    public function verify(string $email, #[\SensitiveParameter] string $code): ResetCodeResult
    {
        return $this->withEmailMutex(
            $email,
            fn () => $this->checkCode($email, $code)[0],
            ResetCodeResult::locked(self::MUTEX_WAIT_SECONDS),
        );
    }

    public function reset(
        string $email,
        #[\SensitiveParameter] string $code,
        #[\SensitiveParameter] string $password,
    ): ResetCodeResult {
        // The whole reset (check, password update, clearing the counter) holds the mutex,
        // so no other attempt for this email can interleave with clearing the counter.
        return $this->withEmailMutex(
            $email,
            fn () => $this->resetWhileHoldingMutex($email, $code, $password),
            ResetCodeResult::locked(self::MUTEX_WAIT_SECONDS),
        );
    }

    private function resetWhileHoldingMutex(
        string $email,
        #[\SensitiveParameter] string $code,
        #[\SensitiveParameter] string $password,
    ): ResetCodeResult {
        [$result, $tokenHash] = $this->checkCode($email, $code);

        if ($result->status !== ResetCodeStatus::Valid) {
            return $result;
        }

        $reset = DB::transaction(function () use ($email, $password, $tokenHash) {
            // Lock the code row so the same code can only be used once, even concurrently.
            $record = DB::table(self::TABLE)->where('email', $email)->lockForUpdate()->first();

            if (! $record || ! hash_equals((string) $record->token, (string) $tokenHash)) {
                return false; // used, replaced or deleted by a concurrent request
            }

            DB::table(self::TABLE)->where('email', $email)->delete();

            $user = User::where('email', $email)->lockForUpdate()->first();

            if (! $user) {
                return false;
            }

            $user->password = $password; // hashed by the model's "hashed" cast
            $user->save();

            $user->tokens()->delete(); // sign out every device

            return true;
        });

        if (! $reset) {
            return ResetCodeResult::invalid();
        }

        $this->clearAttempts($email);

        return ResetCodeResult::valid();
    }

    /**
     * Run $callback while holding the per-email mutex, or return $onTimeout if the mutex
     * cannot be acquired within MUTEX_WAIT_SECONDS (the callback is then not run).
     *
     * The mutex is a database cache lock (cache_locks table): acquiring is an INSERT on
     * its primary key (atomic), a lock whose MUTEX_SECONDS lease has ended is taken over by
     * a conditional UPDATE (even if its owner is still running), and release deletes it only
     * if this request still owns it, so a late release never removes another owner's lock.
     * The finally block releases the mutex whether the callback returns or throws.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @param  T  $onTimeout
     * @return T
     */
    private function withEmailMutex(string $email, callable $callback, mixed $onTimeout): mixed
    {
        $mutex = Cache::lock($this->mutexKey($email), self::MUTEX_SECONDS);

        try {
            $mutex->block(self::MUTEX_WAIT_SECONDS);
        } catch (LockTimeoutException) {
            // Too many simultaneous requests for this email: do not run the callback.
            return $onTimeout;
        }

        try {
            return $callback();
        } finally {
            $mutex->release();
        }
    }

    /**
     * Must be called while holding the per-email mutex (see withEmailMutex()).
     *
     * @return array{0: ResetCodeResult, 1: string|null} the result, and the stored token hash when valid
     */
    private function checkCode(string $email, #[\SensitiveParameter] string $code): array
    {
        $lockedFor = $this->lockedFor($email);

        if ($lockedFor > 0) {
            return [ResetCodeResult::locked($lockedFor), null];
        }

        $key = $this->attemptsKey($email);

        // Read-then-act: while the mutex lease is held, no other attempt for this email can
        // count a failure between this read and the hit() below. (If a request outlives its
        // lease, a request overlapping with it could also pass this check: one extra guess.)
        if ((int) $this->limiter->attempts($key) >= self::MAX_INCORRECT_ATTEMPTS) {
            $this->lock($email); // defensive: the lock is normally already set

            return [ResetCodeResult::locked(max(1, $this->lockedFor($email))), null];
        }

        $record = DB::table(self::TABLE)->where('email', $email)->first();

        if ($record) {
            // Always run the hash check (even for an expired code) so timing is uniform.
            $matches = Hash::check($code, $record->token);

            $valid = $matches
                && $record->created_at
                && Carbon::parse($record->created_at)->addMinutes(self::CODE_TTL_MINUTES)->isFuture();
        } else {
            DummyHash::check($code); // no code issued: spend the same hashing time
            $valid = false;
        }

        if ($valid) {
            // Correct codes are not counted, so nothing ever has to be subtracted.
            return [ResetCodeResult::valid(), $record->token];
        }

        // Count this incorrect attempt: an atomic +1 (UPDATE under SELECT ... FOR UPDATE).
        // On an existing counter this changes only the value, never its expiration; the
        // first failure of a window creates the counter with a 10-minute expiration.
        $failures = $this->limiter->hit($key, self::ATTEMPT_WINDOW_SECONDS);

        if ($failures >= self::MAX_INCORRECT_ATTEMPTS) {
            $this->lock($email);

            return [ResetCodeResult::locked(self::LOCK_SECONDS), null];
        }

        return [ResetCodeResult::invalid(), null];
    }

    private function lock(string $email): void
    {
        // add() does not overwrite an existing lock, so a lock is never extended.
        Cache::add($this->lockKey($email), now()->addSeconds(self::LOCK_SECONDS)->getTimestamp(), self::LOCK_SECONDS);

        // The current code can never be used again.
        DB::table(self::TABLE)->where('email', $email)->delete();
    }

    /**
     * Seconds until the lock expires, or 0 when not locked.
     */
    private function lockedFor(string $email): int
    {
        $until = Cache::get($this->lockKey($email));

        return $until ? max(0, (int) $until - now()->getTimestamp()) : 0;
    }

    private function clearAttempts(string $email): void
    {
        $this->limiter->clear($this->attemptsKey($email));
        Cache::forget($this->lockKey($email));
    }

    private function attemptsKey(string $email): string
    {
        return 'password-reset-attempts:'.hash('sha256', $email);
    }

    private function lockKey(string $email): string
    {
        return 'password-reset-lock:'.hash('sha256', $email);
    }

    private function mutexKey(string $email): string
    {
        return 'password-reset-mutex:'.hash('sha256', $email);
    }

    /**
     * MAIL_MAILER=log (or array) is allowed for local development only.
     */
    private function mailerCanDeliver(): bool
    {
        return ! (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true));
    }
}
