<?php

namespace Tests\Feature;

use App\Enums\StatusOnline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test status online Guru BK otomatis. */
class TeacherPresenceTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Menjalankan proses test teacher becomes online automatically when opening the website.
     */
    public function test_teacher_becomes_online_automatically_when_opening_the_website(): void
    {
        $this->assertFalse($this->teacher->fresh()->isOnline());

        $this->actingAs($this->teacherUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Otomatis')
            ->assertSee(route('presence.heartbeat'))
            ->assertDontSee('role="switch"', false);

        $teacher = $this->teacher->fresh();
        $this->assertTrue($teacher->isOnline());
        $this->assertSame(StatusOnline::Online, $teacher->status_online);
        $this->assertNotNull($teacher->terakhir_aktif);
    }

    /**
     * Menjalankan proses test teacher goes offline after two minutes without activity.
     */
    public function test_teacher_goes_offline_after_two_minutes_without_activity(): void
    {
        $this->actingAs($this->teacherUser)->get(route('dashboard'));

        $this->travel(90)->seconds();
        $this->assertTrue($this->teacher->fresh()->isOnline(), 'Masih online sebelum 2 menit.');

        $this->travel(60)->seconds();
        $this->assertFalse($this->teacher->fresh()->isOnline(), 'Offline setelah lebih dari 2 menit tanpa aktivitas.');

        $this->artisan('bk:perbarui-status-online')->expectsOutputToContain('1 Guru BK ditandai offline.')->assertSuccessful();
        $this->assertSame(StatusOnline::Offline, $this->teacher->fresh()->status_online);
    }

    /**
     * Menjalankan proses test heartbeat keeps teacher online while page stays open.
     */
    public function test_heartbeat_keeps_teacher_online_while_page_stays_open(): void
    {
        $this->actingAs($this->teacherUser)->get(route('dashboard'));

        foreach (range(1, 4) as $minute) {
            $this->travel(45)->seconds();
            $this->actingAs($this->teacherUser)->post(route('presence.heartbeat'))->assertNoContent();
        }

        $this->assertTrue($this->teacher->fresh()->isOnline());
    }

    /**
     * Menjalankan proses test logout sets teacher offline immediately.
     */
    public function test_logout_sets_teacher_offline_immediately(): void
    {
        $this->actingAs($this->teacherUser)->get(route('dashboard'));
        $this->assertTrue($this->teacher->fresh()->isOnline());

        $this->actingAs($this->teacherUser)->post(route('logout'))->assertRedirect(route('welcome'));

        $this->assertFalse($this->teacher->fresh()->isOnline());
    }

    /**
     * Menjalankan proses test students see live status and cannot send heartbeat or toggle.
     */
    public function test_students_see_live_status_and_cannot_send_heartbeat_or_toggle(): void
    {
        $this->actingAs($this->studentUser)->post(route('presence.heartbeat'))->assertForbidden();
        $this->actingAs($this->studentUser)->patch('/profil/status-online', ['status_online' => 'online'])->assertNotFound();

        $this->actingAs($this->studentUser)->get(route('dashboard'))->assertOk()->assertDontSee('data-presence-url', false);
        $this->assertFalse($this->teacher->fresh()->isOnline());

        $this->actingAs($this->teacherUser)->get(route('dashboard'));
        $this->actingAs($this->studentUser)->get(route('consultations.create'))->assertOk()->assertSee('Guru BK · Online');
    }
}
