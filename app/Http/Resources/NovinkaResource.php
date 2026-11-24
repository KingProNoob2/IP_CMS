<?php

namespace App\Http\Resources;

use App\Models\Novinka;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Novinka
 */
class NovinkaResource extends JsonResource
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
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'content' => $this->content,
            'prilohy' => $this->prilohy,
            'timestamp' => $this->timestamp?->format('Y-m-d H:i:s'),
        ];
    }
}
