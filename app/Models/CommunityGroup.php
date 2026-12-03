<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityGroup extends Model
{
    use HasFactory;

    public const TYPES = [
        'global' => 'Lobby Global',
        'batch' => 'Grup Kelas Batch',
        'product' => 'Grup Produk / Short Class',
        'alumni' => 'Forum Alumni',
        'custom' => 'Grup Khusus',
    ];

    protected $fillable = [
        'name',
        'slug',
        'type',
        'product_id',
        'batch_id',
        'description',
        'is_active',
        'is_locked',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CommunityGroupMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_group_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommunityMessage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check whether the given user has moderation privileges in this group.
     */
    public function canUserModerate(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin_internal', 'ketua_protokoler', 'protokoler', 'mentor'])) {
            return true;
        }

        return $this->members()
            ->where('user_id', $user->id)
            ->whereIn('role', ['admin', 'moderator'])
            ->exists();
    }

    /**
     * Check whether the given user is allowed to post messages in this group.
     */
    public function canUserPost(?User $user): bool
    {
        if (! $user || ! $this->is_active) {
            return false;
        }

        if ($this->canUserModerate($user)) {
            return true;
        }

        if ($this->is_locked) {
            return false;
        }

        return $this->members()->where('user_id', $user->id)->exists();
    }
}
