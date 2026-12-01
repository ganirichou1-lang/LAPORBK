<?php

namespace Tests\Feature;

use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test rekap hasil konsultasi (hak akses, pencarian, filter, ekspor PDF). */
class ConsultationResultRecapTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /** Membuat konsultasi selesai beserta hasilnya. */
    private function makeResult(string $topic, string $summary, ?string $evaluation, array $consultation = []): HasilKonsultasi
    {
        $session = $this->makeConsultation(['topik_konsultasi' => $topic, 'status_konsultasi' => 'selesai'] + $consultation);

        return HasilKonsultasi::create([
            'id_konsultasi' => $session->id_konsultasi,
            'rangkuman_masalah' => $summary,
            'saran_solusi' => "Langkah pertama\nLangkah kedua",
            'tanggal_selesai' => now()->subDays(3),
            'tanggal_evaluasi' => $evaluation,
        ]);
    }

    /**
     * Menjalankan proses test each role only sees own results.
     */
    public function test_each_role_only_sees_own_results(): void
    {
        $this->makeResult('Cemas ujian', 'Rangkuman milik siswa satu.', now()->addDays(10)->toDateString());

        $this->otherStudent();
        $otherTeacher = GuruBk::create([
            'user_id' => User::create(['name' => 'Guru Lain', 'email' => 'gurulain@example.test', 'password' => 'password-rahasia', 'role' => 'guru_bk'])->id,
            'nama_guru' => 'Guru Lain',
        ]);
        $this->makeResult('Topik rahasia lain', 'Rangkuman milik siswa lain.', null, ['nis' => 654321, 'id_guru_bk' => $otherTeacher->id_guru_bk]);

        $this->actingAs($this->studentUser)->get(route('results.index'))
            ->assertOk()->assertSee('Cemas ujian')->assertDontSee('Topik rahasia lain');

        $this->actingAs($this->teacherUser)->get(route('results.index'))
            ->assertOk()->assertSee('Cemas ujian')->assertDontSee('Topik rahasia lain');
    }

    /**
     * Menjalankan proses test results can be searched filtered by evaluation and sorted.
     */
    public function test_results_can_be_searched_filtered_by_evaluation_and_sorted(): void
    {
        $this->makeResult('Topik lewat', 'Kesulitan tidur.', now()->subDays(2)->toDateString());
        $this->makeResult('Topik dekat', 'Konflik dengan teman sekelas.', now()->addDays(3)->toDateString());
        $this->makeResult('Topik jauh', 'Rencana karier setelah lulus.', now()->addDays(30)->toDateString());

        $this->actingAs($this->teacherUser)->get(route('results.index', ['q' => 'karier']))
            ->assertOk()->assertSee('Topik jauh')->assertDontSee('Topik lewat');

        $this->actingAs($this->teacherUser)->get(route('results.index', ['evaluasi' => 'terlewat']))
            ->assertOk()->assertSee('Topik lewat')->assertDontSee('Topik dekat')
            ->assertSee('1 hasil konsultasi sudah melewati jadwal evaluasi');

        $this->actingAs($this->teacherUser)->get(route('results.index', ['evaluasi' => 'minggu_ini']))
            ->assertOk()->assertSee('Topik dekat')->assertDontSee('Topik jauh');

        $this->actingAs($this->teacherUser)->get(route('results.index', ['sort' => 'evaluasi_terdekat']))
            ->assertOk()->assertSeeInOrder(['Topik lewat', 'Topik dekat', 'Topik jauh']);
    }

    /**
     * Menjalankan proses test teacher exports results as pdf and students cannot.
     */
    public function test_teacher_exports_results_as_pdf_and_students_cannot(): void
    {
        $this->makeResult('Cemas ujian', 'Rangkuman untuk PDF.', now()->addDays(5)->toDateString());

        $response = $this->actingAs($this->teacherUser)->get(route('results.export.pdf', ['evaluasi' => 'minggu_ini']));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('rekap-hasil-konsultasi.pdf', (string) $response->headers->get('content-disposition'));

        $this->actingAs($this->studentUser)->get(route('results.export.pdf'))->assertForbidden();
    }
}
