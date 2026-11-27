<?php

namespace App\Providers;

use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Policies\KonsultasiPolicy;
use App\Policies\LaporanBkPolicy;
use App\View\Composers\NavigationComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Pendaftaran Policy, Gate, view composer, dan pembatas laju (rate limiter).
 */
class AppServiceProvider extends ServiceProvider
{
    /** Pendaftaran layanan ke container (belum ada). */
    public function register(): void
    {
        //
    }

    /** Mendaftarkan Policy, Gate, composer navigasi, dan batas laju login & pesan. */
    public function boot(): void
    {
        Gate::policy(Konsultasi::class, KonsultasiPolicy::class);
        Gate::policy(LaporanBk::class, LaporanBkPolicy::class);
        Gate::define('manageCategories', function ($user): bool {
            return $user->isGuruBk();
        });
        Gate::define('manageMasterData', fn ($user): bool => $user->isGuruBk() && $user->guruBk !== null);

        View::composer('components.layouts.app', NavigationComposer::class);

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip()));
        });

        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
