<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manages CMS user accounts stored in the database (passwords automatically hashed by Eloquent cast).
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
     * Updates an existing user's password and revokes compromised/other Sanctum Bearer tokens.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $user, $validated): void {
            $user->update([
                'password' => $validated['password'],
            ]);

            $actor = $request->user();
            if ($actor && $actor->is($user)) {
                $currentTokenId = $actor->currentAccessToken()?->getKey();
                $user->tokens()
                    ->when($currentTokenId !== null, fn ($query) => $query->whereKeyNot($currentTokenId))
                    ->delete();
            } else {
                $user->tokens()->delete();
            }
        });

        return response()->json([
            'message' => 'Password updated successfully',
            'user' => $user->username,
        ], 200);
    }

    /**
     * DELETE /api/users/{user}
     * Deletes a user account and immediately revokes all their active Sanctum Bearer tokens.
     * Prevents deleting the currently authenticated user or the final remaining account.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()?->is($user)) {
            return response()->json([
                'error' => 'conflict',
                'message' => 'You cannot delete your own account.',
            ], 409);
        }

        $deletedUsername = DB::transaction(function () use ($user): ?string {
            if (User::query()->lockForUpdate()->count() <= 1) {
                return null;
            }

            $username = $user->username;

            // Revoke all Sanctum tokens belonging to this user before deleting
            $user->tokens()->delete();
            $user->delete();

            return $username;
        });

        if ($deletedUsername === null) {
            return response()->json([
                'error' => 'conflict',
                'message' => 'Cannot delete the last remaining user account.',
            ], 409);
        }

        return response()->json([
            'message' => 'User deleted successfully',
            'user' => $deletedUsername,
        ], 200);
    }
}
