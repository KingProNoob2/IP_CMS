<?php

namespace App\Http\Resources;

use App\Models\Zvire;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Zvire
 */
class ZvireResource extends JsonResource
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
            'name' => $this->name,
            'content' => $this->content,
            'price' => (float) $this->price,
            'image' => $this->image,
            'datum_pridani' => $this->datum_pridani?->format('Y-m-d H:i:s'),
            'stav' => $this->stav,
        ];
    }
}
