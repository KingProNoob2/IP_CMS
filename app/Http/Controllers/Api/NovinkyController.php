<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNovinkaRequest;
use App\Http\Requests\UpdateNovinkaRequest;
use App\Http\Resources\NovinkaResource;
use App\Models\Novinka;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * REST Controller for Novinky (News) backed by Eloquent + MySQL.
 */
class NovinkyController extends Controller
{
    /**
     * GET /api/novinky
     * Lists all news articles, newest first.
     */
    public function index(): AnonymousResourceCollection
    {
        $articles = Novinka::query()
            ->orderByDesc('timestamp')
            ->get();

        return NovinkaResource::collection($articles);
    }

    /**
     * GET /api/novinky/{novinka}
     * Shows a single article by UID (via Laravel Route Model Binding).
     */
    public function show(Novinka $novinka): NovinkaResource
    {
        return new NovinkaResource($novinka);
    }

    /**
     * POST /api/novinky
     * Creates a new news article. Server sets UID (UUID v4) and UTC timestamp.
     */
    public function store(StoreNovinkaRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $novinka = Novinka::create([
            'title' => $validated['Title'],
            'subtitle' => $validated['Subtitle'],
            'content' => $validated['Content'],
            'prilohy' => $validated['Přílohy'] ?? null,
            'timestamp' => now('UTC'),
        ]);

        return (new NovinkaResource($novinka))
            ->response()
            ->setStatusCode(201)
            ->header('Location', '/api/novinky/'.$novinka->uid);
    }

    /**
     * PUT /api/novinky/{novinka}
     * Full update of an existing news article (UID and timestamp remain unchanged).
     */
    public function update(UpdateNovinkaRequest $request, Novinka $novinka): NovinkaResource
    {
        $validated = $request->validated();

        $data = [
            'title' => $validated['Title'],
            'subtitle' => $validated['Subtitle'],
            'content' => $validated['Content'],
        ];

        // Allow explicitly clearing Přílohy by passing null
        if ($request->hasPrilohyField()) {
            $data['prilohy'] = $validated['Přílohy'] ?? null;
        }

        $novinka->update($data);

        return new NovinkaResource($novinka->fresh());
    }

    /**
     * DELETE /api/novinky/{novinka}
     * Deletes a news article and returns 204 No Content.
     */
    public function destroy(Novinka $novinka): Response
    {
        $novinka->delete();

        return response()->noContent();
    }
}
