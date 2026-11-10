<?php

namespace App\Controllers;

use App\Repositories\NovinkyRepository;
use App\Utils\Uuid;
use App\Validator;

/**
 * NovinkyController
 * 
 * Handles HTTP requests for news (novinky).
 * Methods:
 * - index()   -> GET /api/novinky
 * - show()    -> GET /api/novinky/{uid}
 * - store()   -> POST /api/novinky
 * - update()  -> PUT /api/novinky/{uid}
 * - destroy() -> DELETE /api/novinky/{uid}
 */
class NovinkyController {
    private NovinkyRepository $repository;
    private Validator $validator;

    /**
     * @param NovinkyRepository|null $repo
     * @param Validator|null $validator
     */
    public function __construct(?NovinkyRepository $repo = null, ?Validator $validator = null) {
        $this->repository = $repo ?? new NovinkyRepository();
        $this->validator = $validator ?? new Validator();
    }

    /**
     * GET /api/novinky
     * Lists all news.
     * 
     * @return void
     */
    public function index(): void {
        $articles = $this->repository->findAll();
        $this->sendJson(200, $articles);
    }

    /**
     * GET /api/novinky/{uid}
     * Shows a single article by UID.
     * 
     * @param string $uid
     * @return void
     */
    public function show(string $uid): void {
        $article = $this->repository->findByUid($uid);
        if (!$article) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "Article '{$uid}' not found."]);
        }
        $this->sendJson(200, $article);
    }

    /**
     * POST /api/novinky
     * Creates a new news article.
     * 
     * @return void
     */
    public function store(): void {
        $body = $this->readJsonBody();

        // 1. Validate inputs
        if (!$this->validator->validateNovinky($body, false)) {
            $this->sendJson(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        // 2. Generate UUID and timestamp on the server
        $uid = Uuid::v4();
        $timestamp = gmdate('Y-m-d H:i:s');

        // 3. Save to database
        $created = $this->repository->create([
            'uid'       => $uid,
            'title'     => trim($body['Title']),
            'subtitle'  => trim($body['Subtitle']),
            'content'   => trim($body['Content']),
            'prilohy'   => $body['Přílohy'] ?? ($body['prilohy'] ?? null),
            'timestamp' => $timestamp,
        ]);

        header("Location: /api/novinky/{$uid}");
        $this->sendJson(201, $created);
    }

    /**
     * PUT /api/novinky/{uid}
     * Updates an existing news article.
     * 
     * @param string $uid
     * @return void
     */
    public function update(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "Article '{$uid}' not found."]);
        }

        $body = $this->readJsonBody();

        if (!$this->validator->validateNovinky($body, true)) {
            $this->sendJson(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        $prilohy = $existing['prilohy'];
        if (array_key_exists('Přílohy', $body)) {
            $prilohy = $body['Přílohy'];
        } elseif (array_key_exists('prilohy', $body)) {
            $prilohy = $body['prilohy'];
        }

        $updated = $this->repository->update($uid, [
            'title'    => trim($body['Title']),
            'subtitle' => trim($body['Subtitle']),
            'content'  => trim($body['Content']),
            'prilohy'  => $prilohy,
        ]);

        $this->sendJson(200, $updated);
    }

    /**
     * DELETE /api/novinky/{uid}
     * Deletes a news article.
     * 
     * @param string $uid
     * @return void
     */
    public function destroy(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "Article '{$uid}' not found."]);
        }

        $this->repository->delete($uid);
        http_response_code(204);
        exit;
    }

    /**
     * Reads and parses raw JSON from the HTTP request body.
     * 
     * @return array<string, mixed>
     */
    private function readJsonBody(): array {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Request body is empty, JSON expected.']);
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'Malformed JSON: ' . json_last_error_msg()]);
        }

        if (!is_array($data)) {
            $this->sendJson(400, ['error' => 'bad_request', 'message' => 'JSON body must be an object.']);
        }

        return $data;
    }

    /**
     * Sends a JSON HTTP response and terminates the script.
     * 
     * @param int $status HTTP status code
     * @param mixed $data Data to encode as JSON
     * @return void
     */
    private function sendJson(int $status, mixed $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
