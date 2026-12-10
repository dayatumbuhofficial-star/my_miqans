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

    protected static ?string $navigationLabel = 'Landing Page Saya';

    protected static ?string $title = 'Landing Page Kreator';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.creator.pages.creator-link-bio-page';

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

    public string $banner_mode = 'single'; // 'single' or 'slider'

    /** @var array<int, string> */
    public array $existingBannerSlides = [];

    /** @var mixed */
    public $avatarUpload = null;

    /** @var mixed */
    public $bannerUpload = null;

    /** @var array<int, mixed> */
    public array $bannerSlideUploads = [];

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

        $page = CreatorPage::with('blocks')->firstOrCreate(
            ['user_id' => $user->id],
            [
                'slug' => CreatorPage::generateUniqueSlug($user->name ?: 'kreator-' . $user->id),
                'display_name' => $user->name,
                'tagline' => $user->creator_specialty ?: 'Kreator & Tutor Digital MIQA',
                'about_me' => $user->creator_bio ?: '',
                'avatar_path' => $user->avatar_path,
                'theme' => 'navy_gold',
                'social_links' => [],
                'is_published' => true,
            ]
        );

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
            'is_active' => (bool) $b->is_active,
        ])->values()->all();
    }

    public function addBlock(string $type = 'custom_link'): void
    {
        if (! array_key_exists($type, CreatorPageBlock::BLOCK_TYPES)) {
            $type = 'custom_link';
        }

        $defaults = match ($type) {
            'product' => ['title' => 'Produk Digital Unggulan', 'subtitle' => 'Akses materi selamanya & update berkala', 'badge_text' => 'Best Seller'],
            'portfolio' => ['title' => 'Portofolio Karya Terbaik', 'subtitle' => 'Lihat kumpulan karya & dokumen di Google Drive', 'badge_text' => 'Google Drive'],
            'about_card' => ['title' => 'Tentang & Layanan Saya', 'subtitle' => 'Tersedia untuk mentoring, kolaborasi, dan pelatihan.', 'badge_text' => 'Highlight'],
            'video_embed' => ['title' => 'Video Perkenalan & Trailer Kelas', 'subtitle' => 'Tonton cuplikan singkat materi pembelajaran', 'badge_text' => 'YouTube'],
            default => ['title' => 'Kunjungi Tautan Saya', 'subtitle' => 'Klik untuk informasi selengkapnya', 'badge_text' => ''],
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
            'is_active' => true,
        ];
    }

    public function removeBlock(int $index): void
    {
        unset($this->blocks[$index], $this->blockThumbUploads[$index]);
        $this->blocks = array_values($this->blocks);
        $this->blockThumbUploads = array_values($this->blockThumbUploads);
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

    public function removeBannerSlide(int $index): void
    {
        unset($this->existingBannerSlides[$index]);
        $this->existingBannerSlides = array_values($this->existingBannerSlides);
    }

    public function updatedBannerSlideUploads(): void
    {
        if (! is_array($this->bannerSlideUploads) || $this->bannerSlideUploads === []) {
            return;
        }

        foreach ($this->bannerSlideUploads as $file) {
            if ($file && method_exists($file, 'store')) {
                $this->existingBannerSlides[] = $file->store('creator/banners', 'public');
            }
        }

        $this->bannerSlideUploads = [];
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
            'banner_mode' => ['required', 'string', Rule::in(['single', 'slider'])],
            'avatarUpload' => ['nullable', 'image', 'max:4096'],
            'bannerUpload' => ['nullable', 'image', 'max:6144'],
            'bannerSlideUploads.*' => ['nullable', 'image', 'max:6144'],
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

        if (is_array($this->bannerSlideUploads) && $this->bannerSlideUploads !== []) {
            foreach ($this->bannerSlideUploads as $file) {
                if ($file && method_exists($file, 'store')) {
                    $this->existingBannerSlides[] = $file->store('creator/banners', 'public');
                }
            }
            $this->bannerSlideUploads = [];
        }

        $cleanSlides = array_values(array_filter($this->existingBannerSlides, fn ($p) => is_string($p) && trim($p) !== ''));
        $this->existingBannerSlides = $cleanSlides;

        $cleanSocials = collect($this->socialLinks)
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->all();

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
                'banner_slides' => $cleanSlides,
                'theme' => $this->theme,
                'social_links' => $cleanSocials,
                'is_published' => $this->is_published,
                'show_full_catalog' => $this->show_full_catalog,
            ]
        );

        $this->creatorPageId = $page->id;

        // Sync blocks cleanly
        $page->blocks()->delete();
        foreach ($this->blocks as $idx => $b) {
            $thumbPath = $b['thumbnail_path'] ?? null;
            if (isset($this->blockThumbUploads[$idx]) && $this->blockThumbUploads[$idx]) {
                $thumbPath = $this->blockThumbUploads[$idx]->store('creator/portfolio', 'public');
                $this->blocks[$idx]['thumbnail_path'] = $thumbPath;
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
                'is_active' => (bool) ($b['is_active'] ?? true),
                'sort_order' => $idx + 1,
            ]);
        }

        $this->blockThumbUploads = [];

        Notification::make()
            ->title('Landing Page Kreator Berhasil Disimpan!')
            ->body('Halaman publik Anda siap diakses di ' . $page->publicUrl())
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
                ->with('variants')
                ->orderByDesc('id')
                ->get()
            : collect();

        $productsById = $myProducts->keyBy('id');

        $avatarPreviewUrl = null;
        if (filled($this->existingAvatarPath)) {
            $avatarPreviewUrl = str_starts_with($this->existingAvatarPath, 'http')
                ? $this->existingAvatarPath
                : asset('storage/' . ltrim($this->existingAvatarPath, '/'));
        } elseif ($user?->avatar_url) {
            $avatarPreviewUrl = $user->avatar_url;
        }

        $bannerPreviewUrl = null;
        if (filled($this->existingBannerPath)) {
            $bannerPreviewUrl = str_starts_with($this->existingBannerPath, 'http')
                ? $this->existingBannerPath
                : asset('storage/' . ltrim($this->existingBannerPath, '/'));
        }

        $bannerSlidePreviewUrls = collect($this->existingBannerSlides)
            ->filter(fn ($p) => is_string($p) && trim($p) !== '')
            ->map(fn (string $p): string => (str_starts_with($p, 'http://') || str_starts_with($p, 'https://'))
                ? $p
                : asset('storage/' . ltrim($p, '/')))
            ->values()
            ->all();

        return [
            'publicUrl' => url('/@' . ($this->slugInput ?: 'kreator')),
            'myProducts' => $myProducts,
            'productsById' => $productsById,
            'avatarPreviewUrl' => $avatarPreviewUrl,
            'bannerPreviewUrl' => $bannerPreviewUrl,
            'bannerSlidePreviewUrls' => $bannerSlidePreviewUrls,
        ];
    }
}
