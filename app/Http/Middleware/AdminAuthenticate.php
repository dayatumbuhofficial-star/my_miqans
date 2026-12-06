<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate as BaseAuthenticate;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Database\Eloquent\Model;

class AdminAuthenticate extends BaseAuthenticate
{
    /**
     * Abort with 404 Not Found instead of 403 Forbidden when a non-staff user
     * attempts to access the internal admin panel, so its existence is not leaked.
     *
     * @param  array<string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $guard = Filament::auth();

        if (! $guard->check()) {
            $this->unauthenticated($request, $guards);

            return;
        }

        $this->auth->shouldUse(Filament::getAuthGuard());

        /** @var Model $user */
        $user = $guard->user();

        $panel = Filament::getCurrentOrDefaultPanel();

        abort_if(
            $user instanceof FilamentUser
                ? (! $user->canAccessPanel($panel))
                : (config('app.env') !== 'local'),
            404,
        );
    }
}
