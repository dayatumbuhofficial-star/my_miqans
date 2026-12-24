<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotificationCampaign extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'spp_reminder' => 'Pengingat Biaya Pendidikan',
        'promo_marketing' => 'Promo & Marketing',
        'academic_announcement' => 'Pengumuman Akademik',
        'general' => 'Umum',
    ];

    public const AUDIENCE_TYPES = [
        'batch_intensive' => 'Berdasarkan Batch Intensive',
        'all_intensive' => 'Seluruh Peserta Intensive / Full Stack',
        'short_class' => 'Peserta Short Class',
        'digital_buyers' => 'Pembeli E-Learning / E-Book',
        'unpaid_spp' => 'Peserta dengan Tagihan Biaya Pendidikan Belum Lunas',
        'alumni' => 'Alumni MIQANS',
        'creators' => 'Kreator / Tutor',
        'affiliates' => 'Affiliate',
        'leads' => 'Leads Umum',
    ];

    public const CHANNELS = [
        'in_app' => 'In-App My MIQANS',
        'web_push' => 'Web Push HP/Browser',
        'email' => 'Email (Email Builder)',
        'whatsapp' => 'WhatsApp (API Pihak Ketiga)',
    ];

    protected $fillable = [
        'title',
        'category',
        'audience_type',
        'audience_filter',
        'message_title',
        'message_body',
        'cta_label',
        'cta_url',
        'channels',
        'total_recipients',
        'sent_count',
        'read_count',
        'click_count',
        'created_by',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'audience_filter' => 'array',
            'channels' => 'array',
            'total_recipients' => 'integer',
            'sent_count' => 'integer',
            'read_count' => 'integer',
            'click_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(NotificationCampaignRecipient::class, 'campaign_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function audienceLabel(): string
    {
        $base = self::AUDIENCE_TYPES[$this->audience_type] ?? (string) $this->audience_type;
        $batchName = $this->audience_filter['batch_name'] ?? null;

        return filled($batchName) ? "{$base} ({$batchName})" : $base;
    }

    public function readRate(): float
    {
        if ($this->sent_count <= 0) {
            return 0.0;
        }

        return round(($this->read_count / $this->sent_count) * 100, 1);
    }

    public function clickRate(): float
    {
        if ($this->sent_count <= 0) {
            return 0.0;
        }

        return round(($this->click_count / $this->sent_count) * 100, 1);
    }

    public function refreshAnalyticsCounts(): void
    {
        $this->update([
            'sent_count' => $this->recipients()->whereNotNull('delivered_at')->count(),
            'read_count' => $this->recipients()->whereNotNull('read_at')->count(),
            'click_count' => $this->recipients()->whereNotNull('clicked_at')->count(),
        ]);
    }
}
