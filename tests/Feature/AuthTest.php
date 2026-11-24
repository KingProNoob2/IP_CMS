<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_write_request_returns_401(): void
    {
        $response = $this->postJson('/api/novinky', [
            'Title' => 'Test',
            'Subtitle' => 'Sub',
            'Content' => 'Body',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'unauthorized',
            ]);
    }

    public function test_user_can_login_and_receive_sanctum_bearer_token(): void
    {
        User::create([
            'username' => 'admin',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Login successful',
                'user' => 'admin',
            ])
            ->assertJsonStructure(['message', 'token', 'user']);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        // Verify token works on protected endpoint
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/users')
            ->assertStatus(200)
            ->assertJson(['users' => ['admin']]);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::create([
            'username' => 'admin',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => 'wrong-password',
        ])->assertStatus(401)
            ->assertJson([
                'error' => 'unauthorized',
            ]);
    }

    public function test_logout_revokes_active_bearer_token(): void
    {
        $user = User::create([
            'username' => 'admin',
            'password' => 'secret123',
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJson(['message' => 'Logged out successfully.']);

        // Confirm token was removed from database
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
