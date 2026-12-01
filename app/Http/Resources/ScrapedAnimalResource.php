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
        $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');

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
}
