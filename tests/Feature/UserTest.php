<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(): User
    {
        $user = User::create([
            'username' => 'admin',
            'password' => 'secret123',
        ]);

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_unauthenticated_access_to_users_returns_401(): void
    {
        $this->getJson('/api/users')
            ->assertStatus(401)
            ->assertJson(['error' => 'unauthorized']);
    }

    public function test_admin_can_list_check_create_update_and_delete_users(): void
    {
        $this->authenticate();

        // CREATE user
        $this->postJson('/api/users', [
            'username' => 'editor',
            'password' => 'editorPass123',
        ])->assertStatus(201)
            ->assertJson([
                'message' => 'User created successfully',
                'user' => 'editor',
            ]);

        // Verify password is stored hashed in DB
        $editor = User::where('username', 'editor')->firstOrFail();
        $this->assertNotSame('editorPass123', $editor->password);
        $this->assertTrue(Hash::check('editorPass123', $editor->password));

        // Duplicate username -> 409 Conflict
        $this->postJson('/api/users', [
            'username' => 'editor',
            'password' => 'anotherPass123',
        ])->assertStatus(409)
            ->assertJson(['error' => 'conflict']);

        // LIST all users (never exposes passwords)
        $this->getJson('/api/users')
            ->assertStatus(200)
            ->assertJson(['users' => ['admin', 'editor']]);

        // CHECK single user (exists)
        $this->getJson('/api/users?user=editor')
            ->assertStatus(200)
            ->assertJson(['user' => 'editor', 'exists' => true]);

        // CHECK non-existent user -> 404
        $this->getJson('/api/users?user=ghost')
            ->assertStatus(404)
            ->assertJson(['error' => 'not_found']);

        // UPDATE password
        $this->putJson('/api/users/editor', [
            'password' => 'newPassword999',
        ])->assertStatus(200)
            ->assertJson([
                'message' => 'Password updated successfully',
                'user' => 'editor',
            ]);

        $editor->refresh();
        $this->assertTrue(Hash::check('newPassword999', $editor->password));

        // Issue a Sanctum token for editor, then delete editor -> tokens must be revoked
        $editor->createToken('editor-device');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->deleteJson('/api/users/editor')
            ->assertStatus(200)
            ->assertJson([
                'message' => 'User deleted successfully',
                'user' => 'editor',
            ]);

        $this->assertDatabaseMissing('users', ['username' => 'editor']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_username_and_password_validation(): void
    {
        $this->authenticate();

        // Invalid characters in username and too-short password
        $this->postJson('/api/users', [
            'username' => 'bad user!',
            'password' => '123',
        ])->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['username', 'password']]);
    }
}
