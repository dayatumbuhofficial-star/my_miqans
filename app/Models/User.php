<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\NimGeneratorService;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'nim', 'member_qr_token', 'affiliate_code', 'affiliate_status', 'bank_name', 'bank_account_number', 'bank_account_name', 'ktp_number', 'ktp_image_path', 'creator_bio', 'creator_specialty', 'creator_status', 'avatar_path', 'social_hub_last_seen_at', 'phone', 'crm_pic_id', 'crm_source', 'crm_quality', 'crm_assigned_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable {
        assignRole as protected spatieAssignRole;
        syncRoles as protected spatieSyncRoles;
    }

    /**
     * Roles allowed to access the Internal ERP Panel (/admin).
     *
     * @var list<string>
     */
    public const INTERNAL_ROLES = [
        'super_admin',
        'admin_internal',
        'finance',
        'hrd',
        'general_affair',
        'mentor',
        'ketua_protokoler',
        'protokoler',
        'marketing',
    ];

    /**
     * Roles allowed to access the MIQANS Member & Alumni Panel (/miqans).
     *
     * @var list<string>
     */
    public const MIQANS_ROLES = [
        'miqans',
        'super_admin',
    ];

    /**
     * Roles allowed to access the Creator / Tutor Seller Center Panel (/creator).
     *
     * @var list<string>
     */
    public const CREATOR_ROLES = [
        'creator',
        'super_admin',
    ];

    public const CRM_SOURCE_OPTIONS = [
        'Meta Ads' => 'Meta Ads',
        'Google Ads' => 'Google Ads',
        'SEO' => 'SEO',
        'Affiliate' => 'Affiliate',
        'Direct Web' => 'Direct Web',
        'Organik' => 'Organik',
        'Manual CS' => 'Manual CS',
    ];

    public const CRM_QUALITY_OPTIONS = [
        'hot' => 'Hot',
        'warm' => 'Warm',
        'cold' => 'Cold',
    ];

    public const CRM_LEADER_ROLES = [
        'super_admin',
        'admin_internal',
        'admin',
        'manager',
        'tim_leader',
        'team_leader',
        'ketua_protokoler',
    ];

    public const CRM_PIC_ROLES = [
        'super_admin',
        'admin_internal',
        'admin',
        'manager',
        'tim_leader',
        'team_leader',
        'ketua_protokoler',
        'marketing',
        'cs',
        'crm',
        'sales',
    ];

    public function isCrmLeader(): bool
    {
        return $this->hasAnyRole(self::CRM_LEADER_ROLES);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'social_hub_last_seen_at' => 'datetime',
            'crm_assigned_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Assign role(s) and automatically generate NIM + member_qr_token when 'miqans' role is assigned.
     *
     * @param  mixed  ...$roles
     * @return $this
     */
    public function assignRole(...$roles)
    {
        $this->spatieAssignRole(...$roles);

        if ($this->hasRole('miqans')) {
            $this->ensureNimAndQrToken();
        }

        return $this;
    }

    /**
     * Sync role(s) and automatically generate NIM + member_qr_token when 'miqans' role is synced.
     *
     * @param  mixed  ...$roles
     * @return $this
     */
    public function syncRoles(...$roles)
    {
        $this->spatieSyncRoles(...$roles);

        if ($this->hasRole('miqans')) {
            $this->ensureNimAndQrToken();
        }

        return $this;
    }

    /**
     * Ensure this user has a NIM and member_qr_token generated.
     */
    public function ensureNimAndQrToken(): self
    {
        if (blank($this->nim) || blank($this->member_qr_token)) {
            app(NimGeneratorService::class)->ensureAssigned($this);
        }

        return $this;
    }

    public function affiliateProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AffiliateProfile::class, 'user_id');
    }

    /**
     * Public URL for the user's profile photo if uploaded or linked from OAuth.
     */
    public function avatarUrl(): ?string
    {
        if (filled($this->avatar_path)) {
            $path = trim((string) $this->avatar_path);
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return asset('storage/' . ltrim($path, '/'));
        }

        return null;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatarUrl();
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->avatarUrl();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatarUrl();
    }

    public function initials(): string
    {
        $initials = collect(explode(' ', trim((string) $this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'M';
    }

    public function socialPosts(): HasMany
    {
        return $this->hasMany(SocialPost::class);
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'following_id', 'follower_id')
            ->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'follower_id', 'following_id')
            ->withTimestamps();
    }

    public function isFollowing(self|int $user): bool
    {
        $targetId = $user instanceof self ? $user->id : $user;

        return $this->following()->where('following_id', $targetId)->exists();
    }

    /**
     * Determine whether the user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(self::INTERNAL_ROLES),
            'miqans' => $this->hasAnyRole(self::MIQANS_ROLES),
            'creator' => $this->hasAnyRole(self::CREATOR_ROLES),
            default => false,
        };
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function billingInvoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class);
    }

    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class);
    }

    /**
     * Determine whether this user holds Alumni MIQANS status
     * (either has an AlumniProfile record or at least one graduated Enrollment).
     */
    public function isAlumni(): bool
    {
        if ($this->relationLoaded('alumniProfile') ? $this->alumniProfile !== null : $this->alumniProfile()->exists()) {
            return true;
        }

        if ($this->relationLoaded('enrollments')) {
            return $this->enrollments->contains(fn (Enrollment $enrollment): bool => $enrollment->status === 'graduated');
        }

        return $this->enrollments()->where('status', 'graduated')->exists();
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function ledBatches(): HasMany
    {
        return $this->hasMany(Batch::class, 'ketua_protokoler_id');
    }

    public function mentoredBatches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_mentors')->withTimestamps();
    }

    public function protokolerBatches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_protokolers')->withTimestamps();
    }

    public function mentoredSessions(): HasMany
    {
        return $this->hasMany(LearningSession::class, 'mentor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function studentGrades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }

    public function examSubmissions(): HasMany
    {
        return $this->hasMany(ExamSubmission::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function contentPlans(): HasMany
    {
        return $this->hasMany(ContentPlan::class, 'pic_id');
    }

    public function communityGroupMemberships(): HasMany
    {
        return $this->hasMany(CommunityGroupMember::class);
    }

    public function communityGroups(): BelongsToMany
    {
        return $this->belongsToMany(CommunityGroup::class, 'community_group_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function communityMessages(): HasMany
    {
        return $this->hasMany(CommunityMessage::class);
    }

    public function affiliateCommissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class, 'affiliate_user_id');
    }

    public function affiliatePayouts(): HasMany
    {
        return $this->hasMany(AffiliatePayout::class);
    }

    public function referredOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'referred_by_user_id');
    }

    public function createdProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'creator_id');
    }

    public function creatorEarnings(): HasMany
    {
        return $this->hasMany(CreatorEarning::class, 'creator_id');
    }

    public function creatorPayouts(): HasMany
    {
        return $this->hasMany(CreatorPayout::class, 'creator_id');
    }

    public function creatorPixels(): HasMany
    {
        return $this->hasMany(CreatorPixel::class);
    }

    public function crmPic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'crm_pic_id');
    }

    public function assignedCustomers(): HasMany
    {
        return $this->hasMany(User::class, 'crm_pic_id');
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'crm_pic_id');
    }
}
