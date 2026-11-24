<?php

namespace Tests\Feature;

use App\Models\Novinka;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_admin_and_novinky(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('username', 'admin')->exists());
        $this->assertGreaterThanOrEqual(2, Novinka::count());

        // Verify seeded admin can authenticate
        $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => env('ADMIN_DEFAULT_PASSWORDADMIN_DEFAULT_PASSWORD', 'password123'),
        ])->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'user']);
    }
}
