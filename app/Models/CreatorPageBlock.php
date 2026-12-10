<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorPageBlock extends Model
{
    use HasFactory;

    public const BLOCK_TYPES = [
        'product' => 'Produk Digital Saya (E-Learning / E-Book)',
        'custom_link' => 'Tombol Link Kustom',
        'portfolio' => 'Portofolio & Karya (Google Drive / PDF / Web)',
        'about_card' => 'Blok Tentang / Highlight Jasa',
        'video_embed' => 'Embed Video YouTube',
        'banner_slide' => 'Banner Slide (Carousel Multi-Gambar)',
    ];

    protected $fillable = [
        'creator_page_id',
        'block_type',
        'title',
        'subtitle',
        'url',
        'product_id',
        'thumbnail_path',
        'badge_text',
        'meta',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CreatorPage::class, 'creator_page_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function thumbnailUrl(): ?string
    {
        if (blank($this->thumbnail_path)) {
            return null;
        }

        if (str_starts_with($this->thumbnail_path, 'http://') || str_starts_with($this->thumbnail_path, 'https://')) {
            return $this->thumbnail_path;
        }

        return asset('storage/' . ltrim($this->thumbnail_path, '/'));
    }

    public function isGoogleDriveUrl(): bool
    {
        return filled($this->url) && str_contains(strtolower((string) $this->url), 'drive.google.com');
    }

    public function youtubeEmbedUrl(): ?string
    {
        if (blank($this->url)) {
            return null;
        }

        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/)([A-Za-z0-9_-]{11})#', (string) $this->url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
    }
}
