<?php

namespace App\Controllers;

use App\Repositories\NovinkyRepository;
use App\Utils\Uuid;
use App\Validator;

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
     * @return void
     */
    public function index(): void {
        $items = $this->repository->findAll();
        $this->jsonResponse(200, $items);
    }

    /**
     * GET /api/novinky/{uid}
     * @param string $uid
     * @return void
     */
    public function show(string $uid): void {
        $item = $this->repository->findByUid($uid);
        if (!$item) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => "Novinka with UID '{$uid}' not found."]);
        }
        $this->jsonResponse(200, $item);
    }

    /**
     * POST /api/novinky
     * @return void
     */
    public function store(): void {
        $body = $this->getJsonBody();

        if (!$this->validator->validateNovinky($body, false)) {
            $this->jsonResponse(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        $uid = Uuid::v4();
        $timestamp = gmdate('Y-m-d H:i:s');

        $record = $this->repository->create([
            'uid'       => $uid,
            'title'     => trim($body['Title']),
            'subtitle'  => trim($body['Subtitle']),
            'content'   => trim($body['Content']),
            'prilohy'   => $body['Přílohy'] ?? ($body['prilohy'] ?? null),
            'timestamp' => $timestamp,
        ]);

        header("Location: /api/novinky/{$uid}");
        $this->jsonResponse(201, $record);
    }

    /**
     * PUT /api/novinky/{uid}
     * @param string $uid
     * @return void
     */
    public function update(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => "Novinka with UID '{$uid}' not found."]);
        }

        $body = $this->getJsonBody();

        if (!$this->validator->validateNovinky($body, true)) {
            $this->jsonResponse(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        $updated = $this->repository->update($uid, [
            'title'    => trim($body['Title']),
            'subtitle' => trim($body['Subtitle']),
            'content'  => trim($body['Content']),
            'prilohy'  => array_key_exists('Přílohy', $body)
                ? $body['Přílohy']
                : ($body['prilohy'] ?? $existing['prilohy']),
        ]);

        $this->jsonResponse(200, $updated);
    }

    /**
     * DELETE /api/novinky/{uid}
     * @param string $uid
     * @return void
     */
    public function destroy(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => "Novinka with UID '{$uid}' not found."]);
        }

        $this->repository->delete($uid);
        http_response_code(204);
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function getJsonBody(): array {
        $raw = file_get_contents('php://input');
        if (trim($raw) === '') {
            $this->jsonResponse(400, ['error' => 'bad_request', 'message' => 'Request body is empty, JSON expected.']);
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->jsonResponse(400, ['error' => 'bad_request', 'message' => 'Malformed JSON: ' . json_last_error_msg()]);
        }

        return $data;
    }

    /**
     * @param int $status
     * @param mixed $data
     * @return void
     */
    private function jsonResponse(int $status, mixed $data): void {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
