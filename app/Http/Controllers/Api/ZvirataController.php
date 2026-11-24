<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreZvireRequest;
use App\Http\Requests\UpdateZvireRequest;
use App\Http\Resources\ZvireResource;
use App\Models\Zvire;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * REST Controller for Zvířata (Animals) backed by Eloquent + MySQL.
 */
class ZvirataController extends Controller
{
    /**
     * GET /api/zvirata
     * Lists all animals with optional ?stav=, ?sort=, and ?order= query parameters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $stav = is_string($request->query('stav')) ? $request->query('stav') : null;
        $sort = is_string($request->query('sort')) ? $request->query('sort') : null;
        $order = is_string($request->query('order')) ? $request->query('order') : null;

        $animals = Zvire::query()
            ->filterByStav($stav)
            ->sorted($sort, $order)
            ->get();

        return ZvireResource::collection($animals);
    }

    /**
     * GET /api/zvirata/{zvire}
     * Shows a single animal by UID (via Laravel Route Model Binding).
     */
    public function show(Zvire $zvire): ZvireResource
    {
        return new ZvireResource($zvire);
    }

    /**
     * POST /api/zvirata
     * Creates a new animal listing. Server sets UID (UUID v4) and datum_pridani (UTC).
     */
    public function store(StoreZvireRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $zvire = Zvire::create([
            'name' => $validated['Name'],
            'content' => $validated['Content'],
            'price' => (float) $validated['Price'],
            'image' => $validated['Image'],
            'datum_pridani' => now('UTC'),
            'stav' => $validated['Stav'],
        ]);

        return (new ZvireResource($zvire))
            ->response()
            ->setStatusCode(201)
            ->header('Location', '/api/zvirata/'.$zvire->uid);
    }

    /**
     * PUT /api/zvirata/{zvire}
     * Updates an existing animal listing (UID and datum_pridani remain unchanged).
     */
    public function update(UpdateZvireRequest $request, Zvire $zvire): ZvireResource
    {
        $validated = $request->validated();

        $data = [
            'name' => $validated['Name'],
            'content' => $validated['Content'],
            'price' => (float) $validated['Price'],
            'stav' => $validated['Stav'],
        ];

        if (array_key_exists('Image', $validated)) {
            $data['image'] = $validated['Image'];
        }

        $zvire->update($data);

        return new ZvireResource($zvire->fresh());
    }

    /**
     * DELETE /api/zvirata/{zvire}
     * Deletes an animal listing and returns 204 No Content.
     */
    public function destroy(Zvire $zvire): Response
    {
        $zvire->delete();

        return response()->noContent();
    }
}
