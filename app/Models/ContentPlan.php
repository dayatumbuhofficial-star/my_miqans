<?php

namespace App\Models;

use App\Services\SiteSettingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPlan extends Model
{
    use HasFactory;

    public const CONTENT_FORMATS = [
        'carousel' => 'Carousel',
        'single_image' => 'Single Image',
        'video_portrait' => 'Video Portrait (9:16)',
        'video_landscape' => 'Video Landscape (16:9)',
    ];

    public const DEFAULT_PLATFORMS = [
        'Instagram',
        'TikTok',
        'YouTube',
        'Facebook',
        'Threads',
        'LinkedIn',
        'X / Twitter',
        'WhatsApp Channel',
    ];

    public const STATUS_OPTIONS = [
        'draft' => 'Draft / Ide',
        'in_production' => 'In Progress',
        'review' => 'Review',
        'approved' => 'Scheduled',
        'published' => 'Published',
    ];

    protected $fillable = [
        'title',
        'platform',
        'platforms',
        'content_format',
        'pic_id',
        'copywriter_id',
        'brief',
        'copywriting_text',
        'asset_url',
        'reference_links',
        'reference_attachments',
        'scheduled_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'platforms' => 'array',
            'reference_attachments' => 'array',
            'scheduled_date' => 'date',
        ];
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function copywriter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'copywriter_id');
    }

    public static function normalizePlatformName(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return 'Instagram';
        }

        return match (strtolower($trimmed)) {
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'threads' => 'Threads',
            'linkedin' => 'LinkedIn',
            'x', 'twitter', 'x / twitter' => 'X / Twitter',
            'whatsapp', 'whatsapp channel' => 'WhatsApp Channel',
            'website', 'website / blog', 'website / artikel miqa' => 'Website / Blog',
            default => $trimmed,
        };
    }

    /**
     * All platform options: built-in defaults + custom social platforms saved in Settings.
     *
     * @return array<string, string>
     */
    public static function allPlatformOptions(): array
    {
        $custom = app(SiteSettingService::class)->array('custom_social_platforms', []);
        $merged = [];

        foreach (array_merge(self::DEFAULT_PLATFORMS, $custom) as $item) {
            if (! is_string($item)) {
                continue;
            }
            $name = self::normalizePlatformName($item);
            if ($name !== '') {
                $merged[$name] = $name;
            }
        }

        return $merged;
    }

    /**
     * Save a new custom social platform permanently in SiteSettingService and return its normalized label.
     */
    public static function addCustomPlatform(string $name): string
    {
        $normalized = self::normalizePlatformName($name);
        $settings = app(SiteSettingService::class);
        $existing = $settings->array('custom_social_platforms', []);

        $list = [];
        foreach ($existing as $item) {
            if (is_string($item) && trim($item) !== '') {
                $list[strtolower(trim($item))] = trim($item);
            }
        }

        if (! in_array($normalized, self::DEFAULT_PLATFORMS, true)) {
            $list[strtolower($normalized)] = $normalized;
            $settings->set('custom_social_platforms', array_values($list), 'marketing');
            $settings->clearCache();
        }

        return $normalized;
    }

    /**
     * Resolved list of platform labels (backward compatible with legacy `platform` column).
     *
     * @return list<string>
     */
    public function resolvedPlatforms(): array
    {
        $items = is_array($this->platforms) ? $this->platforms : [];
        $resolved = [];

        foreach ($items as $p) {
            if (is_string($p) && trim($p) !== '') {
                $norm = self::normalizePlatformName($p);
                $resolved[$norm] = $norm;
            }
        }

        if ($resolved === [] && filled($this->platform)) {
            $norm = self::normalizePlatformName((string) $this->platform);
            $resolved[$norm] = $norm;
        }

        return array_values($resolved);
    }

    public function formatLabel(): ?string
    {
        return filled($this->content_format)
            ? (self::CONTENT_FORMATS[$this->content_format] ?? ucwords(str_replace('_', ' ', (string) $this->content_format)))
            : null;
    }

    /**
     * Compute deadline status badge & card border colors relative to today.
     *
     * @return array{state: string, label: string, color: string, bg: string, border: string, card_border_left: string}
     */
    public function deadlineMeta(): array
    {
        if ($this->status === 'published') {
            return [
                'state' => 'published',
                'label' => '✓ Tayang',
                'color' => '#059669',
                'bg' => '#ecfdf5',
                'border' => '#a7f3d0',
                'card_border_left' => '#10b981',
            ];
        }

        if (! $this->scheduled_date) {
            return [
                'state' => 'no_date',
                'label' => 'Tanpa Jadwal',
                'color' => '#64748b',
                'bg' => '#f1f5f9',
                'border' => '#cbd5e1',
                'card_border_left' => '#cbd5e1',
            ];
        }

        $today = now()->startOfDay();
        $sched = $this->scheduled_date->copy()->startOfDay();
        $diff = (int) $today->diffInDays($sched, false);

        if ($diff < 0) {
            $overdueDays = abs($diff);

            return [
                'state' => 'overdue',
                'label' => "⚠ Lewat Deadline (+{$overdueDays} hr)",
                'color' => '#dc2626',
                'bg' => '#fef2f2',
                'border' => '#fecaca',
                'card_border_left' => '#dc2626',
            ];
        }

        if ($diff === 0) {
            return [
                'state' => 'due_soon',
                'label' => '⏰ Deadline Hari Ini',
                'color' => '#d97706',
                'bg' => '#fffbeb',
                'border' => '#fde68a',
                'card_border_left' => '#f59e0b',
            ];
        }

        if ($diff === 1) {
            return [
                'state' => 'due_soon',
                'label' => '⏰ H-1',
                'color' => '#d97706',
                'bg' => '#fffbeb',
                'border' => '#fde68a',
                'card_border_left' => '#f59e0b',
            ];
        }

        return [
            'state' => 'on_track',
            'label' => "✓ Sesuai Deadline (H-{$diff})",
            'color' => '#059669',
            'bg' => '#ecfdf5',
            'border' => '#a7f3d0',
            'card_border_left' => '#10b981',
        ];
    }
}
