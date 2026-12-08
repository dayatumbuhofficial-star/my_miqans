<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
        'utm_campaign',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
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
