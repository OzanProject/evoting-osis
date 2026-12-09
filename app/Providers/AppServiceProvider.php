<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::define('admin-only', static fn (User $user): bool => $user->isAdmin());
        Gate::define('staff-access', static fn (User $user): bool => $user->isAdmin() || $user->isPanitia());

        RateLimiter::for('voter-login', static function (Request $request): array {
            $nisn = Str::lower(trim((string) $request->input('nisn', 'unknown')));

            return [
                Limit::perMinute(5)->by($nisn.'|'.$request->ip()),
                Limit::perMinute(120)->by('ip|'.$request->ip()),
            ];
        });
    }
}
