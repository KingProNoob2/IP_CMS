<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Zvire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ZvirataTest extends TestCase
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

    public function test_public_can_filter_and_sort_zvirata_safely(): void
    {
        Zvire::create([
            'name' => 'Gekončík noční',
            'content' => 'Popis 1',
            'price' => 1500.00,
            'image' => '/api/attachments/gekon.jpg',
            'datum_pridani' => '2026-01-10 10:00:00',
            'stav' => 'available',
        ]);

        Zvire::create([
            'name' => 'Krajta královská',
            'content' => 'Popis 2',
            'price' => 3500.50,
            'image' => '/api/attachments/krajta.jpg',
            'datum_pridani' => '2026-02-15 10:00:00',
            'stav' => 'reserved',
        ]);

        Zvire::create([
            'name' => 'Agama vousatá',
            'content' => 'Popis 3',
            'price' => 800.00,
            'image' => '/api/attachments/agama.jpg',
            'datum_pridani' => '2026-03-20 10:00:00',
            'stav' => 'available',
        ]);

        // Filter by stav=available and sort by price ASC
        $response = $this->getJson('/api/zvirata?stav=available&sort=price&order=asc');
        $response->assertStatus(200)
            ->assertJsonCount(2);

        $data = $response->json();
        $this->assertSame('Agama vousatá', $data[0]['name']);
        $this->assertEquals(800.0, $data[0]['price']);
        $this->assertSame('Gekončík noční', $data[1]['name']);
        $this->assertEquals(1500.0, $data[1]['price']);

        // Invalid sort parameter (SQL injection attempt) is safely ignored
        $injection = $this->getJson('/api/zvirata?sort=price;DROP%20TABLE%20zvirata&order=desc');
        $injection->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_authenticated_user_can_crud_zvire(): void
    {
        $this->authenticate();

        // CREATE (POST)
        $createResponse = $this->postJson('/api/zvirata', [
            'Name' => 'Chameleon jemenský',
            'Content' => 'Zdravý samec z vlastního odchovu.',
            'Price' => 1299.50,
            'Image' => '/api/attachments/chameleon.jpg',
            'Stav' => 'available',
        ]);

        $createResponse->assertStatus(201);

        $uid = $createResponse->json('uid');
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $uid
        );
        $createResponse->assertHeader('Location', '/api/zvirata/'.$uid);
        $this->assertEquals(1299.5, $createResponse->json('price'));

        // READ ONE (GET)
        $this->getJson('/api/zvirata/'.$uid)
            ->assertStatus(200)
            ->assertJson([
                'uid' => $uid,
                'name' => 'Chameleon jemenský',
                'stav' => 'available',
            ]);

        // UPDATE (PUT) - omit Image so existing image stays preserved
        $this->putJson('/api/zvirata/'.$uid, [
            'Name' => 'Chameleon jemenský (rezervováno)',
            'Content' => 'Zdravý samec z vlastního odchovu.',
            'Price' => 1100,
            'Stav' => 'reserved',
        ])->assertStatus(200)
            ->assertJson([
                'uid' => $uid,
                'name' => 'Chameleon jemenský (rezervováno)',
                'image' => '/api/attachments/chameleon.jpg',
                'stav' => 'reserved',
            ]);

        // DELETE
        $this->deleteJson('/api/zvirata/'.$uid)
            ->assertStatus(204);

        // GET AFTER DELETE -> 404
        $this->getJson('/api/zvirata/'.$uid)
            ->assertStatus(404)
            ->assertJson(['error' => 'not_found']);
    }

    public function test_invalid_price_and_stav_return_422(): void
    {
        $this->authenticate();

        // Negative price and invalid stav
        $this->postJson('/api/zvirata', [
            'Name' => 'Test',
            'Content' => 'Desc',
            'Price' => -50,
            'Image' => '/api/attachments/img.jpg',
            'Stav' => 'unknown_status',
        ])->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['Price', 'Stav']]);

        // Price exceeding DECIMAL(10,2) upper bound
        $this->postJson('/api/zvirata', [
            'Name' => 'Test',
            'Content' => 'Desc',
            'Price' => 100000000.00,
            'Image' => '/api/attachments/img.jpg',
            'Stav' => 'available',
        ])->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['Price']]);
    }
}
