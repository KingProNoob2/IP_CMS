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
use RuntimeException;

/**
 * REST Controller for scraped animals from Frydek-Mistek Municipal Police.
 */
class ScrapedAnimalsController extends Controller
{
    private const DEFAULT_LIMIT = 200;

    private const MAX_LIMIT = 200;

    /**
     * GET /api/zvirata
     * Lists scraped animals ordered by capture date (newest first).
     * Supports optional ?search= keyword filter and ?limit= cap (default/max 200).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = is_string($request->query('search')) ? $request->query('search') : null;
        $rawLimit = $request->query('limit');
        $limit = is_numeric($rawLimit) && (int) $rawLimit > 0
            ? min((int) $rawLimit, self::MAX_LIMIT)
            : self::DEFAULT_LIMIT;

        $query = ScrapedAnimal::query()
            ->search($search)
            ->orderByDesc('capture_date')
            ->orderByDesc('scraped_at')
            ->limit($limit);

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
}
