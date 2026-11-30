<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AutorizacionRolPrivilegio;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(fn ($user, string $token): string => URL::to(
            '/restablecer-contrasena?'.http_build_query([
                'email' => $user->getEmailForPasswordReset(),
                'token' => $token,
            ]),
        ));

        Gate::define(
            'privilege',
            fn (User $user, string $functionality, string $action): bool => app(
                AutorizacionRolPrivilegio::class,
            )->permite($user, $functionality, $action),
        );
    }
}
