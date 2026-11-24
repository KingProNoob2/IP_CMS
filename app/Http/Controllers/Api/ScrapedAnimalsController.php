<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScrapeAnimalsRequest;
use App\Http\Resources\ScrapedAnimalResource;
use App\Models\ScrapedAnimal;
use App\Services\AnimalScraperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * REST Controller for scraped animals from Frydek-Mistek Municipal Police.
 */
class ScrapedAnimalsController extends Controller
{
    /**
     * GET /api/zvirata
     * Lists scraped animals ordered by capture date (newest first).
     * Supports optional ?search= keyword filter and ?limit= cap.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = is_string($request->query('search')) ? $request->query('search') : null;
        $limit = $request->query('limit');

        $query = ScrapedAnimal::query()
            ->search($search)
            ->orderByDesc('capture_date')
            ->orderByDesc('scraped_at');

        if (is_numeric($limit) && (int) $limit > 0) {
            $query->limit(min((int) $limit, 200));
        }

        return ScrapedAnimalResource::collection($query->get());
    }

    /**
     * GET /api/zvirata/{animal}
     * Shows a single scraped animal by UID (via Laravel Route Model Binding).
     */
    public function show(ScrapedAnimal $animal): ScrapedAnimalResource
    {
        return new ScrapedAnimalResource($animal);
    }

    /**
     * POST /api/zvirata/scrape
     * Triggers scraping from frydekmistek.cz and upserts animals + pictures into storage.
     */
    public function scrape(ScrapeAnimalsRequest $request, AnimalScraperService $scraper): JsonResponse
    {
        $validated = $request->validated();
        $pages = $validated['pages'] ?? 1;
        $downloadImages = $validated['download_images'] ?? true;

        try {
            $summary = $scraper->scrape($pages, $downloadImages);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => 'upstream_error',
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json(array_merge([
            'message' => 'Scraping completed successfully.',
        ], $summary), 200);
    }

    /**
     * DELETE /api/zvirata/{animal}
     * Deletes a scraped animal record and returns 204 No Content.
     */
    public function destroy(ScrapedAnimal $animal): Response
    {
        $animal->delete();

        return response()->noContent();
    }
}
