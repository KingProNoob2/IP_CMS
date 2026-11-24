<?php

namespace Tests\Feature;

use App\Models\Novinka;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NovinkyTest extends TestCase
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

    public function test_public_can_list_novinky_ordered_by_newest_first(): void
    {
        $older = Novinka::create([
            'title' => 'Starší článek',
            'subtitle' => 'Podnadpis 1',
            'content' => 'Obsah 1',
            'prilohy' => null,
            'timestamp' => '2026-01-01 10:00:00',
        ]);

        $newer = Novinka::create([
            'title' => 'Novější článek',
            'subtitle' => 'Podnadpis 2',
            'content' => 'Obsah 2',
            'prilohy' => ['/api/attachments/test.pdf'],
            'timestamp' => '2026-05-01 12:00:00',
        ]);

        $response = $this->getJson('/api/novinky');

        $response->assertStatus(200)
            ->assertJsonCount(2);

        $data = $response->json();
        $this->assertSame($newer->uid, $data[0]['uid']);
        $this->assertSame($older->uid, $data[1]['uid']);
        // Verify unescaped Czech diacritics in raw JSON
        $response->assertSee('Novější článek', false);
    }

    public function test_authenticated_user_can_crud_novinka_with_czech_diacritics(): void
    {
        $this->authenticate();

        // CREATE (POST)
        $createResponse = $this->postJson('/api/novinky', [
            'Title' => 'Příliš žluťoučký kůň',
            'Subtitle' => 'Úpěl ďábelské ódy',
            'Content' => 'Podrobný text zprávy s českou diakritikou: ěščřžýáíéůú.',
            'Přílohy' => ['/api/attachments/letak.pdf'],
        ]);

        $createResponse->assertStatus(201);

        $uid = $createResponse->json('uid');
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $uid
        );
        $createResponse->assertHeader('Location', '/api/novinky/'.$uid);
        $createResponse->assertSee('Příliš žluťoučký kůň', false);

        $originalTimestamp = $createResponse->json('timestamp');
        $this->assertNotEmpty($originalTimestamp);

        // READ ONE (GET)
        $this->getJson('/api/novinky/'.$uid)
            ->assertStatus(200)
            ->assertJson([
                'uid' => $uid,
                'title' => 'Příliš žluťoučký kůň',
                'subtitle' => 'Úpěl ďábelské ódy',
                'prilohy' => ['/api/attachments/letak.pdf'],
            ]);

        // UPDATE (PUT) - explicitly clear Přílohy with null
        $updateResponse = $this->putJson('/api/novinky/'.$uid, [
            'Title' => 'Aktualizovaný titulek',
            'Subtitle' => 'Nový podnadpis',
            'Content' => 'Aktualizovaný obsah',
            'Přílohy' => null,
        ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'uid' => $uid,
                'title' => 'Aktualizovaný titulek',
                'prilohy' => null,
                'timestamp' => $originalTimestamp,
            ]);

        // DELETE
        $this->deleteJson('/api/novinky/'.$uid)
            ->assertStatus(204);

        // GET AFTER DELETE -> 404
        $this->getJson('/api/novinky/'.$uid)
            ->assertStatus(404)
            ->assertJson(['error' => 'not_found']);
    }

    public function test_string_zero_is_accepted_as_valid_non_empty_field(): void
    {
        $this->authenticate();

        $this->postJson('/api/novinky', [
            'Title' => '0',
            'Subtitle' => '0',
            'Content' => '0',
        ])->assertStatus(201)
            ->assertJson([
                'title' => '0',
                'subtitle' => '0',
                'content' => '0',
            ]);
    }

    public function test_validation_returns_422_with_details_for_missing_fields(): void
    {
        $this->authenticate();

        $response = $this->postJson('/api/novinky', []);

        $response->assertStatus(422)
            ->assertJson([
                'error' => 'validation_failed',
            ])
            ->assertJsonStructure([
                'error',
                'details' => ['Title', 'Subtitle', 'Content'],
            ]);
    }

    public function test_malformed_and_non_object_json_return_400(): void
    {
        $this->authenticate();

        // Malformed JSON
        $this->call('POST', '/api/novinky', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{invalid json')
            ->assertStatus(400)
            ->assertJson(['error' => 'bad_request']);

        // Non-object JSON (string scalar)
        $this->call('POST', '/api/novinky', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '"just a string"')
            ->assertStatus(400)
            ->assertJson(['error' => 'bad_request']);

        // Non-object JSON (list array)
        $this->call('POST', '/api/novinky', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '[1, 2, 3]')
            ->assertStatus(400)
            ->assertJson(['error' => 'bad_request']);
    }

    public function test_unsupported_http_method_returns_405_json(): void
    {
        $this->patchJson('/api/novinky')
            ->assertStatus(405)
            ->assertJson(['error' => 'method_not_allowed']);
    }
}
