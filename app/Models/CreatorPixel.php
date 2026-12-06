<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CreatorPixel extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'platform',
        'pixel_id',
        'header_script',
        'footer_script',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function platformOptions(): array
    {
        return [
            'meta_pixel' => 'Meta Pixel (Facebook / Instagram)',
            'tiktok_pixel' => 'TikTok Pixel',
            'google_tag_manager' => 'Google Tag Manager (GTM)',
            'snackvideo_pixel' => 'SnackVideo Pixel',
            'custom' => 'Custom Script (Header / Footer)',
        ];
    }

    /**
     * Retrieve active pixels for one or more creator user IDs.
     *
     * @param  array<int, int>  $creatorIds
     * @return Collection<int, CreatorPixel>
     */
    public static function activeForCreatorIds(array $creatorIds): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $creatorIds))));

        if (empty($ids) || ! Schema::hasTable('creator_pixels')) {
            return collect();
        }

        return static::query()
            ->whereIn('user_id', $ids)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
