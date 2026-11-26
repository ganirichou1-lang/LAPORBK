<?php

namespace App\Providers;

use App\Models\Konsultasi;
use App\Models\KategoriMasalah;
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

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Konsultasi::class, KonsultasiPolicy::class);
        Gate::policy(LaporanBk::class, LaporanBkPolicy::class);
        Gate::define('manageCategories', function ($user): bool {
            return $user->isGuruBk();
        });

        View::composer('components.layouts.app', NavigationComposer::class);

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip()));
        });

        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
