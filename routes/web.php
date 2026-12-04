<?php

// Berkas web.php mengelola bagian routes.

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ConsultationResultController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\HasilKonsultasiController;
use App\Http\Controllers\JadwalBlokirController;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PembimbingMasterController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RujukanController;
use App\Http\Controllers\SiswaBimbinganController;
use App\Http\Controllers\StudentCaseBookController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentMasterController;
use App\Http\Controllers\SuratPanggilanController;
use App\Http\Controllers\TeacherMasterController;
use App\Http\Controllers\TindakLanjutController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

// Halaman beranda (landing page)
Route::get('/', WelcomeController::class)->name('welcome');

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

    // Profil dapat dibuka walau akun belum tertaut ke data siswa / Guru BK / Pembimbing Siswa.
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');
    // Sinyal kehadiran Guru BK (status online otomatis)
    Route::post('/kehadiran', [ProfileController::class, 'heartbeat'])
        ->middleware(['role:guru_bk', 'throttle:20,1'])->name('presence.heartbeat');

    // Halaman di bawah ini butuh akun yang sudah tertaut ke data profil sesuai perannya.
    Route::middleware('profile')->group(function (): void {
        // Semua peran: dashboard sesuai peran & notifikasi (lonceng)
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifikasi/{notification}', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');

        /*
        |----------------------------------------------------------------------
        | Pembimbing Siswa (pembimbing rayon)
        |----------------------------------------------------------------------
        */
        Route::middleware('role:pembimbing_siswa')->group(function (): void {
            // Surat panggilan orang tua yang dititipkan Guru BK
            Route::get('/rujukan', [RujukanController::class, 'index'])->name('referrals.index');
            Route::prefix('rujukan/{referral}')->whereNumber('referral')->name('referrals.')->group(function (): void {
                Route::get('/surat', [RujukanController::class, 'letter'])->name('letter');
                Route::patch('/terima', [RujukanController::class, 'receive'])->name('receive');
                Route::patch('/serahkan', [RujukanController::class, 'deliver'])->name('deliver');
            });

            // Siswa bimbingan & catatan pendampingan
            Route::get('/siswa-bimbingan', [SiswaBimbinganController::class, 'index'])->name('mentees.index');
            Route::prefix('siswa-bimbingan/{student}')->whereNumber('student')->name('mentees.')->group(function (): void {
                Route::get('/', [SiswaBimbinganController::class, 'show'])->name('show');
                Route::post('/catatan', [SiswaBimbinganController::class, 'storeNote'])->name('notes.store');
                Route::delete('/catatan/{note}', [SiswaBimbinganController::class, 'destroyNote'])
                    ->whereNumber('note')->name('notes.destroy');
            });
        });

        /*
        |----------------------------------------------------------------------
        | Layanan BK untuk siswa & Guru BK
        |----------------------------------------------------------------------
        */
        Route::middleware('role:siswa,guru_bk')->group(function (): void {
            Route::get('/pesan', [MessageController::class, 'index'])->name('messages.index');

            // Jadwal & konsultasi
            Route::get('/jadwal', [ConsultationController::class, 'index'])->name('consultations.index');
            Route::get('/jadwal/slot', [ConsultationController::class, 'slots'])->name('consultations.slots');

            // Guru BK: halaman pengajuan konsultasi (terpisah dari jadwal) & blokir jadwal (rapat, cuti, dll.)
            Route::middleware('role:guru_bk')->group(function (): void {
                Route::get('/pengajuan-konsultasi', [ConsultationController::class, 'requests'])->name('consultations.requests');
                Route::post('/jadwal/blokir', [JadwalBlokirController::class, 'store'])->name('schedule.blocks.store');
                Route::delete('/jadwal/blokir/{block}', [JadwalBlokirController::class, 'destroy'])->whereNumber('block')->name('schedule.blocks.destroy');
            });

            // Siswa: ajukan & batalkan konsultasi
            Route::middleware('role:siswa')->group(function (): void {
                Route::get('/jadwal/ajukan', [ConsultationController::class, 'create'])->name('consultations.create');
                Route::post('/jadwal', [ConsultationController::class, 'store'])->name('consultations.store');
                Route::patch('/konsultasi/{consultation}/batal', [ConsultationController::class, 'cancel'])
                    ->whereNumber('consultation')->name('consultations.cancel');
            });

            // Buat laporan baru (siswa & Guru BK)
            Route::get('/laporan/buat', [ReportController::class, 'create'])->name('reports.create');
            Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');

            // Detail satu konsultasi: chat, hasil, dan pengelolaan status
            Route::prefix('konsultasi/{consultation}')->whereNumber('consultation')->group(function (): void {
                Route::get('/', [ConsultationController::class, 'show'])->name('consultations.show');
                Route::get('/pesan', [MessageController::class, 'poll'])->name('consultations.messages.index');
                Route::post('/pesan', [MessageController::class, 'store'])->middleware('throttle:messages')->name('consultations.messages.store');

                Route::get('/hasil', [ConsultationResultController::class, 'show'])->name('consultations.result');
                Route::get('/hasil/unduh', [ConsultationResultController::class, 'download'])->name('consultations.result.download');

                // Khusus Guru BK: ubah status & tulis hasil konsultasi
                Route::middleware('role:guru_bk')->group(function (): void {
                    Route::patch('/status', [ConsultationController::class, 'update'])->name('consultations.update');
                    Route::get('/hasil/tulis', [ConsultationResultController::class, 'create'])->name('consultations.result.create');
                    Route::post('/hasil', [ConsultationResultController::class, 'store'])->name('consultations.result.store');
                });
            });

            // Rekap hasil konsultasi (siswa: miliknya sendiri, Guru BK: semua sesinya)
            Route::get('/hasil-konsultasi', [HasilKonsultasiController::class, 'index'])->name('results.index');
            Route::get('/hasil-konsultasi/ekspor/pdf', [HasilKonsultasiController::class, 'exportPdf'])
                ->middleware('role:guru_bk')->name('results.export.pdf');

            // Agenda tindak lanjut lintas kasus (Guru BK)
            Route::middleware('role:guru_bk')->prefix('agenda-tindak-lanjut')->name('followups.agenda')->group(function (): void {
                Route::get('/', [TindakLanjutController::class, 'index']);
                Route::get('/ekspor/excel', [TindakLanjutController::class, 'exportExcel'])->name('.export');
                Route::patch('/{followUp}', [TindakLanjutController::class, 'recordResult'])->whereNumber('followUp')->name('.update');
            });

            // Laporan / kasus BK
            Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');

            // Detail satu laporan: tindak lanjut, hasil, lampiran
            Route::prefix('laporan/{report}')->whereNumber('report')->group(function (): void {
                Route::get('/', [ReportController::class, 'show'])->name('reports.show');
                Route::get('/tindak-lanjut', [FollowUpController::class, 'index'])->name('reports.followups.index');
                Route::get('/hasil', [ReportController::class, 'result'])->name('reports.result');

                // Lampiran bukti
                Route::post('/lampiran', [LampiranController::class, 'store'])->name('reports.attachments.store');
                Route::get('/lampiran/{attachment}', [LampiranController::class, 'show'])->whereNumber('attachment')->name('reports.attachments.show');
                Route::delete('/lampiran/{attachment}', [LampiranController::class, 'destroy'])->whereNumber('attachment')->name('reports.attachments.destroy');

                // Khusus Guru BK: kelola kasus, surat panggilan, dan tindak lanjut
                Route::middleware('role:guru_bk')->group(function (): void {
                    Route::patch('/', [ReportController::class, 'update'])->name('reports.update');
                    Route::patch('/proses', [ReportController::class, 'process'])->name('reports.process');
                    Route::post('/surat-panggilan', [SuratPanggilanController::class, 'store'])->name('reports.letters.store');
                    Route::get('/surat-panggilan/{letter}/pdf', [SuratPanggilanController::class, 'pdf'])
                        ->whereNumber('letter')->name('reports.letters.pdf');
                    Route::patch('/selesai', [ReportController::class, 'complete'])->name('reports.complete');
                    Route::post('/tindak-lanjut', [FollowUpController::class, 'store'])->name('reports.followups.store');
                    Route::patch('/tindak-lanjut/{followUp}', [FollowUpController::class, 'update'])
                        ->whereNumber('followUp')->name('reports.followups.update');
                });
            });

            // Khusus Guru BK: ekspor laporan & data master (kategori, siswa, Guru BK, Pembimbing Siswa)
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

                Route::resource('master/siswa', StudentMasterController::class)
                    ->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['siswa' => 'student'])
                    ->names('students');

                // Impor siswa dari Excel
                Route::get('master/siswa/impor/template', [StudentImportController::class, 'template'])->name('students.import.template');
                Route::post('master/siswa/impor', [StudentImportController::class, 'store'])->name('students.import');

                // Buku kasus per siswa
                Route::prefix('master/siswa/{student}')->whereNumber('student')->name('students.casebook')->group(function (): void {
                    Route::get('/buku-kasus', [StudentCaseBookController::class, 'show']);
                    Route::get('/buku-kasus/pdf', [StudentCaseBookController::class, 'pdf'])->name('.pdf');
                    Route::patch('/buku-kasus/catatan', [StudentCaseBookController::class, 'updateNote'])->name('.note');
                });

                Route::resource('master/guru-bk', TeacherMasterController::class)
                    ->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['guru-bk' => 'teacher'])
                    ->names('teachers');

                Route::resource('master/pembimbing-siswa', PembimbingMasterController::class)
                    ->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['pembimbing-siswa' => 'mentor'])
                    ->names('mentors');
            });
        });
    });
});
