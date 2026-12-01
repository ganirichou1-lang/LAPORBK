<?php

namespace Tests\Feature;

use App\Models\GuruBk;
use App\Models\JadwalBlokir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test blokir jadwal Guru BK. */
class ScheduleBlockTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /** Mengambil daftar slot jadwal Guru BK pada tanggal tertentu. */
    private function slots(string $date): array
    {
        return $this->actingAs($this->studentUser)
            ->getJson(route('consultations.slots', ['id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal' => $date]))
            ->assertOk()
            ->json();
    }

    /**
     * Menjalankan proses test full day block closes all slots and rejects booking.
     */
    public function test_full_day_block_closes_all_slots_and_rejects_booking(): void
    {
        $day = $this->nextSchoolDay()->toDateString();

        $this->actingAs($this->teacherUser)
            ->post(route('schedule.blocks.store'), ['tanggal' => $day, 'seharian' => '1', 'alasan' => 'Rapat dinas'])
            ->assertRedirect()->assertSessionHas('status');

        $payload = $this->slots($day);
        $this->assertFalse(collect($payload['slots'])->contains('available', true));
        $this->assertSame(['Seharian · Rapat dinas'], $payload['blocked']);

        $this->actingAs($this->studentUser)->post(route('consultations.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk,
            'topik_konsultasi' => 'Ingin bercerita',
            'metode' => 'online',
            'tanggal' => $day,
            'jam' => '10:00',
        ])->assertSessionHasErrors('jam');
    }

    /**
     * Menjalankan proses test partial block only closes overlapping slots.
     */
    public function test_partial_block_only_closes_overlapping_slots(): void
    {
        $day = $this->nextSchoolDay()->toDateString();

        $this->actingAs($this->teacherUser)->post(route('schedule.blocks.store'), [
            'tanggal' => $day, 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'alasan' => 'Upacara',
        ])->assertSessionHasNoErrors();

        $slots = collect($this->slots($day)['slots'])->keyBy('time');
        $this->assertTrue($slots['09:30']['available']);
        $this->assertFalse($slots['10:00']['available']);
        $this->assertFalse($slots['10:30']['available']);
        $this->assertTrue($slots['11:00']['available']);

        $this->actingAs($this->studentUser)->post(route('consultations.store'), [
            'id_guru_bk' => $this->teacher->id_guru_bk, 'topik_konsultasi' => 'Konsultasi karier',
            'metode' => 'online', 'tanggal' => $day, 'jam' => '11:00',
        ])->assertSessionHasNoErrors();
    }

    /**
     * Menjalankan proses test teacher is warned about existing sessions and can reopen the slot.
     */
    public function test_teacher_is_warned_about_existing_sessions_and_can_reopen_the_slot(): void
    {
        $day = $this->nextSchoolDay();
        $this->makeConsultation(['status_konsultasi' => 'berlangsung', 'jadwal_konsultasi' => $day->copy()->setTime(10, 0)]);

        $this->actingAs($this->teacherUser)
            ->post(route('schedule.blocks.store'), ['tanggal' => $day->toDateString(), 'seharian' => '1', 'alasan' => 'Cuti'])
            ->assertSessionHas('warning');

        $block = JadwalBlokir::firstOrFail();

        $this->actingAs($this->teacherUser)->get(route('consultations.index', ['tanggal' => $day->toDateString()]))
            ->assertOk()->assertSee('Blokir jadwal')->assertSee('Cuti');

        $this->actingAs($this->teacherUser)->delete(route('schedule.blocks.destroy', $block))->assertRedirect();
        $this->assertSame(0, JadwalBlokir::count());
    }

    /**
     * Menjalankan proses test block validation and ownership.
     */
    public function test_block_validation_and_ownership(): void
    {
        $this->actingAs($this->teacherUser)->post(route('schedule.blocks.store'), [
            'tanggal' => now()->subDay()->toDateString(), 'jam_mulai' => '11:00', 'jam_selesai' => '10:00', 'alasan' => '',
        ])->assertSessionHasErrors(['tanggal', 'jam_selesai', 'alasan']);

        $block = JadwalBlokir::create([
            'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal' => $this->nextSchoolDay(), 'alasan' => 'Rapat',
        ]);

        $otherTeacherUser = User::create(['name' => 'Guru Lain', 'email' => 'gl@example.test', 'password' => 'password-rahasia', 'role' => 'guru_bk']);
        GuruBk::create(['user_id' => $otherTeacherUser->id, 'nama_guru' => 'Guru Lain']);

        $this->actingAs($otherTeacherUser)->delete(route('schedule.blocks.destroy', $block))->assertForbidden();
        $this->actingAs($this->studentUser)->post(route('schedule.blocks.store'), ['tanggal' => now()->addDay()->toDateString(), 'seharian' => '1', 'alasan' => 'x'])
            ->assertForbidden();
        $this->assertSame(1, JadwalBlokir::count());
    }
}
