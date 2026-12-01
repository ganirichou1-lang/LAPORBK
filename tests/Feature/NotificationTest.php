<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use App\Notifications\LaporanBaruNotification;
use App\Notifications\PengajuanKonsultasiNotification;
use App\Notifications\StatusKonsultasiNotification;
use App\Notifications\StatusLaporanNotification;
use App\Notifications\TindakLanjutBaruNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test notifikasi (lonceng) untuk siswa dan Guru BK. */
class NotificationTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private KategoriMasalah $category;

    /** Menyiapkan akun dan kategori sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
        $this->category = KategoriMasalah::create(['nama_kategori' => 'Perundungan']);
    }

    /** Siswa mengirim laporan lewat formulir, lalu laporannya dikembalikan. */
    private function studentReport(): LaporanBk
    {
        $this->actingAs($this->studentUser)->post(route('reports.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'isi_laporan' => 'Saya melihat teman saya dirundung di kantin setiap hari.',
            'category_ids' => [$this->category->id_kategori],
        ])->assertRedirect();

        return LaporanBk::firstOrFail();
    }

    /**
     * Menjalankan proses test report lifecycle notifies teacher and student.
     */
    public function test_report_lifecycle_notifies_teacher_and_student(): void
    {
        $report = $this->studentReport();

        $this->assertSame(1, $this->teacherUser->notifications()->where('type', LaporanBaruNotification::class)->count());

        $this->actingAs($this->teacherUser)->get(route('reports.show', $report));
        $this->actingAs($this->teacherUser)->patch(route('reports.process', $report));
        $this->actingAs($this->teacherUser)->post(route('reports.followups.store', $report), [
            'tanggal_tindak_lanjut' => now()->addDay()->toDateString(),
            'bentuk_tindakan' => 'Konseling individual',
        ]);
        $this->actingAs($this->teacherUser)->patch(route('reports.complete', $report), [
            'kesimpulan_laporan' => 'Kasus selesai ditangani dengan baik.',
        ]);

        $titles = $this->studentUser->notifications()->where('type', StatusLaporanNotification::class)
            ->get()->pluck('data.judul')->all();

        $this->assertEqualsCanonicalizing([
            'Laporanmu sudah dibaca Guru BK',
            'Laporanmu sedang diproses',
            'Laporanmu selesai ditangani',
        ], $titles);
        $this->assertSame(1, $this->studentUser->notifications()->where('type', TindakLanjutBaruNotification::class)->count());
    }

    /**
     * Menjalankan proses test consultation flow notifies both sides.
     */
    public function test_consultation_flow_notifies_both_sides(): void
    {
        $this->actingAs($this->studentUser)->post(route('consultations.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'topik_konsultasi' => 'Ingin bercerita soal teman',
            'metode' => 'online',
            'tanggal' => $this->nextSchoolDay()->toDateString(),
            'jam' => '10:00',
        ])->assertRedirect();

        $this->assertSame(1, $this->teacherUser->notifications()->where('type', PengajuanKonsultasiNotification::class)->count());

        $consultation = $this->studentUser->siswa->konsultasi()->firstOrFail();
        $this->actingAs($this->teacherUser)->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'berlangsung']);

        $notification = $this->studentUser->notifications()->where('type', StatusKonsultasiNotification::class)->firstOrFail();
        $this->assertSame('Pengajuan konsultasimu diterima', $notification->data['judul']);
    }

    /**
     * Menjalankan proses test bell page lists opens and marks notifications as read.
     */
    public function test_bell_page_lists_opens_and_marks_notifications_as_read(): void
    {
        $report = $this->studentReport();

        $this->actingAs($this->teacherUser)->get(route('dashboard'))
            ->assertOk()->assertSee('Notifikasi (1 belum dibaca)', false);

        $this->actingAs($this->teacherUser)->get(route('notifications.index'))
            ->assertOk()->assertSee('Aduan baru dari Siswa Satu')->assertSee('1 notifikasi belum dibaca');

        $notification = $this->teacherUser->notifications()->firstOrFail();

        $this->actingAs($this->teacherUser)->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('reports.show', $report, absolute: false));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    /**
     * Menjalankan proses test mark all as read and filter unread.
     */
    public function test_mark_all_as_read_and_filter_unread(): void
    {
        $this->studentReport();
        $this->studentReport();

        $this->actingAs($this->teacherUser)->get(route('notifications.index', ['filter' => 'belum-dibaca']))
            ->assertOk()->assertSee('2 notifikasi belum dibaca');

        $this->actingAs($this->teacherUser)->post(route('notifications.read-all'))->assertRedirect();

        $this->assertSame(0, $this->teacherUser->unreadNotifications()->count());
    }

    /**
     * Menjalankan proses test user cannot open someone elses notification.
     */
    public function test_user_cannot_open_someone_elses_notification(): void
    {
        $this->studentReport();
        $notification = $this->teacherUser->notifications()->firstOrFail();

        $this->actingAs($this->studentUser)->post(route('notifications.open', $notification->id))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    /**
     * Menjalankan proses test external urls in notifications are never followed.
     */
    public function test_external_urls_in_notifications_are_never_followed(): void
    {
        $this->teacherUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => LaporanBaruNotification::class,
            'data' => ['judul' => 'x', 'pesan' => 'x', 'url' => 'https://contoh-jahat.test/phishing', 'ikon' => 'bell'],
        ]);
        $notification = $this->teacherUser->notifications()->firstOrFail();

        $this->actingAs($this->teacherUser)->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('notifications.index'));
    }
}
