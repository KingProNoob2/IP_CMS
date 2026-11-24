<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['uid', 'name', 'content', 'price', 'image', 'datum_pridani', 'stav'])]
class Zvire extends Model
{
    use HasUuids;

    public const ALLOWED_STATUSES = ['available', 'reserved', 'sold'];

    public const ALLOWED_SORT_COLUMNS = ['price', 'datum_pridani'];

    public const ALLOWED_DIRECTIONS = ['asc', 'desc'];

    protected $table = 'zvirata';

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
     * Filter animals by a whitelisted status value.
     *
     * @param  Builder<Zvire>  $query
     * @return Builder<Zvire>
     */
    public function scopeFilterByStav(Builder $query, ?string $stav): Builder
    {
        if ($stav !== null && in_array(strtolower($stav), self::ALLOWED_STATUSES, true)) {
            $query->where('stav', strtolower($stav));
        }

        return $query;
    }

    /**
     * Sort animals by a strictly whitelisted column and direction.
     *
     * @param  Builder<Zvire>  $query
     * @return Builder<Zvire>
     */
    public function scopeSorted(Builder $query, ?string $sort, ?string $order): Builder
    {
        $column = ($sort !== null && in_array(strtolower($sort), self::ALLOWED_SORT_COLUMNS, true))
            ? strtolower($sort)
            : 'datum_pridani';

        $direction = ($order !== null && in_array(strtolower($order), self::ALLOWED_DIRECTIONS, true))
            ? strtolower($order)
            : 'desc';

        return $query->orderBy($column, $direction);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'float',
            'datum_pridani' => 'datetime',
        ];
    }
}
