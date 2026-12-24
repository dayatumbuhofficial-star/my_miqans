<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    use HasFactory;

    public const STATUS_OPTIONS = [
        'new' => 'Baru',
        'contacted' => 'Sudah Dihubungi',
        'qualified' => 'Prospek Potensial',
        'converted' => 'Konversi',
        'archived' => 'Diarsipkan',
    ];

    protected $fillable = [
        'affiliate_profile_id',
        'referral_code',
        'source_page_slug',
        'source_page_title',
        'form_name',
        'name',
        'email',
        'phone',
        'payload',
        'status',
        'notes',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'crm_pic_id',
        'crm_source',
        'crm_quality',
        'crm_assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'crm_assigned_at' => 'datetime',
        ];
    }

    public function crmPic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'crm_pic_id');
    }

    public function affiliateProfile(): BelongsTo
    {
        return $this->belongsTo(AffiliateProfile::class, 'affiliate_profile_id');
    }

    public function whatsappFollowUpUrl(): ?string
    {
        $normalized = PhoneNormalizer::normalize($this->phone);
        if (blank($normalized)) {
            return null;
        }

        $source = $this->source_page_title ?: ($this->source_page_slug ?: 'My MIQANS');
        $text = "Assalamu'alaikum {$this->name}, terima kasih telah mengisi {$this->form_name} di {$source}. Ada yang bisa tim MIQA bantu?";

        return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($text);
    }
}
