<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Skill extends Model
{
    /** @use HasFactory<SkillFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['name', 'slug'];

    protected static function newFactory(): SkillFactory
    {
        return SkillFactory::new();
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::tags(['skills'])->flush();
        static::saved($flush);
        static::deleted($flush);
    }

    /** @return array<int, string> id => name, cached with stampede protection */
    public static function options(): array
    {
        /** @var array<int, string> */
        return Cache::tags(['skills'])->flexible('skills:options', [3600, 7200],
            fn () => static::query()->orderBy('name')->pluck('name', 'id')->all());
    }
}
