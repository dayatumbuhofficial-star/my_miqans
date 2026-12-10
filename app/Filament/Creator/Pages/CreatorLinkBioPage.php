<?php

namespace App\Filament\Creator\Pages;

use App\Models\CreatorPage;
use App\Models\CreatorPageBlock;
use App\Models\Product;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;

class CreatorLinkBioPage extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'link-bio';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Landing Page & Toko';

    protected static ?string $title = 'Landing Page Kreator & Desain Toko';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.creator.pages.creator-link-bio-page';

    public string $activeTab = 'landing'; // 'landing' or 'shop'

    public ?int $creatorPageId = null;

    public string $slugInput = '';

    public string $display_name = '';

    public string $tagline = '';

    public string $about_me = '';

    public string $theme = 'navy_gold';

    public bool $is_published = true;

    public bool $show_full_catalog = true;

    public int $views_count = 0;

    public ?string $existingAvatarPath = null;

    public ?string $existingBannerPath = null;

    // Legacy banner_mode & slides kept for backward compatibility with existing records/tests
    public string $banner_mode = 'single';

    /** @var array<int, string> */
    public array $existingBannerSlides = [];

    // Full Visual Customization (Background, Card, Text, Button Colors & Shapes)
    /** @var array<string, mixed> */
    public array $customStyles = [
        'use_custom' => false,
        'bg_type' => 'solid',
        'bg_color' => '#041428',
        'bg_gradient_from' => '#041428',
        'bg_gradient_to' => '#0a2f5c',
        'bg_image_path' => null,
        'card_bg_color' => '#08264A',
        'text_color' => '#FFFFFF',
        'button_bg_color' => '#D4AF37',
        'button_text_color' => '#041428',
        'button_radius' => 'rounded-xl',
        'button_style' => 'solid',
    ];

    /** @var mixed */
    public $bgImageUpload = null;

    // Tab 2: Desain Toko Kreator (/toko/{slug})
    public string $shop_name = '';

    public ?string $existingShopBannerPath = null;

    /** @var mixed */
    public $shopBannerUpload = null;

    public string $shop_description = '';

    public string $shop_accent_color = '#D4AF37';

    /** @var array<int, int|string> */
    public array $shop_featured_product_ids = [];

    /** @var mixed */
    public $avatarUpload = null;

    /** @var mixed */
    public $bannerUpload = null;

    /** @var array<string, string> */
    public array $socialLinks = [
        'instagram' => '',
        'tiktok' => '',
        'youtube' => '',
        'whatsapp' => '',
        'linkedin' => '',
        'website' => '',
    ];

    /** @var array<int, array<string, mixed>> */
    public array $blocks = [];

    /** @var array<int, mixed> */
    public array $blockThumbUploads = [];

    /** @var array<int, array<int, mixed>> */
    public array $blockSlideUploads = [];

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $page = CreatorPage::ensureForUser($user);
        $page->load('blocks');

        $this->creatorPageId = $page->id;
        $this->slugInput = $page->slug;
        $this->display_name = $page->display_name;
        $this->tagline = (string) ($page->tagline ?? '');
        $this->about_me = (string) ($page->about_me ?? '');
        $this->theme = (string) ($page->theme ?: 'navy_gold');
        $this->is_published = (bool) $page->is_published;
        $this->show_full_catalog = (bool) ($page->show_full_catalog ?? true);
        $this->views_count = (int) $page->views_count;
        $this->existingAvatarPath = $page->avatar_path;
        $this->existingBannerPath = $page->banner_path;
        $this->banner_mode = (string) ($page->banner_mode ?: 'single');
        $this->existingBannerSlides = is_array($page->banner_slides) ? array_values($page->banner_slides) : [];
        $this->customStyles = $page->resolvedCustomStyles();

        $this->shop_name = (string) ($page->shop_name ?: ('Toko ' . $page->display_name));
        $this->existingShopBannerPath = $page->shop_banner_path;
        $this->shop_description = (string) ($page->shop_description ?: $page->about_me);
        $this->shop_accent_color = (string) ($page->shop_accent_color ?: '#D4AF37');
        $this->shop_featured_product_ids = is_array($page->shop_featured_product_ids)
            ? array_values(array_map('strval', $page->shop_featured_product_ids))
            : [];

        $savedSocial = is_array($page->social_links) ? $page->social_links : [];
        foreach (array_keys($this->socialLinks) as $k) {
            $this->socialLinks[$k] = (string) ($savedSocial[$k] ?? '');
        }

        $this->blocks = $page->blocks->map(fn (CreatorPageBlock $b): array => [
            'id' => $b->id,
            'block_type' => $b->block_type,
            'title' => $b->title,
            'subtitle' => (string) ($b->subtitle ?? ''),
            'url' => (string) ($b->url ?? ''),
            'product_id' => $b->product_id ? (string) $b->product_id : '',
            'thumbnail_path' => $b->thumbnail_path,
            'badge_text' => (string) ($b->badge_text ?? ''),
            'meta' => is_array($b->meta) ? $b->meta : [],
            'is_active' => (bool) $b->is_active,
        ])->values()->all();
    }

    public function addBlock(string $type = 'custom_link'): void
    {
        if (! array_key_exists($type, CreatorPageBlock::BLOCK_TYPES)) {
            $type = 'custom_link';
        }

        $defaults = match ($type) {
            'product' => ['title' => 'Produk Digital Unggulan', 'subtitle' => 'Akses materi selamanya & update berkala', 'badge_text' => 'Best Seller', 'meta' => ['layout' => 'large_card']],
            'portfolio' => ['title' => 'Portofolio Karya Terbaik', 'subtitle' => 'Lihat kumpulan karya & dokumen di Google Drive', 'badge_text' => 'Google Drive', 'meta' => []],
            'about_card' => ['title' => 'Tentang & Layanan Saya', 'subtitle' => 'Tersedia untuk mentoring, kolaborasi, dan pelatihan.', 'badge_text' => 'Highlight', 'meta' => []],
            'video_embed' => ['title' => 'Video Perkenalan & Trailer Kelas', 'subtitle' => 'Tonton cuplikan singkat materi pembelajaran', 'badge_text' => 'YouTube', 'meta' => []],
            'banner_slide' => ['title' => 'Promo & Highlight Banner Slide', 'subtitle' => '', 'badge_text' => 'Slide', 'meta' => ['slides' => []]],
            default => ['title' => 'Kunjungi Tautan Saya', 'subtitle' => 'Klik untuk informasi selengkapnya', 'badge_text' => '', 'meta' => []],
        };

        $this->blocks[] = [
            'id' => null,
            'block_type' => $type,
            'title' => $defaults['title'],
            'subtitle' => $defaults['subtitle'],
            'url' => '',
            'product_id' => '',
            'thumbnail_path' => null,
            'badge_text' => $defaults['badge_text'],
            'meta' => $defaults['meta'],
            'is_active' => true,
        ];
    }

    public function removeBlock(int $index): void
    {
        unset($this->blocks[$index], $this->blockThumbUploads[$index], $this->blockSlideUploads[$index]);
        $this->blocks = array_values($this->blocks);
        $this->blockThumbUploads = array_values($this->blockThumbUploads);
        $this->blockSlideUploads = array_values($this->blockSlideUploads);
    }

    public function moveBlock(int $index, string $direction): void
    {
        $target = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($this->blocks[$index]) || ! isset($this->blocks[$target])) {
            return;
        }

        $tmp = $this->blocks[$index];
        $this->blocks[$index] = $this->blocks[$target];
        $this->blocks[$target] = $tmp;
        $this->blocks = array_values($this->blocks);
    }

    public function addSlideToBlock(int $blockIndex): void
    {
        if (! isset($this->blocks[$blockIndex])) {
            return;
        }
        $slides = is_array($this->blocks[$blockIndex]['meta']['slides'] ?? null)
            ? $this->blocks[$blockIndex]['meta']['slides']
            : [];

        if (count($slides) >= 5) {
            return;
        }

        $slides[] = ['image' => '', 'caption' => '', 'url' => ''];
        $this->blocks[$blockIndex]['meta']['slides'] = array_values($slides);
    }

    public function removeSlideFromBlock(int $blockIndex, int $slideIndex): void
    {
        if (! isset($this->blocks[$blockIndex]['meta']['slides'][$slideIndex])) {
            return;
        }
        unset($this->blocks[$blockIndex]['meta']['slides'][$slideIndex]);
        $this->blocks[$blockIndex]['meta']['slides'] = array_values($this->blocks[$blockIndex]['meta']['slides']);
    }

    public function saveLinkBio(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $cleanedSlug = Str::slug($this->slugInput);
        $this->slugInput = $cleanedSlug;

        $this->validate([
            'slugInput' => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::notIn(CreatorPage::RESERVED_SLUGS),
                Rule::unique('creator_pages', 'slug')->ignore($this->creatorPageId),
            ],
            'display_name' => ['required', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'about_me' => ['nullable', 'string', 'max:3000'],
            'theme' => ['required', 'string', Rule::in(array_keys(CreatorPage::THEMES))],
            'avatarUpload' => ['nullable', 'image', 'max:4096'],
            'bannerUpload' => ['nullable', 'image', 'max:6144'],
            'bgImageUpload' => ['nullable', 'image', 'max:6144'],
            'shopBannerUpload' => ['nullable', 'image', 'max:6144'],
            'blocks.*.title' => ['required', 'string', 'max:200'],
        ], [
            'slugInput.required' => 'Slug URL wajib diisi.',
            'slugInput.not_in' => 'Slug URL tersebut dipesan oleh sistem. Gunakan nama lain.',
            'slugInput.unique' => 'Slug URL sudah digunakan kreator lain.',
        ]);

        $avatarPath = $this->existingAvatarPath;
        if ($this->avatarUpload) {
            $avatarPath = $this->avatarUpload->store('creator/avatars', 'public');
            $this->existingAvatarPath = $avatarPath;
            $this->avatarUpload = null;
        }

        $bannerPath = $this->existingBannerPath;
        if ($this->bannerUpload) {
            $bannerPath = $this->bannerUpload->store('creator/banners', 'public');
            $this->existingBannerPath = $bannerPath;
            $this->bannerUpload = null;
        }

        if ($this->bgImageUpload) {
            $this->customStyles['bg_image_path'] = $this->bgImageUpload->store('creator/backgrounds', 'public');
            $this->bgImageUpload = null;
        }

        $shopBannerPath = $this->existingShopBannerPath;
        if ($this->shopBannerUpload) {
            $shopBannerPath = $this->shopBannerUpload->store('creator/shop-banners', 'public');
            $this->existingShopBannerPath = $shopBannerPath;
            $this->shopBannerUpload = null;
        }

        $cleanSocials = collect($this->socialLinks)
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->all();

        $featuredIds = array_values(array_unique(array_filter(array_map('intval', $this->shop_featured_product_ids))));

        $page = CreatorPage::updateOrCreate(
            ['user_id' => $user->id],
            [
                'slug' => $cleanedSlug,
                'display_name' => trim($this->display_name),
                'tagline' => filled($this->tagline) ? trim($this->tagline) : null,
                'about_me' => filled($this->about_me) ? trim($this->about_me) : null,
                'avatar_path' => $avatarPath,
                'banner_path' => $bannerPath,
                'banner_mode' => $this->banner_mode,
                'banner_slides' => array_values(array_filter($this->existingBannerSlides, fn ($p) => is_string($p) && trim($p) !== '')),
                'theme' => $this->theme,
                'custom_styles' => $this->customStyles,
                'social_links' => $cleanSocials,
                'is_published' => $this->is_published,
                'show_full_catalog' => $this->show_full_catalog,
                'shop_name' => filled($this->shop_name) ? trim($this->shop_name) : ('Toko ' . trim($this->display_name)),
                'shop_banner_path' => $shopBannerPath,
                'shop_description' => filled($this->shop_description) ? trim($this->shop_description) : null,
                'shop_accent_color' => filled($this->shop_accent_color) ? trim($this->shop_accent_color) : '#D4AF37',
                'shop_featured_product_ids' => $featuredIds,
            ]
        );

        $this->creatorPageId = $page->id;

        // Sync blocks cleanly (including banner_slide uploads)
        $page->blocks()->delete();
        foreach ($this->blocks as $idx => $b) {
            $thumbPath = $b['thumbnail_path'] ?? null;
            if (isset($this->blockThumbUploads[$idx]) && $this->blockThumbUploads[$idx]) {
                $thumbPath = $this->blockThumbUploads[$idx]->store('creator/portfolio', 'public');
                $this->blocks[$idx]['thumbnail_path'] = $thumbPath;
            }

            $meta = is_array($b['meta'] ?? null) ? $b['meta'] : [];

            if (($b['block_type'] ?? '') === 'banner_slide') {
                $slides = is_array($meta['slides'] ?? null) ? array_values($meta['slides']) : [];
                if (isset($this->blockSlideUploads[$idx]) && is_array($this->blockSlideUploads[$idx])) {
                    foreach ($this->blockSlideUploads[$idx] as $sIdx => $file) {
                        if ($file && method_exists($file, 'store')) {
                            $stored = $file->store('creator/slides', 'public');
                            if (isset($slides[$sIdx])) {
                                $slides[$sIdx]['image'] = $stored;
                            } else {
                                $slides[] = ['image' => $stored, 'caption' => '', 'url' => ''];
                            }
                        }
                    }
                }
                $meta['slides'] = array_values(array_slice($slides, 0, 5));
                $this->blocks[$idx]['meta'] = $meta;
            }

            $productId = filled($b['product_id'] ?? null) ? (int) $b['product_id'] : null;

            CreatorPageBlock::create([
                'creator_page_id' => $page->id,
                'block_type' => (string) ($b['block_type'] ?? 'custom_link'),
                'title' => trim((string) ($b['title'] ?? 'Blok Konten')),
                'subtitle' => filled($b['subtitle'] ?? null) ? trim((string) $b['subtitle']) : null,
                'url' => filled($b['url'] ?? null) ? trim((string) $b['url']) : null,
                'product_id' => $productId,
                'thumbnail_path' => $thumbPath,
                'badge_text' => filled($b['badge_text'] ?? null) ? trim((string) $b['badge_text']) : null,
                'meta' => $meta !== [] ? $meta : null,
                'is_active' => (bool) ($b['is_active'] ?? true),
                'sort_order' => $idx + 1,
            ]);
        }

        $this->blockThumbUploads = [];
        $this->blockSlideUploads = [];

        Notification::make()
            ->title('Landing Page & Desain Toko Berhasil Disimpan!')
            ->body('Link Bio: ' . $page->publicUrl() . ' • Toko: ' . $page->shopUrl())
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();

        $myProducts = $user
            ? Product::where('creator_id', $user->id)
                ->with(['activeVariants', 'category'])
                ->withCount('learningSessions')
                ->orderByDesc('id')
                ->get()
            : collect();

        $productsById = $myProducts->keyBy('id');

        $resolveImg = static function (?string $path): ?string {
            if (blank($path)) {
                return null;
            }

            return (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
                ? $path
                : asset('storage/' . ltrim($path, '/'));
        };

        return [
            'publicUrl' => url('/@' . ($this->slugInput ?: 'kreator')),
            'shopUrl' => url('/toko/' . ($this->slugInput ?: 'kreator')),
            'myProducts' => $myProducts,
            'productsById' => $productsById,
            'avatarPreviewUrl' => $resolveImg($this->existingAvatarPath) ?? $user?->avatar_url,
            'bannerPreviewUrl' => $resolveImg($this->existingBannerPath),
            'shopBannerPreviewUrl' => $resolveImg($this->existingShopBannerPath) ?? $resolveImg($this->existingBannerPath),
            'bgImagePreviewUrl' => $resolveImg($this->customStyles['bg_image_path'] ?? null),
        ];
    }
}
