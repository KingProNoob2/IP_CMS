<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_unknown_api_route_returns_json_404_not_spa_html(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertStatus(404)
            ->assertJson(['error' => 'not_found']);
    }
}
