<?php

namespace Tests\Feature;

use App\Enums\SumberLaporan;
use App\Models\GuruBk;
use App\Models\KategoriMasalah;
use App\Models\LaporanBk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test laporan yang dibuat oleh Guru BK. */
class TeacherReportTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Menjalankan proses test teacher report is visible to the related student with follow up.
     */
    public function test_teacher_report_is_visible_to_the_related_student_with_follow_up(): void
    {
        $reportedStudent = $this->otherStudent();
        $category = KategoriMasalah::create(['nama_kategori' => 'Perundungan']);

        $this->actingAs($this->teacherUser)
            ->get(route('reports.create'))
            ->assertOk()
            ->assertSee('Buat laporan untuk siswa')
            ->assertSee('Siswa Lain')
            ->assertSee('Catat fakta yang diketahui');

        $response = $this->actingAs($this->teacherUser)
            ->post(route('reports.store'), [
                'nis' => $reportedStudent->siswa->nis,
                'isi_laporan' => 'Guru menyaksikan dugaan perundungan di area sekolah.',
                'category_ids' => [$category->id_kategori],
                'catatan_spesifik' => 'Perlu ditindaklanjuti secara rahasia.',
            ]);

        $report = LaporanBk::query()->where('nis', $reportedStudent->siswa->nis)->firstOrFail();
        $report->tindakLanjut()->create([
            'tanggal_tindak_lanjut' => now()->toDateString(),
            'bentuk_tindakan' => 'Pendampingan siswa',
            'hasil_tindak_lanjut' => 'Guru BK telah mengadakan pendampingan.',
        ]);

        $response->assertRedirect(route('reports.show', $report));
        $this->assertSame(SumberLaporan::GuruBk, $report->sumber_laporan);
        $this->assertSame($this->teacher->id_guru_bk, $report->id_guru_bk);
        $this->assertSame([$category->id_kategori], $report->detail->pluck('id_kategori')->all());

        $this->actingAs($this->teacherUser)
            ->get(route('reports.show', $report))
            ->assertRedirect(route('reports.followups.index', $report));

        $this->actingAs($this->teacherUser)
            ->get(route('reports.show', ['report' => $report, 'detail' => 1]))
            ->assertOk()
            ->assertSee('Laporan Guru BK')
            ->assertSee('Perlu ditindaklanjuti secara rahasia.');

        $this->actingAs($reportedStudent)
            ->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Linimasa tindak lanjut')
            ->assertSee('1 tindakan tercatat');

        $this->actingAs($reportedStudent)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee($report->kode())
            ->assertSee('Laporan Guru BK');

        $this->actingAs($reportedStudent)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Guru menyaksikan dugaan perundungan')
            ->assertSee('Guru BK telah mengadakan pendampingan.');

        $this->actingAs($reportedStudent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Guru menyaksikan dugaan perundungan')
            ->assertSee('Guru BK telah mengadakan pendampingan.')
            ->assertSee('Tindak lanjut Guru BK');

        $this->actingAs($reportedStudent)
            ->get(route('reports.followups.index', $report))
            ->assertOk()
            ->assertSee('Guru BK telah mengadakan pendampingan.');

        $unrelatedStudent = $this->otherStudent(765432, 'siswa-lain@example.test');
        $this->actingAs($unrelatedStudent)
            ->get(route('reports.show', $report))
            ->assertForbidden();

        $this->actingAs($unrelatedStudent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Guru menyaksikan dugaan perundungan');
    }

    /**
     * Menjalankan proses test only the assigned teacher can view a teacher created report.
     */
    public function test_only_the_assigned_teacher_can_view_a_teacher_created_report(): void
    {
        $reportedStudent = $this->otherStudent();
        $report = LaporanBk::create([
            'nis' => $reportedStudent->siswa->nis,
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'tanggal_laporan' => now(),
            'isi_laporan' => 'Catatan rahasia dari Guru BK.',
            'sumber_laporan' => SumberLaporan::GuruBk,
        ]);
        $otherTeacherUser = User::create([
            'name' => 'Guru BK Lain',
            'email' => 'guru-lain@example.test',
            'password' => 'password-rahasia',
            'role' => 'guru_bk',
        ]);
        GuruBk::create([
            'user_id' => $otherTeacherUser->id,
            'nama_guru' => 'Guru BK Lain',
            'status_online' => 'offline',
        ]);

        $this->actingAs($otherTeacherUser)
            ->get(route('reports.show', $report))
            ->assertForbidden();

        $this->actingAs($this->teacherUser)
            ->get(route('reports.show', $report))
            ->assertOk();
    }
}
