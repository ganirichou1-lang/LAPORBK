<?php

namespace Tests\Feature;

use App\Models\GuruBk;
use App\Models\LaporanBk;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test agenda tindak lanjut lintas kasus milik Guru BK. */
class FollowUpAgendaTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    private LaporanBk $report;

    /** Menyiapkan akun dan laporan contoh sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();

        $this->report = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now()->subWeek(),
            'isi_laporan' => 'Laporan untuk agenda tindak lanjut.', 'status_kasus' => 'diproses',
        ]);
    }

    /** Membuat tindak lanjut contoh pada laporan. */
    private function followUp(string $action, string $date, ?string $result = null, ?LaporanBk $report = null): TindakLanjut
    {
        return ($report ?? $this->report)->tindakLanjut()->create([
            'tanggal_tindak_lanjut' => $date,
            'bentuk_tindakan' => $action,
            'hasil_tindak_lanjut' => $result,
        ]);
    }

    /**
     * Menjalankan proses test agenda groups follow ups into late scheduled and done.
     */
    public function test_agenda_groups_follow_ups_into_late_scheduled_and_done(): void
    {
        $this->followUp('Panggil orang tua', now()->subDays(3)->toDateTimeString());
        $this->followUp('Konseling lanjutan', now()->addDays(2)->toDateTimeString());
        $this->followUp('Konseling awal', now()->subDays(10)->toDateTimeString(), 'Siswa mulai terbuka.');

        $this->actingAs($this->teacherUser)->get(route('followups.agenda'))
            ->assertOk()->assertSee('Panggil orang tua')->assertDontSee('Konseling lanjutan')->assertDontSee('Konseling awal');

        $this->actingAs($this->teacherUser)->get(route('followups.agenda', ['tab' => 'terjadwal']))
            ->assertOk()->assertSee('Konseling lanjutan')->assertDontSee('Panggil orang tua');

        $this->actingAs($this->teacherUser)->get(route('followups.agenda', ['tab' => 'terlaksana']))
            ->assertOk()->assertSee('Konseling awal')->assertSee('Siswa mulai terbuka.');

        $this->actingAs($this->teacherUser)->get(route('followups.agenda', ['tab' => 'semua', 'q' => 'orang tua']))
            ->assertOk()->assertSee('Panggil orang tua')->assertDontSee('Konseling lanjutan');

        $this->actingAs($this->teacherUser)->get(route('dashboard'))
            ->assertOk()->assertSee('1 tindak lanjut terlambat');
    }

    /**
     * Menjalankan proses test teacher records result from agenda.
     */
    public function test_teacher_records_result_from_agenda(): void
    {
        $late = $this->followUp('Panggil orang tua', now()->subDays(3)->toDateTimeString());

        $this->actingAs($this->teacherUser)
            ->from(route('followups.agenda'))
            ->patch(route('followups.agenda.update', $late), ['hasil_tindak_lanjut' => 'Orang tua hadir dan sepakat memantau.'])
            ->assertRedirect(route('followups.agenda'))
            ->assertSessionHas('status');

        $this->assertSame('Orang tua hadir dan sepakat memantau.', $late->fresh()->hasil_tindak_lanjut);

        $this->actingAs($this->teacherUser)
            ->patch(route('followups.agenda.update', $late), ['hasil_tindak_lanjut' => ''])
            ->assertSessionHasErrors('hasil_tindak_lanjut');
    }

    /**
     * Menjalankan proses test teacher cannot see or update another teachers follow ups.
     */
    public function test_teacher_cannot_see_or_update_another_teachers_follow_ups(): void
    {
        $otherTeacher = GuruBk::create([
            'user_id' => User::create(['name' => 'Guru Lain', 'email' => 'gurulain@example.test', 'password' => 'password-rahasia', 'role' => 'guru_bk'])->id,
            'nama_guru' => 'Guru Lain',
        ]);
        $otherReport = LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $otherTeacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Laporan guru lain.', 'status_kasus' => 'diproses',
        ]);
        $foreign = $this->followUp('Tindakan guru lain', now()->subDay()->toDateTimeString(), null, $otherReport);

        $this->actingAs($this->teacherUser)->get(route('followups.agenda', ['tab' => 'semua']))
            ->assertOk()->assertDontSee('Tindakan guru lain');

        $this->actingAs($this->teacherUser)
            ->patch(route('followups.agenda.update', $foreign), ['hasil_tindak_lanjut' => 'Mencoba mengubah.'])
            ->assertForbidden();

        $this->assertNull($foreign->fresh()->hasil_tindak_lanjut);
    }

    /**
     * Menjalankan proses test students cannot open agenda.
     */
    public function test_students_cannot_open_agenda(): void
    {
        $this->actingAs($this->studentUser)->get(route('followups.agenda'))->assertForbidden();
        $this->actingAs($this->studentUser)->get(route('followups.agenda.export'))->assertForbidden();
    }

    /**
     * Menjalankan proses test agenda exports to excel.
     */
    public function test_agenda_exports_to_excel(): void
    {
        $this->followUp('Panggil orang tua', now()->subDays(3)->toDateTimeString());

        $response = $this->actingAs($this->teacherUser)->get(route('followups.agenda.export', ['tab' => 'terlambat']));

        $response->assertOk();
        $this->assertStringContainsString('agenda-tindak-lanjut-terlambat.xlsx', (string) $response->headers->get('content-disposition'));
    }
}
