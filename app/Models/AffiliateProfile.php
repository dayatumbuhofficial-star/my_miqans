<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AffiliateProfile extends Model
{
    use HasFactory;

    public const CHANNEL_TYPES = [
        'user_affiliate' => 'Affiliate MIQANS',
        'meta_ads' => 'Meta Ads',
        'google_ads' => 'Google Ads',
        'tiktok_ads' => 'TikTok Ads',
        'snackvideo_ads' => 'SnackVideo Ads',
        'seo' => 'SEO',
        'sosmed' => 'Sosmed',
        'crm_blasting' => 'CRM Blasting',
        'email_marketing' => 'Email Marketing',
        'kol_manual' => 'KOL Manual',
    ];

    public const MANUAL_CHANNEL_TYPES = [
        'meta_ads' => 'Meta Ads',
        'google_ads' => 'Google Ads',
        'tiktok_ads' => 'TikTok Ads',
        'snackvideo_ads' => 'SnackVideo Ads',
        'seo' => 'SEO Organik',
        'sosmed' => 'Sosmed Organik',
        'crm_blasting' => 'CRM Blasting',
        'email_marketing' => 'Email Marketing',
        'kol_manual' => 'KOL Manual',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu Persetujuan',
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'rejected' => 'Ditolak',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'channel_type',
        'is_manual',
        'referral_code',
        'status',
        'ktp_path',
        'nik',
        'social_media_accounts',
        'agreed_rules_at',
        'agreed_commission_at',
        'commission_rate',
        'notes',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_manual' => 'boolean',
            'social_media_accounts' => 'array',
            'agreed_rules_at' => 'datetime',
            'agreed_commission_at' => 'datetime',
            'approved_at' => 'datetime',
            'commission_rate' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function affiliateProducts(): HasMany
    {
        return $this->hasMany(AffiliateProduct::class, 'affiliate_profile_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'affiliate_products', 'affiliate_profile_id', 'product_id')
            ->withPivot('custom_commission_rate')
            ->withTimestamps();
    }

    public function visits(): HasMany
    {
        return $this->hasMany(AffiliateVisit::class, 'affiliate_profile_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'affiliate_profile_id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'affiliate_profile_id');
    }

    public function channelLabel(): string
    {
        return self::CHANNEL_TYPES[$this->channel_type] ?? ucfirst(str_replace('_', ' ', (string) $this->channel_type));
    }

    public function channelShortPrefix(): string
    {
        return match ($this->channel_type) {
            'meta_ads' => 'Meta Ads',
            'google_ads' => 'Google Ads',
            'tiktok_ads' => 'TikTok Ads',
            'snackvideo_ads' => 'SnackVideo',
            'seo' => 'SEO',
            'sosmed' => 'Sosmed',
            'crm_blasting' => 'CRM',
            'email_marketing' => 'Email',
            'kol_manual' => 'KOL',
            default => 'Affiliate',
        };
    }

    /**
     * Distinct badge palette per channel type.
     *
     * @return array{bg: string, color: string, border: string}
     */
    public function channelBadgeColors(): array
    {
        return match ($this->channel_type) {
            'meta_ads' => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
            'google_ads' => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'border' => '#fecaca'],
            'tiktok_ads' => ['bg' => '#f8fafc', 'color' => '#0f172a', 'border' => '#cbd5e1'],
            'snackvideo_ads' => ['bg' => '#fff7ed', 'color' => '#c2410c', 'border' => '#fed7aa'],
            'seo' => ['bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
            'sosmed' => ['bg' => '#fdf2f8', 'color' => '#be185d', 'border' => '#fbcfe8'],
            'crm_blasting' => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#bbf7d0'],
            'email_marketing' => ['bg' => '#ecfeff', 'color' => '#0e7490', 'border' => '#a5f3fc'],
            'kol_manual' => ['bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a'],
            default => ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'border' => '#ddd6fe'],
        };
    }

    public function defaultUtmSource(): string
    {
        return match ($this->channel_type) {
            'meta_ads' => 'meta',
            'google_ads' => 'google',
            'tiktok_ads' => 'tiktok',
            'snackvideo_ads' => 'snackvideo',
            'seo' => 'google',
            'sosmed' => 'instagram',
            'crm_blasting' => 'crm_wa',
            'email_marketing' => 'email',
            'kol_manual' => 'kol',
            default => 'affiliate',
        };
    }

    public function defaultUtmMedium(): string
    {
        return match ($this->channel_type) {
            'meta_ads', 'google_ads', 'tiktok_ads', 'snackvideo_ads' => 'cpc',
            'seo' => 'organic',
            'sosmed' => 'social',
            'crm_blasting' => 'broadcast',
            'email_marketing' => 'email',
            'kol_manual' => 'influencer',
            default => 'referral',
        };
    }

    public function ktpUrl(): ?string
    {
        if (blank($this->ktp_path)) {
            return null;
        }

        if (str_starts_with($this->ktp_path, 'http://') || str_starts_with($this->ktp_path, 'https://')) {
            return $this->ktp_path;
        }

        return Storage::disk('public')->url($this->ktp_path);
    }

    public static function generateUniqueCode(?string $seed = null): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) Str::limit((string) $seed, 6, '')) ?: 'MIQA');
        if ($clean === '') {
            $clean = 'MIQA';
        }

        do {
            $code = 'AFF-' . $clean . '-' . strtoupper(Str::random(4));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }
}
