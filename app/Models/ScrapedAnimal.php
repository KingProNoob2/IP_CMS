<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'uid',
    'source_url',
    'title',
    'content',
    'capture_date',
    'images',
    'source_images',
    'scraped_at',
])]
class ScrapedAnimal extends Model
{
    use HasUuids;

    protected $table = 'scraped_animals';

    protected $primaryKey = 'uid';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * Generate a standard RFC 4122 UUID v4 for new records.
     */
    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Filter scraped animals by a keyword in title or content.
     *
     * @param  Builder<ScrapedAnimal>  $query
     * @return Builder<ScrapedAnimal>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = $term !== null ? trim($term) : '';

        if ($clean !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $clean).'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });
        }

        return $query;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capture_date' => 'date',
            'images' => 'array',
            'source_images' => 'array',
            'scraped_at' => 'datetime',
        ];
    }
}
