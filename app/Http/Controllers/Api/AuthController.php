<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'full_name'        => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $data['full_name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => 'Account created',
            'token'   => $token,
            'user'    => [
                'id'        => $user->id,
                'full_name' => $user->name,
                'email'     => $user->email,
            ],
        ], 201);
    }

        public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => [
                'id'        => $user->id,
                'full_name' => $user->name,
                'email'     => $user->email,
            ],
        ], 200);
    }

        public function forgotPassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user) {
            $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $data['email']],
                ['token' => Hash::make($code), 'created_at' => now()]
            );

            Log::info("Password reset code for {$data['email']}: {$code}");
        }

        return response()->json([
            'message' => 'If this email exists, a 4-digit code has been sent',
        ], 200);
    }

        public function verifyCode(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'code'  => 'required|digits:4',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->first();

        if (! $record
            || now()->diffInMinutes($record->created_at, true) > 10
            || ! Hash::check($data['code'], $record->token)) {
            return response()->json([
                'message' => 'Invalid or expired code',
            ], 422);
        }

        return response()->json([
            'message' => 'Code is valid',
        ], 200);
    }

        public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'code'     => 'required|digits:4',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->first();

        $user = User::where('email', $data['email'])->first();

        if (! $record
            || ! $user
            || now()->diffInMinutes($record->created_at, true) > 10
            || ! Hash::check($data['code'], $record->token)) {
            return response()->json([
                'message' => 'Invalid or expired code',
            ], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        DB::table('password_reset_tokens')
            ->where('email', $data['email'])
            ->delete();

        $user->tokens()->delete();

        return response()->json([
            'message' => 'Password has been reset',
        ], 200);
    }

}
