<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\PasswordResetCodeService;
use App\Services\Auth\ResetCodeResult;
use App\Services\Auth\ResetCodeStatus;
use App\Support\DummyHash;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Public registration. The role is always "customer"; request data can never set it.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            [$user, $token, $expiresAt] = DB::transaction(function () use ($data) {
                $user = new User([
                    'name' => $data['full_name'],
                    'email' => $data['email'], // already lowercased by RegisterRequest
                    'phone' => $data['phone'] ?? null,
                    'password' => $data['password'], // hashed by the model's "hashed" cast
                ]);

                // Set explicitly (not mass assignable) so the role can never come from the request.
                $user->role = UserRole::publicDefault();
                $user->save();

                return [$user, ...$this->issueToken($user)];
            });
        } catch (UniqueConstraintViolationException $e) {
            // Two registrations with the same email at the same moment: both pass the
            // "unique" validation rule, and the database unique index rejects the second.
            if (! $this->isDuplicateEmail($e)) {
                throw $e;
            }

            throw ValidationException::withMessages([
                'email' => [__('validation.unique', ['attribute' => 'email'])],
            ]);
        }

        return response()->json([
            'message' => 'Account created',
            'token' => $token,
            'expires_at' => $expiresAt?->toIso8601String(),
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Email is already lowercased by LoginRequest.
        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            // Same bcrypt work as a real check, so timing does not reveal unknown emails.
            DummyHash::check($data['password']);
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        [$token, $expiresAt] = $this->issueToken($user);

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'expires_at' => $expiresAt?->toIso8601String(),
            'user' => new UserResource($user),
        ], 200);
    }

    /**
     * The authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ], 200);
    }

    /**
     * Revoke only the token used for this request (this device).
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        // Only personal access tokens can be deleted; a cookie-based (transient) session has none.
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logged out',
        ], 200);
    }

    /**
     * Revoke every token of the authenticated user (all devices).
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $revoked = $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logged out from all devices',
            'revoked_tokens' => $revoked,
        ], 200);
    }

    /**
     * Create a Sanctum token whose expires_at matches config('sanctum.expiration').
     *
     * @return array{0: string, 1: \Illuminate\Support\Carbon|null}
     */
    private function issueToken(User $user): array
    {
        $minutes = config('sanctum.expiration');
        $expiresAt = $minutes ? now()->addMinutes((int) $minutes) : null;

        $token = $user->createToken('mobile', ['*'], $expiresAt)->plainTextToken;

        return [$token, $expiresAt];
    }

    /**
     * Always returns the same generic response, whether or not the email is
     * registered, locked, in the resend cooldown, or the email failed to send.
     */
    public function forgotPassword(ForgotPasswordRequest $request, PasswordResetCodeService $codes): JsonResponse
    {
        $codes->sendCode($request->validated('email'));

        return response()->json([
            'message' => 'If this email exists, a 4-digit code has been sent',
        ], 200);
    }

    public function verifyCode(VerifyCodeRequest $request, PasswordResetCodeService $codes): JsonResponse
    {
        $result = $codes->verify($request->validated('email'), $request->validated('code'));

        return match ($result->status) {
            ResetCodeStatus::Valid => response()->json(['message' => 'Code is valid'], 200),
            ResetCodeStatus::Locked => $this->lockedResponse($result),
            ResetCodeStatus::Invalid => $this->invalidCodeResponse(),
        };
    }

    public function resetPassword(ResetPasswordRequest $request, PasswordResetCodeService $codes): JsonResponse
    {
        $result = $codes->reset(
            $request->validated('email'),
            $request->validated('code'),
            $request->validated('password'),
        );

        return match ($result->status) {
            ResetCodeStatus::Valid => response()->json(['message' => 'Password has been reset'], 200),
            ResetCodeStatus::Locked => $this->lockedResponse($result),
            ResetCodeStatus::Invalid => $this->invalidCodeResponse(),
        };
    }

    private function invalidCodeResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Invalid or expired code',
        ], 422);
    }

    private function lockedResponse(ResetCodeResult $result): JsonResponse
    {
        $minutes = (int) ceil($result->retryAfter / 60);

        return response()->json([
            'message' => "Too many attempts. Please try again in {$minutes} minute(s).",
            'retry_after' => $result->retryAfter,
        ], 429, ['Retry-After' => (string) $result->retryAfter]);
    }

    /**
     * True only for MySQL error 1062 on the users.email unique key
     * (named `email` in the team schema).
     */
    private function isDuplicateEmail(UniqueConstraintViolationException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062
            && preg_match("/for key '(users\\.)?email'/i", $e->getMessage()) === 1;
    }
}
