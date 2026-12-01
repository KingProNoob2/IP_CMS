<?php

namespace Tests\Feature;

use App\Models\ScrapedAnimal;
use App\Models\User;
use App\Services\AnimalScraperService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_delete_own_account_or_reopen_first_run_setup(): void
    {
        $admin = User::create([
            'username' => 'admin',
            'password' => 'strongPass123',
        ]);

        Sanctum::actingAs($admin);

        // Attempting to delete own account (also the last remaining account) must fail with 409
        $this->deleteJson('/api/users/admin')
            ->assertStatus(409)
            ->assertJson(['error' => 'conflict']);

        $this->assertSame(1, User::count());

        // First-run setup must remain locked
        $this->getJson('/api/setup/status')
            ->assertStatus(200)
            ->assertExactJson(['needs_setup' => false]);
    }

    public function test_updating_user_password_revokes_existing_sanctum_tokens(): void
    {
        $admin = User::create([
            'username' => 'admin',
            'password' => 'adminPass123',
        ]);
        $editor = User::create([
            'username' => 'editor',
            'password' => 'editorPass123',
        ]);

        $editor->createToken('stolen-session');
        $this->assertSame(1, $editor->tokens()->count());

        Sanctum::actingAs($admin);

        $this->putJson('/api/users/editor', [
            'password' => 'newSecurePass456',
        ])->assertStatus(200);

        $this->assertSame(0, $editor->fresh()->tokens()->count());
    }

    public function test_novinka_rejects_unsafe_attachment_url_schemes(): void
    {
        $admin = User::create([
            'username' => 'admin',
            'password' => 'adminPass123',
        ]);
        Sanctum::actingAs($admin);

        foreach ([
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            '//evil.example.com/payload.pdf',
            '/api/attachments/../../.env',
            'ftp://example.com/file.pdf',
        ] as $badUrl) {
            $this->postJson('/api/novinky', [
                'Title' => 'Test',
                'Subtitle' => 'Sub',
                'Content' => 'Body',
                'Přílohy' => [$badUrl],
            ])->assertStatus(422)
                ->assertJson(['error' => 'validation_failed']);
        }
    }

    public function test_pdf_attachments_force_download_with_sandbox_csp(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/sample.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

        $response = $this->get('/api/attachments/sample.pdf');

        $response->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; sandbox");

        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_scraped_animal_resource_never_reflects_untrusted_host_header(): void
    {
        ScrapedAnimal::create([
            'source_url' => 'https://www.frydekmistek.cz/odchycene-kocky/host-test/',
            'title' => 'Odchyt 10. 11. 2026: (E.č. 1401/26)',
            'content' => 'Test host reflection',
            'capture_date' => '2026-11-10',
            'images' => ['/api/attachments/scraped-test.png'],
            'source_images' => ['https://www.frydekmistek.cz/wp-content/uploads/2026/11/test.png'],
            'scraped_at' => now(),
        ]);

        $response = $this->withHeaders(['Host' => 'evil.attacker.test'])
            ->getJson('/api/zvirata');

        $response->assertStatus(200);
        $imageUrl = $response->json('0.images.0');
        $this->assertStringNotContainsString('evil.attacker.test', $imageUrl);
        $this->assertStringStartsWith(rtrim((string) config('app.url'), '/'), $imageUrl);
    }

    public function test_cors_is_scoped_to_public_read_routes_and_blocked_on_auth_routes(): void
    {
        // Public read endpoint includes CORS header
        $this->withHeaders(['Origin' => 'https://external-site.cz'])
            ->getJson('/api/zvirata')
            ->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', '*');

        // Auth/setup endpoints must NOT grant wildcard CORS
        $authResponse = $this->withHeaders(['Origin' => 'https://external-site.cz'])
            ->getJson('/api/setup/status');
        $authResponse->assertStatus(200);
        $this->assertNull($authResponse->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_global_security_headers_are_applied_to_html_and_api_responses(): void
    {
        $html = $this->get('/');
        $html->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotNull($html->headers->get('Content-Security-Policy'));

        $api = $this->getJson('/api/zvirata');
        $api->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_scraper_blocks_non_standard_ports_credentials_and_redirects(): void
    {
        Storage::fake('local');

        $listingHtml = <<<'HTML'
<!doctype html>
<html lang="cs">
<body>
<main class="content-post">
    <article class="card-item news-card">
        <a href="https://user:pass@www.frydekmistek.cz/odchycene-kocky/cred-bypass/">
            <img src="https://www.frydekmistek.cz:8443/wp-content/uploads/bad-port.png">
        </a>
        <h3 class="h4">Blocked creds & port</h3>
    </article>
    <article class="card-item news-card">
        <a href="//evil.example.com/protocol-relative/">
            <img src="//evil.example.com/img.png">
        </a>
        <h3 class="h4">Blocked protocol relative</h3>
    </article>
    <article class="card-item news-card">
        <a href="https://www.frydekmistek.cz/odchycene-kocky/redirect-cat/">
            <img src="https://www.frydekmistek.cz/wp-content/uploads/redirect.png">
        </a>
        <h3 class="h4">Redirecting entry</h3>
    </article>
</main>
</body>
</html>
HTML;

        Http::fake([
            AnimalScraperService::BASE_URL => Http::response($listingHtml, 200),
            'https://www.frydekmistek.cz/odchycene-kocky/redirect-cat/' => Http::response('', 302, [
                'Location' => 'http://169.254.169.254/latest/meta-data/',
            ]),
        ]);

        $admin = User::create([
            'username' => 'admin',
            'password' => 'adminPass123',
        ]);
        Sanctum::actingAs($admin);

        // Redirect on detail page must fail safely with 502 without following to internal IP
        $this->postJson('/api/zvirata/scrape', ['pages' => 1])
            ->assertStatus(502)
            ->assertJson(['error' => 'upstream_error']);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), '169.254.169.254'));
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'cred-bypass'));
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'evil.example.com'));
    }

    public function test_sanctum_token_expiration_and_password_minimum_are_enforced(): void
    {
        $this->assertGreaterThan(0, (int) config('sanctum.expiration'));

        $this->postJson('/api/setup', [
            'username' => 'admin',
            'password' => 'short77',
            'password_confirmation' => 'short77',
        ])->assertStatus(422)
            ->assertJsonStructure(['error', 'details' => ['password']]);
    }
}
