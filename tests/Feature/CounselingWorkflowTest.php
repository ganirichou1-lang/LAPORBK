<?php

namespace Tests\Feature;

use App\Enums\StatusKonsultasi;
use App\Models\Konsultasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test alur konsultasi: pengajuan, jadwal, status, dan chat. */
class CounselingWorkflowTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    public function test_student_can_submit_a_consultation_and_send_a_private_message(): void
    {
        $day = $this->nextSchoolDay();

        $this->actingAs($this->studentUser)
            ->post(route('consultations.store'), [
                'id_guru_bk' => $this->teacher->id_guru_bk,
                'topik_konsultasi' => 'Kesulitan mengatur waktu belajar',
                'metode' => 'online',
                'tanggal' => $day->toDateString(),
                'jam' => '10:00',
            ])
            ->assertRedirect(route('consultations.index'));

        $consultation = Konsultasi::firstOrFail();
        $this->assertSame(StatusKonsultasi::Menunggu, $consultation->status_konsultasi);
        $this->assertSame(123456, (int) $consultation->nis);
        $this->assertSame($day->toDateString().' 10:00:00', $consultation->jadwal_konsultasi->format('Y-m-d H:i:s'));

        $this->post(route('consultations.messages.store', $consultation), [
            'isi_pesan' => 'Halo, saya ingin membahas jadwal belajar.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tb_pesan', [
            'id_konsultasi' => $consultation->id_konsultasi,
            'pengirim' => 'siswa',
            'isi_pesan' => 'Halo, saya ingin membahas jadwal belajar.',
        ]);
    }

    public function test_student_cannot_book_a_slot_that_is_already_taken(): void
    {
        $this->makeConsultation(['status_konsultasi' => 'berlangsung']);

        $this->actingAs($this->otherStudent())
            ->post(route('consultations.store'), [
                'id_guru_bk' => $this->teacher->id_guru_bk,
                'topik_konsultasi' => 'Ingin bercerita',
                'metode' => 'online',
                'tanggal' => $this->nextSchoolDay()->toDateString(),
                'jam' => '10:00',
            ])
            ->assertSessionHasErrors('jam');

        $this->assertDatabaseCount('tb_konsultasi', 1);
    }

    public function test_student_cannot_book_a_weekend_or_a_time_outside_the_slots(): void
    {
        $saturday = now()->next('Saturday');

        $this->actingAs($this->studentUser)
            ->post(route('consultations.store'), [
                'id_guru_bk' => $this->teacher->id_guru_bk,
                'topik_konsultasi' => 'Ingin bercerita',
                'metode' => 'online',
                'tanggal' => $saturday->toDateString(),
                'jam' => '10:00',
            ])
            ->assertSessionHasErrors('tanggal');

        $this->actingAs($this->studentUser)
            ->post(route('consultations.store'), [
                'id_guru_bk' => $this->teacher->id_guru_bk,
                'topik_konsultasi' => 'Ingin bercerita',
                'metode' => 'online',
                'tanggal' => $this->nextSchoolDay()->toDateString(),
                'jam' => '12:15',
            ])
            ->assertSessionHasErrors('jam');
    }

    public function test_student_cannot_open_another_students_consultation(): void
    {
        $other = $this->otherStudent();
        $consultation = $this->makeConsultation(['nis' => 654321, 'topik_konsultasi' => 'Konsultasi pribadi siswa lain']);

        $this->actingAs($this->studentUser)->get(route('consultations.show', $consultation))->assertForbidden();
        $this->actingAs($this->studentUser)->get(route('consultations.result', $consultation))->assertForbidden();
        $this->actingAs($this->studentUser)
            ->post(route('consultations.messages.store', $consultation), ['isi_pesan' => 'intip'])
            ->assertForbidden();

        $this->actingAs($other)->get(route('consultations.show', $consultation))->assertOk();
    }

    public function test_teacher_can_update_status_of_an_assigned_consultation(): void
    {
        $consultation = $this->makeConsultation(['jadwal_konsultasi' => null, 'metode' => 'tatap_muka']);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $consultation), [
                'status_konsultasi' => 'berlangsung',
                'jadwal_konsultasi' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tb_konsultasi', [
            'id_konsultasi' => $consultation->id_konsultasi,
            'status_konsultasi' => 'berlangsung',
        ]);
    }

    public function test_teacher_cannot_accept_a_request_without_a_schedule(): void
    {
        $consultation = $this->makeConsultation(['jadwal_konsultasi' => null]);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'berlangsung'])
            ->assertSessionHasErrors('jadwal_konsultasi');
    }

    public function test_teacher_can_reschedule_with_date_and_time_but_not_onto_a_taken_slot(): void
    {
        $day = $this->nextSchoolDay();
        $this->makeConsultation(['status_konsultasi' => 'berlangsung', 'topik_konsultasi' => 'Sudah terisi']);
        $pending = $this->makeConsultation(['jadwal_konsultasi' => $day->copy()->setTime(13, 0)]);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $pending), [
                'status_konsultasi' => 'menunggu', 'tanggal' => $day->toDateString(), 'jam' => '10:00',
            ])
            ->assertSessionHasErrors('jam');

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $pending), [
                'status_konsultasi' => 'menunggu', 'tanggal' => $day->toDateString(), 'jam' => '11:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('11:00', $pending->fresh()->jadwal_konsultasi->format('H:i'));
    }

    public function test_student_cannot_change_consultation_status_through_the_teacher_route(): void
    {
        $consultation = $this->makeConsultation();

        $this->actingAs($this->studentUser)
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'selesai'])
            ->assertForbidden();
    }

    public function test_student_can_cancel_only_a_waiting_request_of_their_own(): void
    {
        $consultation = $this->makeConsultation();

        $this->actingAs($this->otherStudent())
            ->patch(route('consultations.cancel', $consultation))->assertForbidden();

        $this->actingAs($this->studentUser)
            ->patch(route('consultations.cancel', $consultation))->assertRedirect(route('consultations.index'));

        $this->assertSame(StatusKonsultasi::Dibatalkan, $consultation->fresh()->status_konsultasi);

        $this->actingAs($this->studentUser)
            ->patch(route('consultations.cancel', $consultation))->assertForbidden();
    }

    public function test_completed_consultation_cannot_be_reopened(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'selesai']);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'menunggu'])
            ->assertSessionHasErrors('status_konsultasi');
    }

    public function test_messages_are_blocked_once_the_session_is_closed(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'selesai']);

        $this->actingAs($this->studentUser)
            ->post(route('consultations.messages.store', $consultation), ['isi_pesan' => 'Halo'])
            ->assertSessionHasErrors('isi_pesan');
    }

    public function test_chat_poll_returns_new_messages_and_marks_them_read(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'berlangsung']);
        $consultation->pesan()->create(['pengirim' => 'guru_bk', 'isi_pesan' => 'Halo', 'waktu_kirim' => now(), 'is_read' => false]);

        $this->actingAs($this->studentUser)
            ->getJson(route('consultations.messages.index', ['consultation' => $consultation, 'after' => 0]))
            ->assertOk()
            ->assertJsonPath('messages.0.text', 'Halo')
            ->assertJsonPath('messages.0.mine', false);

        $this->assertDatabaseHas('tb_pesan', ['isi_pesan' => 'Halo', 'is_read' => true]);
    }

    public function test_teacher_writes_a_result_that_completes_the_session_and_student_can_read_and_download_it(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'berlangsung']);

        $this->actingAs($this->teacherUser)
            ->post(route('consultations.result.store', $consultation), [
                'rangkuman_masalah' => 'Siswa cemas menjelang ujian dan sulit tidur.',
                'saran_solusi' => "Susun target belajar kecil\nLatihan napas sebelum tidur",
            ])
            ->assertRedirect(route('consultations.result', $consultation));

        $this->assertSame(StatusKonsultasi::Selesai, $consultation->fresh()->status_konsultasi);
        $this->assertDatabaseHas('tb_hasil_konsultasi', ['id_konsultasi' => $consultation->id_konsultasi]);

        $this->actingAs($this->studentUser)
            ->get(route('consultations.result', $consultation))
            ->assertOk()
            ->assertSee('Langkah yang bisa dicoba')
            ->assertSee('Latihan napas sebelum tidur');

        $this->actingAs($this->studentUser)
            ->get(route('consultations.result.download', $consultation))
            ->assertDownload('catatan-konsultasi-'.$consultation->id_konsultasi.'.txt');

        $this->actingAs($this->otherStudent())
            ->get(route('consultations.result.download', $consultation))
            ->assertForbidden();

        // Sesi yang sudah selesai tidak dapat ditulis ulang.
        $this->actingAs($this->teacherUser)
            ->get(route('consultations.result.create', $consultation))
            ->assertForbidden();
    }

    public function test_slots_endpoint_marks_taken_slots_as_unavailable(): void
    {
        $day = $this->nextSchoolDay();
        $this->makeConsultation(['status_konsultasi' => 'berlangsung']);

        $response = $this->actingAs($this->studentUser)
            ->getJson(route('consultations.slots', ['id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal' => $day->toDateString()]))
            ->assertOk();

        $slots = collect($response->json('slots'))->keyBy('time');
        $this->assertFalse($slots['10:00']['available']);
        $this->assertTrue($slots['11:00']['available']);
    }
}
