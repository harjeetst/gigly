<?php

declare(strict_types=1);

namespace App\Domain\Jobs\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['name', 'slug'];

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::tags(['categories'])->flush();
        static::saved($flush);
        static::deleted($flush);
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        /** @var array<int, string> */
        return Cache::tags(['categories'])->flexible('categories:options', [3600, 7200],
            fn () => static::query()->orderBy('name')->pluck('name', 'id')->all());
    }
}
