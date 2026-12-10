<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CreatorPage extends Model
{
    use HasFactory;

    public const THEMES = [
        'navy_gold' => 'Executive Navy & Gold',
        'clean_light' => 'Clean Light Minimalist',
        'emerald_islamic' => 'Emerald Islamic Green',
        'dark_minimal' => 'Dark Minimal Pro',
        'warm_sand' => 'Warm Sand & Cream',
    ];

    public const RESERVED_SLUGS = [
        'admin',
        'miqans',
        'creator',
        'login',
        'register',
        'logout',
        'products',
        'cart',
        'checkout',
        'payment',
        'billing',
        'verify',
        'api',
        'p',
        'c',
        'n',
        'auth',
        'leads',
        'cms',
        'webhooks',
    ];

    protected $fillable = [
        'user_id',
        'slug',
        'display_name',
        'tagline',
        'about_me',
        'avatar_path',
        'banner_path',
        'banner_mode',
        'banner_slides',
        'theme',
        'custom_styles',
        'social_links',
        'is_published',
        'show_full_catalog',
        'shop_name',
        'shop_banner_path',
        'shop_description',
        'shop_accent_color',
        'shop_featured_product_ids',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'banner_slides' => 'array',
            'custom_styles' => 'array',
            'social_links' => 'array',
            'shop_featured_product_ids' => 'array',
            'is_published' => 'boolean',
            'show_full_catalog' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(CreatorPageBlock::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeBlocks(): HasMany
    {
        return $this->hasMany(CreatorPageBlock::class)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function publicUrl(): string
    {
        return url('/@' . $this->slug);
    }

    public function shopUrl(): string
    {
        return url('/toko/' . $this->slug);
    }

    public function shopBannerUrl(): ?string
    {
        if (filled($this->shop_banner_path)) {
            if (str_starts_with($this->shop_banner_path, 'http://') || str_starts_with($this->shop_banner_path, 'https://')) {
                return $this->shop_banner_path;
            }

            return asset('storage/' . ltrim($this->shop_banner_path, '/'));
        }

        return $this->bannerUrl();
    }

    /**
     * Resolved custom styles merged with clean defaults.
     *
     * @return array<string, mixed>
     */
    public function resolvedCustomStyles(): array
    {
        $defaults = [
            'use_custom' => false,
            'bg_type' => 'solid', // 'solid', 'gradient', 'image'
            'bg_color' => '#041428',
            'bg_gradient_from' => '#041428',
            'bg_gradient_to' => '#0a2f5c',
            'bg_image_path' => null,
            'card_bg_color' => '#08264A',
            'text_color' => '#FFFFFF',
            'button_bg_color' => '#D4AF37',
            'button_text_color' => '#041428',
            'button_radius' => 'rounded-xl', // 'rounded-none', 'rounded-xl', 'rounded-full'
            'button_style' => 'solid', // 'solid', 'outline'
        ];

        $saved = is_array($this->custom_styles) ? $this->custom_styles : [];

        return array_merge($defaults, $saved);
    }

    public function avatarUrl(): ?string
    {
        if (filled($this->avatar_path)) {
            if (str_starts_with($this->avatar_path, 'http://') || str_starts_with($this->avatar_path, 'https://')) {
                return $this->avatar_path;
            }

            return asset('storage/' . ltrim($this->avatar_path, '/'));
        }

        return $this->user?->avatar_url;
    }

    public function bannerUrl(): ?string
    {
        if (blank($this->banner_path)) {
            return null;
        }

        if (str_starts_with($this->banner_path, 'http://') || str_starts_with($this->banner_path, 'https://')) {
            return $this->banner_path;
        }

        return asset('storage/' . ltrim($this->banner_path, '/'));
    }

    /**
     * Public URLs for all configured banner slides.
     *
     * @return array<int, string>
     */
    public function bannerSlideUrls(): array
    {
        $slides = is_array($this->banner_slides) ? $this->banner_slides : [];

        return collect($slides)
            ->filter(fn ($p) => is_string($p) && trim($p) !== '')
            ->map(fn (string $p): string => (str_starts_with($p, 'http://') || str_starts_with($p, 'https://'))
                ? $p
                : asset('storage/' . ltrim($p, '/')))
            ->values()
            ->all();
    }

    public static function ensureForUser(User $user): self
    {
        return static::firstOrCreate(
            ['user_id' => $user->id],
            [
                'slug' => static::generateUniqueSlug($user->name ?: 'kreator-' . $user->id),
                'display_name' => $user->name,
                'tagline' => $user->creator_specialty ?: 'Kreator & Tutor Digital MIQA',
                'about_me' => $user->creator_bio ?: '',
                'avatar_path' => $user->avatar_path,
                'theme' => 'navy_gold',
                'banner_mode' => 'single',
                'social_links' => [],
                'is_published' => true,
                'show_full_catalog' => true,
            ]
        );
    }

    public static function generateUniqueSlug(string $seed, ?int $ignoreId = null): string
    {
        $base = Str::slug($seed);
        if ($base === '' || in_array($base, self::RESERVED_SLUGS, true)) {
            $base = 'kreator-' . ($base ?: 'miqa');
        }

        $candidate = $base;
        $counter = 2;
        while (
            static::where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }
}
