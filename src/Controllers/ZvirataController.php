<?php

namespace App\Controllers;

use App\Repositories\ZvirataRepository;
use App\Utils\Uuid;
use App\Validator;

class ZvirataController {
    private ZvirataRepository $repository;
    private Validator $validator;

    /**
     * @param ZvirataRepository|null $repo
     * @param Validator|null $validator
     */
    public function __construct(?ZvirataRepository $repo = null, ?Validator $validator = null) {
        $this->repository = $repo ?? new ZvirataRepository();
        $this->validator = $validator ?? new Validator();
    }

    /**
     * GET /api/zvirata
     * @return void
     */
    public function index(): void {
        $stav = $_GET['stav'] ?? null;
        $sort = $_GET['sort'] ?? null;
        $order = $_GET['order'] ?? null;

        $items = $this->repository->findAll($stav, $sort, $order);
        $this->jsonResponse(200, $items);
    }

    /**
     * GET /api/zvirata/{uid}
     * @param string $uid
     * @return void
     */
    public function show(string $uid): void {
        $item = $this->repository->findByUid($uid);
        if (!$item) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => "Zvire with UID '{$uid}' not found."]);
        }
        $this->jsonResponse(200, $item);
    }

    /**
     * POST /api/zvirata
     * @return void
     */
    public function store(): void {
        $body = $this->getJsonBody();

        if (!$this->validator->validateZvirata($body, false)) {
            $this->jsonResponse(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        $uid = Uuid::v4();
        $datumPridani = gmdate('Y-m-d H:i:s');

        $record = $this->repository->create([
            'uid'           => $uid,
            'name'          => trim($body['Name']),
            'content'       => trim($body['Content']),
            'price'         => (float)$body['Price'],
            'image'         => trim($body['Image']),
            'datum_pridani' => $datumPridani,
            'stav'          => $body['Stav'],
        ]);

        header("Location: /api/zvirata/{$uid}");
        $this->jsonResponse(201, $record);
    }

    /**
     * PUT /api/zvirata/{uid}
     * @param string $uid
     * @return void
     */
    public function update(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => "Zvire with UID '{$uid}' not found."]);
        }

        $body = $this->getJsonBody();

        if (!$this->validator->validateZvirata($body, true)) {
            $this->jsonResponse(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        $updated = $this->repository->update($uid, [
            'name'    => trim($body['Name']),
            'content' => trim($body['Content']),
            'price'   => (float)$body['Price'],
            'image'   => isset($body['Image']) ? trim($body['Image']) : $existing['image'],
            'stav'    => $body['Stav'],
        ]);

        $this->jsonResponse(200, $updated);
    }

    /**
     * DELETE /api/zvirata/{uid}
     * @param string $uid
     * @return void
     */
    public function destroy(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->jsonResponse(404, ['error' => 'not_found', 'message' => "Zvire with UID '{$uid}' not found."]);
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
