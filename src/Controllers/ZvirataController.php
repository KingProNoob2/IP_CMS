<?php

namespace App\Controllers;

use App\Repositories\ZvirataRepository;
use App\Utils\Uuid;
use App\Validator;

/**
 * ZvirataController
 * 
 * Handles HTTP requests for animal listings.
 * Methods:
 * - index()   -> GET /api/zvirata (?stav=...&sort=...&order=...)
 * - show()    -> GET /api/zvirata/{uid}
 * - store()   -> POST /api/zvirata
 * - update()  -> PUT /api/zvirata/{uid}
 * - destroy() -> DELETE /api/zvirata/{uid}
 */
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
     * Lists animals with optional ?stav=, ?sort=, and ?order= query params.
     * 
     * @return void
     */
    public function index(): void {
        $stav = isset($_GET['stav']) && is_string($_GET['stav']) ? $_GET['stav'] : null;
        $sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : null;
        $order = isset($_GET['order']) && is_string($_GET['order']) ? $_GET['order'] : null;

        $animals = $this->repository->findAll($stav, $sort, $order);
        $this->sendJson(200, $animals);
    }

    /**
     * GET /api/zvirata/{uid}
     * Shows a single animal by UID.
     * 
     * @param string $uid
     * @return void
     */
    public function show(string $uid): void {
        $animal = $this->repository->findByUid($uid);
        if (!$animal) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "Animal '{$uid}' not found."]);
        }
        $this->sendJson(200, $animal);
    }

    /**
     * POST /api/zvirata
     * Creates a new animal listing.
     * 
     * @return void
     */
    public function store(): void {
        $body = $this->readJsonBody();

        if (!$this->validator->validateZvirata($body, false)) {
            $this->sendJson(422, [
                'error'   => 'validation_failed',
                'details' => $this->validator->getErrors()
            ]);
        }

        $uid = Uuid::v4();
        $datumPridani = gmdate('Y-m-d H:i:s');

        $created = $this->repository->create([
            'uid'           => $uid,
            'name'          => trim($body['Name']),
            'content'       => trim($body['Content']),
            'price'         => (float)$body['Price'],
            'image'         => trim($body['Image']),
            'datum_pridani' => $datumPridani,
            'stav'          => $body['Stav'],
        ]);

        header("Location: /api/zvirata/{$uid}");
        $this->sendJson(201, $created);
    }

    /**
     * PUT /api/zvirata/{uid}
     * Updates an existing animal listing.
     * 
     * @param string $uid
     * @return void
     */
    public function update(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "Animal '{$uid}' not found."]);
        }

        $body = $this->readJsonBody();

        if (!$this->validator->validateZvirata($body, true)) {
            $this->sendJson(422, [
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

        $this->sendJson(200, $updated);
    }

    /**
     * DELETE /api/zvirata/{uid}
     * Deletes an animal listing.
     * 
     * @param string $uid
     * @return void
     */
    public function destroy(string $uid): void {
        $existing = $this->repository->findByUid($uid);
        if (!$existing) {
            $this->sendJson(404, ['error' => 'not_found', 'message' => "Animal '{$uid}' not found."]);
        }

        $this->repository->delete($uid);
        http_response_code(204);
        exit;
    }

    /**
     * Reads raw JSON body from HTTP request.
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
     * Sends a JSON response and exits.
     * 
     * @param int $status HTTP status code
     * @param mixed $data Response payload
     * @return void
     */
    private function sendJson(int $status, mixed $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
