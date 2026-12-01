<?php

namespace Tests\Feature;

use App\Models\Novinka;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_does_not_create_hardcoded_users_or_placeholder_articles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
        $this->assertSame(0, Novinka::count());
    }

    public function test_first_run_wizard_creates_initial_user_and_locks_subsequent_setup(): void
    {
        // Before setup: needs_setup is true
        $this->getJson('/api/setup/status')
            ->assertStatus(200)
            ->assertExactJson(['needs_setup' => true]);

        // Validation catches missing confirmation, short password, and invalid username
        $this->postJson('/api/setup', [
            'username' => 'bad user!',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['username', 'password']]);

        // Complete first-run setup with valid credentials
        $response = $this->postJson('/api/setup', [
            'username' => 'founder',
            'name' => 'Správce systému',
            'password' => 'strongPass123',
            'password_confirmation' => 'strongPass123',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Initial setup completed successfully.',
                'user' => 'founder',
            ])
            ->assertJsonStructure(['message', 'token', 'user']);

        // User is stored with bcrypt hash (never plaintext)
        $user = User::where('username', 'founder')->firstOrFail();
        $this->assertSame('Správce systému', $user->name);
        $this->assertNull($user->email);
        $this->assertNotSame('strongPass123', $user->password);
        $this->assertTrue(Hash::check('strongPass123', $user->password));

        // Returned Sanctum token works immediately on protected routes
        $token = $response->json('token');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/users')
            ->assertStatus(200)
            ->assertJson(['users' => ['founder']]);

        // Status now reports setup is complete
        $this->getJson('/api/setup/status')
            ->assertStatus(200)
            ->assertExactJson(['needs_setup' => false]);

        // Subsequent setup attempts are locked with 403 even with invalid/empty body
        $this->postJson('/api/setup', [])
            ->assertStatus(403)
            ->assertJson(['error' => 'setup_completed']);

        $this->postJson('/api/setup', [
            'username' => 'attacker',
            'password' => 'attackerPass123',
            'password_confirmation' => 'attackerPass123',
        ])->assertStatus(403)
            ->assertJson(['error' => 'setup_completed']);

        $this->assertSame(1, User::count());

        // Created user can log in via standard /api/auth/login
        $this->postJson('/api/auth/login', [
            'username' => 'founder',
            'password' => 'strongPass123',
        ])->assertStatus(200)
            ->assertJson(['user' => 'founder'])
            ->assertJsonStructure(['message', 'token', 'user']);
    }
}
