<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityMessage extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'community_group_id',
        'user_id',
        'body',
        'attachment_path',
        'shared_product_id',
        'card_payload',
        'is_pinned',
    ];

    protected function casts(): array
    {
        return [
            'card_payload' => 'array',
            'is_pinned' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CommunityGroup::class, 'community_group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sharedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'shared_product_id');
    }

    /**
     * Resolve display badge label and color classes for the message sender.
     *
     * @return array{label: string, classes: string}
     */
    public function senderBadge(): array
    {
        $user = $this->user;

        if (! $user) {
            return ['label' => 'MIQANS', 'classes' => 'bg-slate-200 text-slate-700'];
        }

        if ($user->hasAnyRole(['super_admin', 'admin_internal'])) {
            return ['label' => 'Admin MIQA', 'classes' => 'bg-rose-100 text-rose-800 border border-rose-200'];
        }

        if ($user->hasRole('finance')) {
            return ['label' => 'Finance MIQA', 'classes' => 'bg-emerald-100 text-emerald-800 border border-emerald-200'];
        }

        if ($user->hasRole('mentor')) {
            return ['label' => 'Mentor', 'classes' => 'bg-indigo-100 text-indigo-800 border border-indigo-200'];
        }

        if ($user->hasAnyRole(['ketua_protokoler', 'protokoler'])) {
            return ['label' => 'Protokoler', 'classes' => 'bg-amber-100 text-amber-900 border border-amber-300'];
        }

        if ($user->isAlumni()) {
            return ['label' => 'Alumni', 'classes' => 'bg-emerald-100 text-emerald-800 border border-emerald-200'];
        }

        return ['label' => 'MIQANS', 'classes' => 'bg-sky-100 text-sky-800 border border-sky-200'];
    }

    public function isImageAttachment(): bool
    {
        if (blank($this->attachment_path)) {
            return false;
        }

        $ext = strtolower(pathinfo((string) $this->attachment_path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }
}
