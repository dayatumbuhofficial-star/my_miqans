<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
}
