<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TrackingPixel extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'miqa_active_tracking_pixels_v1';

    protected $fillable = [
        'name',
        'platform',
        'pixel_id',
        'header_script',
        'footer_script',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    /**
     * Clear the active pixels cache.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Retrieve all active tracking pixels ordered by sort_order safely with caching.
     *
     * @return Collection<int, static>
     */
    public static function activePixels(): Collection
    {
        try {
            if (! Schema::hasTable('tracking_pixels')) {
                return new Collection;
            }

            return Cache::rememberForever(self::CACHE_KEY, function (): Collection {
                return static::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            });
        } catch (Throwable) {
            return new Collection;
        }
    }
}
