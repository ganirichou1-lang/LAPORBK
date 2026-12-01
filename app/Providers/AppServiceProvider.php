<?php

namespace App\Providers;

use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Rujukan;
use App\Models\Siswa;
use App\Models\User;
use App\Policies\KonsultasiPolicy;
use App\Policies\LaporanBkPolicy;
use App\Policies\RujukanPolicy;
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
        Gate::policy(Rujukan::class, RujukanPolicy::class);
        Gate::define('manageCategories', function ($user): bool {
            return $user->isGuruBk();
        });
        Gate::define('manageMasterData', fn ($user): bool => $user->isGuruBk() && $user->guruBk !== null);

        // Pembimbing Siswa hanya boleh memantau siswa di rayon bimbingannya sendiri.
        Gate::define('mentorStudent', fn (User $user, Siswa $student): bool => $user->isPembimbing()
            && $user->pembimbing !== null
            && (int) $student->id_pembimbing === (int) $user->pembimbing->id_pembimbing);

        View::composer('components.layouts.app', NavigationComposer::class);

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip()));
        });

        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
