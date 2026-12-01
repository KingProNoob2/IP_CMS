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

class AnimalScraperTest extends TestCase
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

    /**
     * Minimal valid 1x1 PNG binary for faking downloaded animal pictures.
     */
    private function fakePngBytes(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );
    }

    private function fakeSiteResponses(): void
    {
        $page1Html = <<<'HTML'
<!doctype html>
<html lang="cs">
<body>
<main class="content-post">
    <article class="card-item news-card">
        <a href="https://www.frydekmistek.cz/odchycene-kocky/kocka-1/" class="img-bg-wrap">
            <img src="https://www.frydekmistek.cz/wp-content/uploads/2026/11/cat1-thumb.png">
        </a>
        <h3 class="h4">Odchyt 07. 11. 2026: (E.č. 1386/26, samice)</h3>
    </article>
    <article class="card-item news-card">
        <a href="https://evil.example.com/ssrf-attempt/">
            <img src="https://evil.example.com/bad.png">
        </a>
        <h3 class="h4">Blocked external host</h3>
    </article>
    <nav class="navigation pagination-news">
        <div class="nav-links">
            <a class="next page-numbers" href="https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/page/2/">Next</a>
        </div>
    </nav>
</main>
</body>
</html>
HTML;

        $page2Html = <<<'HTML'
<!doctype html>
<html lang="cs">
<body>
<main class="content-post">
    <article class="card-item news-card">
        <a href="https://www.frydekmistek.cz/odchycene-kocky/kocka-2/" class="img-bg-wrap">
            <img src="https://www.frydekmistek.cz/wp-content/uploads/2026/10/cat2-thumb.png">
        </a>
        <h3 class="h4">Odchyt 13. 10. 2026: (E.č. 1367/26, samec)</h3>
    </article>
</main>
</body>
</html>
HTML;

        $detail1Html = <<<'HTML'
<!doctype html>
<html lang="cs">
<body>
<main>
    <article class="content-post">
        <h1>Odchyt 07. 11. 2026: (E.č. 1386/26, samice)</h1>
        <div class="wysiwyg-content">
            <img src="https://www.frydekmistek.cz/wp-content/uploads/2026/11/cat1-small.png"
                 srcset="https://www.frydekmistek.cz/wp-content/uploads/2026/11/cat1-small.png 300w, https://www.frydekmistek.cz/wp-content/uploads/2026/11/cat1-full.png 1440w">
            <ul class="wp-block-list">
                <li>nalezena v ul. Na Aleji, Frýdek</li>
                <li>přítulná, bez čipu</li>
            </ul>
            <figure class="wp-block-image">
                <img src="https://www.frydekmistek.cz/wp-content/uploads/2026/11/cat1-extra.png">
            </figure>
        </div>
    </article>
</main>
</body>
</html>
HTML;

        $detail2Html = <<<'HTML'
<!doctype html>
<html lang="cs">
<body>
<main>
    <article class="content-post">
        <h1>Odchyt 13. 10. 2026: (E.č. 1367/26, samec)</h1>
        <div class="wysiwyg-content">
            <img src="https://www.frydekmistek.cz/wp-content/uploads/2026/10/cat2-full.png">
            <p>Odchycen u Hypermarketu Albert, Místek.</p>
        </div>
    </article>
</main>
</body>
</html>
HTML;

        $png = $this->fakePngBytes();

        Http::fake([
            AnimalScraperService::BASE_URL => Http::response($page1Html, 200),
            AnimalScraperService::BASE_URL.'page/2/' => Http::response($page2Html, 200),
            'https://www.frydekmistek.cz/odchycene-kocky/kocka-1/' => Http::response($detail1Html, 200),
            'https://www.frydekmistek.cz/odchycene-kocky/kocka-2/' => Http::response($detail2Html, 200),
            'https://www.frydekmistek.cz/wp-content/uploads/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);
    }

    public function test_unauthenticated_scrape_request_returns_401(): void
    {
        $this->postJson('/api/zvirata/scrape')
            ->assertStatus(401)
            ->assertJson(['error' => 'unauthorized']);
    }

    public function test_authenticated_scrape_stores_animals_text_and_pictures_idempotently(): void
    {
        Storage::fake('local');
        $this->fakeSiteResponses();
        $this->authenticate();

        // First scrape across 2 pages
        $response = $this->postJson('/api/zvirata/scrape', [
            'pages' => 2,
            'download_images' => true,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'pages_scraped' => 2,
                'animals_found' => 2,
                'created' => 2,
                'updated' => 0,
                'images_downloaded' => 3,
            ]);

        // Verify SSRF block: evil.example.com was never contacted
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'evil.example.com'));

        // Verify public GET /api/zvirata returns animals sorted by capture_date DESC with unescaped Czech text
        $list = $this->getJson('/api/zvirata');
        $list->assertStatus(200)
            ->assertJsonCount(2);

        $animals = $list->json();
        $this->assertSame('Odchyt 07. 11. 2026: (E.č. 1386/26, samice)', $animals[0]['title']);
        $this->assertSame('2026-11-07', $animals[0]['capture_date']);
        $this->assertSame("nalezena v ul. Na Aleji, Frýdek\npřítulná, bez čipu", $animals[0]['content']);
        $this->assertCount(2, $animals[0]['images']);
        $this->assertSame(
            'https://www.frydekmistek.cz/wp-content/uploads/2026/11/cat1-full.png',
            $animals[0]['source_images'][0]
        );
        $list->assertSee('nalezena v ul. Na Aleji, Frýdek', false);

        // Verify downloaded picture is returned as a full absolute URL and served via GET /api/attachments/{filename}
        $localImageUrl = $animals[0]['images'][0];
        $this->assertStringStartsWith('http', $localImageUrl);
        $this->assertStringContainsString('/api/attachments/scraped-', $localImageUrl);
        $this->get($localImageUrl)
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Re-running scrape updates records without duplicating animals or re-downloading images
        $secondScrape = $this->postJson('/api/zvirata/scrape', [
            'pages' => 2,
            'download_images' => true,
        ]);

        $secondScrape->assertStatus(200)
            ->assertJson([
                'animals_found' => 2,
                'created' => 0,
                'updated' => 2,
                'images_downloaded' => 0,
            ]);

        $this->assertSame(2, ScrapedAnimal::count());

        // Search filter works on Czech text
        $this->getJson('/api/zvirata?search=Albert')
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.capture_date', '2026-10-13');

        // Single record GET works, and DELETE is not allowed on external scraped records
        $uid = $animals[0]['uid'];
        $this->getJson('/api/zvirata/'.$uid)
            ->assertStatus(200)
            ->assertJson(['uid' => $uid]);

        $this->deleteJson('/api/zvirata/'.$uid)
            ->assertStatus(405)
            ->assertJson(['error' => 'method_not_allowed']);
    }

    public function test_animal_list_and_images_are_publicly_accessible_from_external_origins(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/scraped-public-cat.png', $this->fakePngBytes());

        $animal = ScrapedAnimal::create([
            'source_url' => 'https://www.frydekmistek.cz/odchycene-kocky/public-cat/',
            'title' => 'Odchyt 10. 11. 2026: (E.č. 1400/26, samice)',
            'content' => 'nalezena u nádraží, Frýdek',
            'capture_date' => '2026-11-10',
            'images' => ['/api/attachments/scraped-public-cat.png'],
            'source_images' => ['https://www.frydekmistek.cz/wp-content/uploads/2026/11/public-cat.png'],
            'scraped_at' => now(),
        ]);

        $originHeaders = ['Origin' => 'https://external-website.cz'];

        // Preflight CORS check for external browser requests
        $this->withHeaders([
            'Origin' => 'https://external-website.cz',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/zvirata')
            ->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', '*');

        // Public unauthenticated list request with Origin header returns absolute image URLs and CORS header
        $listResponse = $this->withHeaders($originHeaders)
            ->getJson('/api/zvirata');

        $listResponse->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonCount(1);

        $imageUrl = $listResponse->json('0.images.0');
        $this->assertStringStartsWith('http', $imageUrl);
        $this->assertStringEndsWith('/api/attachments/scraped-public-cat.png', $imageUrl);

        // Public unauthenticated detail endpoint with Origin header
        $this->withHeaders($originHeaders)
            ->getJson('/api/zvirata/'.$animal->uid)
            ->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('uid', $animal->uid);

        // Public unauthenticated image attachment endpoint with Origin header
        $this->withHeaders($originHeaders)
            ->get($imageUrl)
            ->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_scrape_artisan_command_succeeds(): void
    {
        Storage::fake('local');
        $this->fakeSiteResponses();

        $this->artisan('scrape:animals', ['--pages' => 1])
            ->assertExitCode(0);

        $this->assertSame(1, ScrapedAnimal::count());
    }

    public function test_scrape_validation_rejects_excessive_page_count(): void
    {
        $this->authenticate();

        $this->postJson('/api/zvirata/scrape', ['pages' => 999])
            ->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['pages']]);
    }
}
