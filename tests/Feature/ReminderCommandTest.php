<?php

namespace Tests\Feature;

use App\Models\HasilKonsultasi;
use App\Models\LaporanBk;
use App\Notifications\PengingatNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test perintah pengingat harian (bk:kirim-pengingat). */
class ReminderCommandTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Menjalankan proses test daily reminders are sent once to the right people.
     */
    public function test_daily_reminders_are_sent_once_to_the_right_people(): void
    {
        $tomorrow = now()->addDay()->startOfDay();

        $this->makeConsultation(['status_konsultasi' => 'berlangsung', 'topik_konsultasi' => 'Cemas ujian', 'jadwal_konsultasi' => $tomorrow->copy()->setTime(9, 0)]);
        $this->makeConsultation(['status_konsultasi' => 'menunggu', 'topik_konsultasi' => 'Belum diterima', 'jadwal_konsultasi' => $tomorrow->copy()->setTime(13, 0)]);

        $report = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now()->subWeek(),
            'isi_laporan' => 'Laporan untuk pengingat.', 'status_kasus' => 'diproses', 'sumber_laporan' => 'siswa',
        ]);
        $report->tindakLanjut()->create(['tanggal_tindak_lanjut' => $tomorrow->copy()->setTime(10, 0), 'bentuk_tindakan' => 'Kunjungan kelas']);
        $report->tindakLanjut()->create(['tanggal_tindak_lanjut' => now()->subDays(3), 'bentuk_tindakan' => 'Panggil orang tua']);

        $done = $this->makeConsultation(['status_konsultasi' => 'selesai', 'topik_konsultasi' => 'Mengatur waktu', 'jadwal_konsultasi' => now()->subWeek()]);
        HasilKonsultasi::create([
            'id_konsultasi' => $done->id_konsultasi, 'rangkuman_masalah' => 'Rangkuman.', 'saran_solusi' => 'Saran.',
            'tanggal_selesai' => now()->subWeek(), 'tanggal_evaluasi' => $tomorrow->toDateString(),
        ]);

        $this->artisan('bk:kirim-pengingat')
            ->expectsOutputToContain('Total 5 pengingat terkirim.')
            ->assertSuccessful();

        $studentTitles = $this->studentUser->notifications()->where('type', PengingatNotification::class)->get()->pluck('data.judul')->all();
        $teacherTitles = $this->teacherUser->notifications()->where('type', PengingatNotification::class)->get()->pluck('data.judul')->all();

        $this->assertSame(['Besok kamu ada sesi konsultasi'], $studentTitles);
        $this->assertEqualsCanonicalizing([
            'Sesi konsultasi besok',
            'Tindak lanjut besok',
            '1 tindak lanjut terlambat',
            'Evaluasi konsultasi besok',
        ], $teacherTitles);

        // Menjalankan ulang pada hari yang sama tidak menggandakan pengingat.
        $this->artisan('bk:kirim-pengingat')->expectsOutputToContain('Total 0 pengingat terkirim.')->assertSuccessful();
        $this->assertSame(5, $this->studentUser->notifications()->count() + $this->teacherUser->notifications()->where('type', PengingatNotification::class)->count());
    }

    /**
     * Sesi yang dijadwalkan ulang setelah pengingatnya terkirim tetap diingatkan lagi untuk jadwal barunya.
     */
    public function test_rescheduled_session_is_reminded_again_for_its_new_date(): void
    {
        $consultation = $this->makeConsultation([
            'status_konsultasi' => 'berlangsung',
            'jadwal_konsultasi' => now()->addDay()->startOfDay()->setTime(9, 0),
        ]);

        $this->artisan('bk:kirim-pengingat')->expectsOutputToContain('Total 2 pengingat terkirim.')->assertSuccessful();

        // Guru BK ada acara dadakan: sesi dipindah sehari.
        $consultation->update(['jadwal_konsultasi' => now()->addDays(2)->startOfDay()->setTime(9, 0)]);
        $this->travel(1)->days();

        $this->artisan('bk:kirim-pengingat')->expectsOutputToContain('Total 2 pengingat terkirim.')->assertSuccessful();
        $this->assertSame(2, $this->studentUser->notifications()->where('type', PengingatNotification::class)->count());
    }

    /**
     * Menjalankan proses test command is scheduled daily.
     */
    public function test_command_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('bk:kirim-pengingat')->assertSuccessful();
    }
}
