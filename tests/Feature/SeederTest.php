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

    public function test_database_seeder_populates_admin_without_placeholder_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->first();
        $this->assertNotNull($admin);
        $this->assertNull($admin->email);
        $this->assertSame(0, Novinka::count());

        // Verify seeded admin can authenticate
        $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => env('ADMIN_DEFAULT_PASSWORD', 'password123'),
        ])->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'user']);
    }
}
