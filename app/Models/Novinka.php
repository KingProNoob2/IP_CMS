<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['uid', 'title', 'subtitle', 'content', 'prilohy', 'timestamp'])]
class Novinka extends Model
{
    use HasUuids;

    protected $table = 'novinky';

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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prilohy' => 'array',
            'timestamp' => 'datetime',
        ];
    }
}
