<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminPageActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'page_key',
        'user_id',
        'action',
        'description',
        'meta',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'view_detail' => 'Lihat Detail',
            'view_preview' => 'Lihat Preview',
            'create' => 'Tambah Konten',
            'update' => 'Ubah Data',
            'delete' => 'Hapus Konten',
            'status_change' => 'Pindah Status',
            'export' => 'Export Data',
            'import' => 'Import Data',
            'filter' => 'Filter',
            default => ucfirst(str_replace('_', ' ', (string) $this->action)),
        };
    }
}
