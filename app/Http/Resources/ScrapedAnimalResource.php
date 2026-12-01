<?php

namespace App\Http\Resources;

use App\Models\ScrapedAnimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ScrapedAnimal
 */
class ScrapedAnimalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $baseUrl = $this->resolveSafeBaseUrl($request);

        $images = array_map(
            static function (string $path) use ($baseUrl): string {
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    return $path;
                }

                return $baseUrl.'/'.ltrim($path, '/');
            },
            is_array($this->images) ? $this->images : []
        );

        return [
            'uid' => $this->uid,
            'source_url' => $this->source_url,
            'title' => $this->title,
            'content' => $this->content,
            'capture_date' => $this->capture_date?->format('Y-m-d'),
            'images' => $images,
            'source_images' => $this->source_images ?? [],
            'scraped_at' => $this->scraped_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Prevent untrusted Host header reflection in absolute attachment URLs.
     */
    private function resolveSafeBaseUrl(Request $request): string
    {
        $appUrl = rtrim((string) config('app.url', ''), '/');
        $requestHost = strtolower($request->getHost());

        $allowedHosts = array_filter(array_map(
            static fn ($host) => strtolower((string) $host),
            array_merge(
                [parse_url($appUrl, PHP_URL_HOST)],
                (array) config('app.trusted_hosts', []),
                app()->isProduction() ? [] : ['localhost', '127.0.0.1', '::1']
            )
        ));

        if ($requestHost !== '' && in_array($requestHost, $allowedHosts, true)) {
            return rtrim($request->getSchemeAndHttpHost(), '/');
        }

        return $appUrl !== '' ? $appUrl : 'http://localhost';
    }
}
