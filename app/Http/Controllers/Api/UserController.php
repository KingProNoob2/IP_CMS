<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages CMS user accounts stored in MySQL (passwords automatically hashed by Eloquent cast).
 */
class UserController extends Controller
{
    /**
     * GET /api/users or /api/users?user={username}
     * Lists all usernames (never exposes password hashes) or checks a single user.
     */
    public function index(Request $request): JsonResponse
    {
        $username = is_string($request->query('user')) ? trim($request->query('user')) : null;

        if ($username !== null && $username !== '') {
            $exists = User::where('username', $username)->exists();

            if (! $exists) {
                return response()->json([
                    'error' => 'not_found',
                    'message' => "User '{$username}' not found.",
                ], 404);
            }

            return response()->json([
                'user' => $username,
                'exists' => true,
            ], 200);
        }

        $usernames = User::query()
            ->orderBy('username')
            ->pluck('username')
            ->all();

        return response()->json([
            'users' => $usernames,
        ], 200);
    }

    /**
     * POST /api/users
     * Creates a new user account (User model 'hashed' cast handles password hashing).
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (User::where('username', $validated['username'])->exists()) {
            return response()->json([
                'error' => 'conflict',
                'message' => "User '{$validated['username']}' already exists.",
            ], 409);
        }

        $user = User::create([
            'username' => $validated['username'],
            'name' => $validated['username'],
            'password' => $validated['password'],
        ]);

        return response()->json([
            'message' => 'User created successfully',
            'user' => $user->username,
        ], 201);
    }

    /**
     * PUT /api/users/{user}
     * Updates an existing user's password (resolved by username via Route Model Binding).
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        $user->update([
            'password' => $validated['password'],
        ]);

        return response()->json([
            'message' => 'Password updated successfully',
            'user' => $user->username,
        ], 200);
    }

    /**
     * DELETE /api/users/{user}
     * Deletes a user account and immediately revokes all their active Sanctum Bearer tokens.
     */
    public function destroy(User $user): JsonResponse
    {
        $username = $user->username;

        // Revoke all Sanctum tokens belonging to this user before deleting
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
            'user' => $username,
        ], 200);
    }
}
