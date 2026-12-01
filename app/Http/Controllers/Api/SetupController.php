<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SetupRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Handles first-run CMS setup when no user account exists yet.
 * Automatically locks itself once the first user is created.
 */
class SetupController extends Controller
{
    /**
     * GET /api/setup/status
     * Reports whether initial user setup is required.
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'needs_setup' => ! User::query()->exists(),
        ], 200);
    }

    /**
     * POST /api/setup
     * Creates the initial administrator account and issues a Sanctum Bearer token.
     */
    public function store(SetupRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = DB::transaction(function () use ($validated): ?array {
            if (User::query()->lockForUpdate()->exists()) {
                return null;
            }

            $displayName = isset($validated['name']) && $validated['name'] !== ''
                ? $validated['name']
                : $validated['username'];

            $user = User::create([
                'username' => $validated['username'],
                'name' => $displayName,
                'email' => null,
                'password' => $validated['password'],
            ]);

            $token = $user->createToken('api-token')->plainTextToken;

            return [
                'token' => $token,
                'user' => $user->username,
            ];
        });

        if ($result === null) {
            return response()->json([
                'error' => 'setup_completed',
                'message' => 'Initial setup has already been completed.',
            ], 403);
        }

        return response()->json([
            'message' => 'Initial setup completed successfully.',
            'token' => $result['token'],
            'user' => $result['user'],
        ], 201);
    }
}
