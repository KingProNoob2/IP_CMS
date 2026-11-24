<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttachmentTest extends TestCase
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

    public function test_unauthenticated_upload_returns_401(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent('note.txt', 'hello world');

        $this->post('/api/attachments', ['file' => $file], ['Accept' => 'application/json'])
            ->assertStatus(401)
            ->assertJson(['error' => 'unauthorized']);
    }

    public function test_authenticated_user_can_upload_and_download_text_attachment(): void
    {
        Storage::fake('local');
        $this->authenticate();

        $file = UploadedFile::fake()->createWithContent('poznámka.txt', 'Ukázkový text přílohy');

        $upload = $this->post('/api/attachments', ['file' => $file], ['Accept' => 'application/json']);

        $upload->assertStatus(201)
            ->assertJsonStructure(['filename', 'original_name', 'mime', 'size', 'url']);

        $filename = $upload->json('filename');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.txt$/i', $filename);
        $upload->assertHeader('Location', '/api/attachments/'.$filename);

        Storage::disk('local')->assertExists('attachments/'.$filename);

        // Download as public user
        $download = $this->get('/api/attachments/'.$filename);
        $download->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Plain text must force Content-Disposition: attachment
        $disposition = $download->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment', (string) $disposition);
    }

    public function test_disallowed_file_type_is_rejected_with_422(): void
    {
        Storage::fake('local');
        $this->authenticate();

        $phpFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "hi"; ?>');

        $this->post('/api/attachments', ['file' => $phpFile], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['file']]);
    }

    public function test_oversized_file_is_rejected_with_422(): void
    {
        Storage::fake('local');
        $this->authenticate();

        // 6 MB file (limit is 5 MB = 5120 KB)
        $bigFile = UploadedFile::fake()->create('huge.pdf', 6144, 'application/pdf');

        $this->post('/api/attachments', ['file' => $bigFile], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJson(['error' => 'validation_failed'])
            ->assertJsonStructure(['error', 'details' => ['file']]);
    }

    public function test_missing_or_path_traversal_attachment_returns_404(): void
    {
        Storage::fake('local');

        $this->getJson('/api/attachments/nonexistent.png')
            ->assertStatus(404)
            ->assertJson(['error' => 'not_found']);

        $this->getJson('/api/attachments/..%2F..%2F.env')
            ->assertStatus(404);
    }
}
