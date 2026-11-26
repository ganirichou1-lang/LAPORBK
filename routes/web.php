<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ConsultationResultController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('welcome');

/*
|--------------------------------------------------------------------------
| Tamu (belum masuk)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');

    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Sudah masuk
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profil dapat dibuka walau akun belum tertaut ke data siswa / Guru BK.
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::patch('/profil/status-online', [ProfileController::class, 'updatePresence'])
        ->middleware('role:guru_bk')->name('profile.presence');

    Route::middleware('profile')->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/pesan', [MessageController::class, 'index'])->name('messages.index');

        // Jadwal & konsultasi
        Route::get('/jadwal', [ConsultationController::class, 'index'])->name('consultations.index');
        Route::get('/jadwal/slot', [ConsultationController::class, 'slots'])->name('consultations.slots');

        Route::middleware('role:siswa')->group(function (): void {
            Route::get('/jadwal/ajukan', [ConsultationController::class, 'create'])->name('consultations.create');
            Route::post('/jadwal', [ConsultationController::class, 'store'])->name('consultations.store');
            Route::patch('/konsultasi/{consultation}/batal', [ConsultationController::class, 'cancel'])
                ->whereNumber('consultation')->name('consultations.cancel');

        });

        Route::get('/laporan/buat', [ReportController::class, 'create'])->name('reports.create');
        Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');

        Route::prefix('konsultasi/{consultation}')->whereNumber('consultation')->group(function (): void {
            Route::get('/', [ConsultationController::class, 'show'])->name('consultations.show');
            Route::get('/pesan', [MessageController::class, 'poll'])->name('consultations.messages.index');
            Route::post('/pesan', [MessageController::class, 'store'])->middleware('throttle:messages')->name('consultations.messages.store');

            Route::get('/hasil', [ConsultationResultController::class, 'show'])->name('consultations.result');
            Route::get('/hasil/unduh', [ConsultationResultController::class, 'download'])->name('consultations.result.download');

            Route::middleware('role:guru_bk')->group(function (): void {
                Route::patch('/status', [ConsultationController::class, 'update'])->name('consultations.update');
                Route::get('/hasil/tulis', [ConsultationResultController::class, 'create'])->name('consultations.result.create');
                Route::post('/hasil', [ConsultationResultController::class, 'store'])->name('consultations.result.store');
            });
        });

        // Laporan / kasus BK
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');

        Route::prefix('laporan/{report}')->whereNumber('report')->group(function (): void {
            Route::get('/', [ReportController::class, 'show'])->name('reports.show');
            Route::get('/tindak-lanjut', [FollowUpController::class, 'index'])->name('reports.followups.index');

            Route::middleware('role:guru_bk')->group(function (): void {
                Route::patch('/', [ReportController::class, 'update'])->name('reports.update');
                Route::post('/tindak-lanjut', [FollowUpController::class, 'store'])->name('reports.followups.store');
                Route::patch('/tindak-lanjut/{followUp}', [FollowUpController::class, 'update'])
                    ->whereNumber('followUp')->name('reports.followups.update');
            });
        });

        Route::middleware('role:guru_bk')->group(function (): void {
            Route::get('/laporan/ekspor/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
            Route::get('/laporan/ekspor/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
            Route::resource('master/kategori', CategoryController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['kategori' => 'category'])
                ->names([
                    'index' => 'categories.index',
                    'store' => 'categories.store',
                    'update' => 'categories.update',
                    'destroy' => 'categories.destroy',
                ]);
        });
    });
});
