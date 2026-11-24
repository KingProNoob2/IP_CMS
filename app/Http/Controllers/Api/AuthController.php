<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Handles Bearer token authentication using Laravel Sanctum.
 */
class AuthController extends Controller
{
    /**
     * Dummy bcrypt hash used when a username does not exist so response timing
     * stays consistent and does not leak valid usernames.
     */
    private const DUMMY_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /**
     * POST /api/auth/login
     * Verifies username + password and returns a Sanctum Bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        // 1. Find user by username
        $user = User::where('username', $credentials['username'])->first();

        // 2. Always run constant-time bcrypt check (using dummy hash if user missing)
        $passwordMatches = Hash::check(
            $credentials['password'],
            $user ? $user->password : self::DUMMY_HASH
        );

        if (! $user || ! $passwordMatches) {
            return response()->json([
                'error' => 'unauthorized',
                'message' => 'Invalid username or password.',
            ], 401);
        }

        // 3. Issue a personal access Bearer token via Sanctum
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user->username,
        ], 200);
    }

    /**
     * POST /api/auth/logout
     * Revokes the currently used Sanctum Bearer token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 200);
    }
}
