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

    public const TYPE_DIRECT_ADMIN = 'direct_admin';

    public const TYPES = [
        'global' => 'Lobby Global',
        'batch' => 'Grup Kelas Batch',
        'product' => 'Grup Produk / Short Class',
        'alumni' => 'Forum Alumni',
        'custom' => 'Grup Khusus',
    ];

    public const ALL_TYPES = [
        'global' => 'Lobby Global',
        'batch' => 'Grup Kelas Batch',
        'product' => 'Grup Produk / Short Class',
        'alumni' => 'Forum Alumni',
        'custom' => 'Grup Khusus',
        'direct_admin' => 'Pesan Pribadi (Admin MIQA)',
    ];

    protected $fillable = [
        'name',
        'slug',
        'type',
        'product_id',
        'batch_id',
        'direct_user_id',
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

    public function directUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direct_user_id');
    }

    public function isDirectAdmin(): bool
    {
        return $this->type === self::TYPE_DIRECT_ADMIN;
    }

    public function scopeRegularGroups($query)
    {
        return $query->where('type', '!=', self::TYPE_DIRECT_ADMIN);
    }

    public function scopeDirectAdmin($query)
    {
        return $query->where('type', self::TYPE_DIRECT_ADMIN);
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

        $roles = $this->isDirectAdmin()
            ? ['super_admin', 'admin_internal', 'finance', 'ketua_protokoler', 'protokoler', 'mentor']
            : ['super_admin', 'admin_internal', 'ketua_protokoler', 'protokoler', 'mentor'];

        if ($user->hasAnyRole($roles)) {
            return true;
        }

        return $this->members()
            ->where('user_id', $user->id)
            ->whereIn('role', ['admin', 'moderator'])
            ->exists();
    }

    /**
     * Check whether the given user is allowed to view/access this group or private DM room.
     */
    public function canUserAccess(?User $user): bool
    {
        if (! $user || ! $this->is_active) {
            return false;
        }

        if ($this->isDirectAdmin()) {
            return (int) $user->id === (int) $this->direct_user_id
                || $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'ketua_protokoler', 'protokoler', 'mentor']);
        }

        return $this->canUserModerate($user)
            || $this->members()->where('user_id', $user->id)->exists();
    }

    /**
     * Check whether the given user is allowed to post messages in this group.
     */
    public function canUserPost(?User $user): bool
    {
        if (! $user || ! $this->is_active) {
            return false;
        }

        if ($this->isDirectAdmin()) {
            return $user->hasAnyRole(['super_admin', 'admin_internal', 'finance', 'ketua_protokoler', 'protokoler', 'mentor']);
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
