<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\GuruBk;
use App\Models\LaporanBk;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test data master siswa dan Guru BK (tambah, ubah, hapus, cari). */
class MasterDataTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Menjalankan proses test students cannot open master data.
     */
    public function test_students_cannot_open_master_data(): void
    {
        $this->actingAs($this->studentUser)->get(route('students.index'))->assertForbidden();
        $this->actingAs($this->studentUser)->get(route('teachers.index'))->assertForbidden();
        $this->actingAs($this->studentUser)
            ->post(route('students.store'), ['nis' => 999, 'nama_siswa' => 'Coba', 'rombel' => 'X', 'email' => 'x@x.test', 'password' => 'password123'])
            ->assertForbidden();

        $this->assertDatabaseMissing('tb_siswa', ['nis' => 999]);
    }

    /**
     * Menjalankan proses test teacher creates student with login account in one transaction.
     */
    public function test_teacher_creates_student_with_login_account_in_one_transaction(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('students.store'), [
                'nis' => 777888,
                'nama_siswa' => ' Budi Santoso ',
                'rombel' => 'xi pplg 2',
                'email' => 'BUDI@Example.test',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('status');

        $student = Siswa::findOrFail(777888);
        $this->assertSame('Budi Santoso', $student->nama_siswa);
        $this->assertSame('XI PPLG 2', $student->rombel);
        $this->assertSame('budi@example.test', $student->user->email);
        $this->assertSame(Role::Siswa, $student->user->role);
        $this->assertTrue(Hash::check('rahasia123', $student->user->password));

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'budi@example.test', 'password' => 'rahasia123'])
            ->assertRedirect(route('dashboard'));
    }

    /**
     * Menjalankan proses test student creation rolls back when the student row fails.
     */
    public function test_student_creation_rolls_back_when_the_student_row_fails(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('students.store'), [
                'nis' => 123456,
                'nama_siswa' => 'NIS Kembar',
                'rombel' => 'X PPLG 1',
                'email' => 'kembar@example.test',
                'password' => 'rahasia123',
            ])
            ->assertSessionHasErrors('nis');

        $this->assertDatabaseMissing('users', ['email' => 'kembar@example.test']);
    }

    /**
     * Menjalankan proses test teacher updates student and optionally password.
     */
    public function test_teacher_updates_student_and_optionally_password(): void
    {
        $student = Siswa::findOrFail(123456);
        $oldHash = $student->user->password;

        $this->actingAs($this->teacherUser)
            ->patch(route('students.update', $student), [
                'nama_siswa' => 'Siswa Satu Baru',
                'rombel' => 'XII PPLG 3',
                'email' => 'baru@example.test',
                'password' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $student->refresh();
        $this->assertSame('Siswa Satu Baru', $student->nama_siswa);
        $this->assertSame('XII PPLG 3', $student->rombel);
        $this->assertSame('baru@example.test', $student->user->email);
        $this->assertSame('Siswa Satu Baru', $student->user->name);
        $this->assertSame($oldHash, $student->user->password);

        $this->actingAs($this->teacherUser)
            ->patch(route('students.update', $student), [
                'nama_siswa' => 'Siswa Satu Baru', 'rombel' => 'XII PPLG 3',
                'email' => 'baru@example.test', 'password' => 'sandiBaru123',
            ]);

        $this->assertTrue(Hash::check('sandiBaru123', $student->user->fresh()->password));
    }

    /**
     * Menjalankan proses test student update rejects an email used by another account.
     */
    public function test_student_update_rejects_an_email_used_by_another_account(): void
    {
        $this->actingAs($this->teacherUser)
            ->patch(route('students.update', 123456), [
                'nama_siswa' => 'Siswa Satu', 'rombel' => 'XII PPLG 1', 'email' => 'guru@example.test',
            ])
            ->assertSessionHasErrors('email');
    }

    /**
     * Menjalankan proses test student without history is deleted with account.
     */
    public function test_student_without_history_is_deleted_with_account(): void
    {
        $otherUser = $this->otherStudent();

        $this->actingAs($this->teacherUser)
            ->delete(route('students.destroy', 654321))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('tb_siswa', ['nis' => 654321]);
        $this->assertDatabaseMissing('users', ['id' => $otherUser->id]);
    }

    /**
     * Menjalankan proses test student with history cannot be deleted.
     */
    public function test_student_with_history_cannot_be_deleted(): void
    {
        LaporanBk::create([
            'nis' => 123456, 'id_guru_bk' => $this->teacher->id_guru_bk, 'tanggal_laporan' => now(),
            'isi_laporan' => 'Laporan lama yang harus tetap tersimpan.', 'status_kasus' => 'baru',
        ]);

        $this->actingAs($this->teacherUser)
            ->delete(route('students.destroy', 123456))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('tb_siswa', ['nis' => 123456]);
        $this->assertDatabaseHas('users', ['id' => $this->studentUser->id]);
    }

    /**
     * Menjalankan proses test student list can be searched filtered and sorted.
     */
    public function test_student_list_can_be_searched_filtered_and_sorted(): void
    {
        $this->otherStudent();

        $this->actingAs($this->teacherUser)
            ->get(route('students.index', ['q' => 'Lain']))
            ->assertOk()
            ->assertSee('Siswa Lain')
            ->assertDontSee('Siswa Satu');

        $this->actingAs($this->teacherUser)
            ->get(route('students.index', ['rombel' => 'XII PPLG 1']))
            ->assertOk()
            ->assertSee('Siswa Satu')
            ->assertDontSee('Siswa Lain');

        $this->actingAs($this->teacherUser)
            ->get(route('students.index', ['sort' => 'nama_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Siswa Satu', 'Siswa Lain']);
    }

    /**
     * Menjalankan proses test teacher creates updates and deletes another teacher.
     */
    public function test_teacher_creates_updates_and_deletes_another_teacher(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teachers.store'), [
                'nama_guru' => 'Pak Andi',
                'email' => 'andi@example.test',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('teachers.index'));

        $teacher = GuruBk::where('nama_guru', 'Pak Andi')->firstOrFail();
        $this->assertSame(Role::GuruBk, $teacher->user->role);
        $this->assertFalse($teacher->isOnline());

        $this->actingAs($this->teacherUser)
            ->patch(route('teachers.update', $teacher), ['nama_guru' => 'Pak Andi Wijaya', 'email' => 'andi.w@example.test'])
            ->assertSessionHas('status');

        $this->assertSame('Pak Andi Wijaya', $teacher->fresh()->nama_guru);
        $this->assertSame('andi.w@example.test', $teacher->user->fresh()->email);

        $this->actingAs($this->teacherUser)
            ->get(route('teachers.index', ['q' => 'Wijaya']))
            ->assertOk()
            ->assertSee('Pak Andi Wijaya');

        $userId = $teacher->user_id;

        $this->actingAs($this->teacherUser)
            ->delete(route('teachers.destroy', $teacher))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('tb_guru_bk', ['id_guru_bk' => $teacher->id_guru_bk]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    /**
     * Menjalankan proses test teacher cannot delete own account or teacher with history.
     */
    public function test_teacher_cannot_delete_own_account_or_teacher_with_history(): void
    {
        $this->actingAs($this->teacherUser)
            ->delete(route('teachers.destroy', $this->teacher))
            ->assertSessionHas('warning', 'Anda tidak dapat menghapus akun Anda sendiri.');

        $busy = GuruBk::create([
            'user_id' => User::create(['name' => 'Bu Sibuk', 'email' => 'sibuk@example.test', 'password' => 'password-rahasia', 'role' => 'guru_bk'])->id,
            'nama_guru' => 'Bu Sibuk',
        ]);
        $this->makeConsultation(['id_guru_bk' => $busy->id_guru_bk]);

        $this->actingAs($this->teacherUser)
            ->delete(route('teachers.destroy', $busy))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('tb_guru_bk', ['id_guru_bk' => $this->teacher->id_guru_bk]);
        $this->assertDatabaseHas('tb_guru_bk', ['id_guru_bk' => $busy->id_guru_bk]);
    }
}
