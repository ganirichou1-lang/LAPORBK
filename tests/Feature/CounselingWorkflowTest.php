<?php

namespace Tests\Feature;

use App\Enums\StatusKonsultasi;
use App\Models\Konsultasi;
use App\Notifications\StatusKonsultasiNotification;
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

    /**
     * Menjalankan proses test student can submit a consultation and send a private message.
     */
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

    /**
     * Menjalankan proses test student cannot book a slot that is already taken.
     */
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

    /**
     * Menjalankan proses test student cannot book a weekend or a time outside the slots.
     */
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

    /**
     * Menjalankan proses test student cannot open another students consultation.
     */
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

    /**
     * Menjalankan proses test teacher can update status of an assigned consultation.
     */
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

    /**
     * Menjalankan proses test teacher cannot accept a request without a schedule.
     */
    public function test_teacher_cannot_accept_a_request_without_a_schedule(): void
    {
        $consultation = $this->makeConsultation(['jadwal_konsultasi' => null]);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'berlangsung'])
            ->assertSessionHasErrors('jadwal_konsultasi');
    }

    /**
     * Menjalankan proses test teacher can reschedule with date and time but not onto a taken slot.
     */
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

    /**
     * Sesi yang sudah diterima (berlangsung) tetap bisa dipindah Guru BK, misalnya karena ada acara dadakan;
     * siswa mendapat notifikasi berisi jadwal baru beserta alasannya.
     */
    public function test_teacher_can_reschedule_an_accepted_session_and_student_is_notified_with_reason(): void
    {
        $day = $this->nextSchoolDay();
        $accepted = $this->makeConsultation(['status_konsultasi' => 'berlangsung']);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $accepted), [
                'status_konsultasi' => 'berlangsung',
                'tanggal' => $day->toDateString(),
                'jam' => '13:00',
                'alasan_perubahan' => 'Ada rapat dinas mendadak',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Jadwal konsultasi berhasil diperbarui.');

        $accepted->refresh();
        $this->assertSame(StatusKonsultasi::Berlangsung, $accepted->status_konsultasi);
        $this->assertSame('13:00', $accepted->jadwal_konsultasi->format('H:i'));

        $notification = $this->studentUser->notifications()->where('type', StatusKonsultasiNotification::class)->latest()->first();
        $this->assertSame('Jadwal konsultasimu diubah', $notification->data['judul']);
        $this->assertStringContainsString('Alasan: Ada rapat dinas mendadak', $notification->data['pesan']);
    }

    /**
     * Menjalankan proses test accepted session shows a reschedule button on the schedule and chat pages.
     */
    public function test_accepted_session_shows_a_reschedule_button_on_the_schedule_and_chat_pages(): void
    {
        $day = $this->nextSchoolDay();
        $accepted = $this->makeConsultation(['status_konsultasi' => 'berlangsung']);

        $this->actingAs($this->teacherUser)
            ->get(route('consultations.index', ['tanggal' => $day->toDateString()]))
            ->assertOk()
            ->assertSee('data-toggle-target="ubah-jadwal-'.$accepted->id_konsultasi.'"', false)
            ->assertSee('name="alasan_perubahan"', false);

        $this->actingAs($this->teacherUser)
            ->get(route('consultations.show', $accepted))
            ->assertOk()
            ->assertSee('Ubah jadwal');

        // Siswa tidak melihat formulir ubah jadwal di ruang chat.
        $this->actingAs($this->studentUser)
            ->get(route('consultations.show', $accepted))
            ->assertOk()
            ->assertDontSee('name="alasan_perubahan"', false);
    }

    /**
     * Menjalankan proses test student cannot change consultation status through the teacher route.
     */
    public function test_student_cannot_change_consultation_status_through_the_teacher_route(): void
    {
        $consultation = $this->makeConsultation();

        $this->actingAs($this->studentUser)
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'selesai'])
            ->assertForbidden();
    }

    /**
     * Menjalankan proses test student can cancel only a waiting request of their own.
     */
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

    /**
     * Menjalankan proses test completed consultation cannot be reopened.
     */
    public function test_completed_consultation_cannot_be_reopened(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'selesai']);

        $this->actingAs($this->teacherUser)
            ->patch(route('consultations.update', $consultation), ['status_konsultasi' => 'menunggu'])
            ->assertSessionHasErrors('status_konsultasi');
    }

    /**
     * Menjalankan proses test messages are blocked once the session is closed.
     */
    public function test_messages_are_blocked_once_the_session_is_closed(): void
    {
        $consultation = $this->makeConsultation(['status_konsultasi' => 'selesai']);

        $this->actingAs($this->studentUser)
            ->post(route('consultations.messages.store', $consultation), ['isi_pesan' => 'Halo'])
            ->assertSessionHasErrors('isi_pesan');
    }

    /**
     * Menjalankan proses test chat poll returns new messages and marks them read.
     */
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

    /**
     * Menjalankan proses test teacher writes a result that completes the session and student can read and download it.
     */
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

    /**
     * Menjalankan proses test slots endpoint marks taken slots as unavailable.
     */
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
