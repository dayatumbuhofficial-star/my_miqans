<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialPost extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Diskusi' => 'Diskusi',
        'Karya' => 'Karya',
        'Info' => 'Info',
        'Inspirasi' => 'Inspirasi',
    ];

    protected $fillable = [
        'user_id',
        'content',
        'image_path',
        'category',
        'is_pinned',
        'likes_count',
        'comments_count',
        'shares_count',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
            'shares_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(SocialPostLike::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(SocialPostComment::class)->orderBy('created_at');
    }

    public function isLikedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->relationLoaded('likes')) {
            return $this->likes->contains('user_id', $user->id);
        }

        return $this->likes()->where('user_id', $user->id)->exists();
    }

    public function imageUrl(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return asset('storage/' . ltrim($this->image_path, '/'));
    }

    /**
     * Role badge metadata for the post author.
     *
     * @return array{label: string, classes: string}
     */
    public function authorBadge(): array
    {
        $author = $this->user;
        if (! $author) {
            return ['label' => 'MIQANS', 'classes' => 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200'];
        }

        if ($author->hasAnyRole(['super_admin', 'admin_internal'])) {
            return ['label' => 'Admin', 'classes' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-200'];
        }

        if ($author->hasRole('mentor')) {
            return ['label' => 'Mentor', 'classes' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-200'];
        }

        if ($author->hasRole('creator') || $author->creator_status === 'active') {
            return ['label' => 'Kreator', 'classes' => 'bg-purple-100 text-purple-800 dark:bg-purple-500/20 dark:text-purple-200'];
        }

        if ($author->alumniProfile) {
            return ['label' => 'Alumni', 'classes' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/25 dark:text-amber-200'];
        }

        return ['label' => 'MIQANS', 'classes' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200'];
    }
}
