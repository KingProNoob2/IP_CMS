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
        return [
            'uid' => $this->uid,
            'source_url' => $this->source_url,
            'title' => $this->title,
            'content' => $this->content,
            'capture_date' => $this->capture_date?->format('Y-m-d'),
            'images' => $this->images ?? [],
            'source_images' => $this->source_images ?? [],
            'scraped_at' => $this->scraped_at?->format('Y-m-d H:i:s'),
        ];
    }
}
