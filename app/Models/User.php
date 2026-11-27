<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Determine whether the user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(self::INTERNAL_ROLES),
            'miqans' => $this->hasAnyRole(self::MIQANS_ROLES),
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

    public function contentPlans(): HasMany
    {
        return $this->hasMany(ContentPlan::class, 'pic_id');
    }
}
