<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Concerns\CreatesCounselingActors;
use Tests\TestCase;

/** Test impor data siswa dari Excel. */
class StudentImportTest extends TestCase
{
    use CreatesCounselingActors, RefreshDatabase;

    /** Menyiapkan akun siswa & Guru BK sebelum setiap test. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpActors();
    }

    /**
     * Membuat file .xlsx sungguhan dari baris-baris data.
     *
     * @param  list<list<string|int|null>>  $rows
     * @param  list<string>  $headings
     */
    /**
     * Menjalankan proses xlsx.
     */
    private function xlsx(array $rows, array $headings = ['nis', 'nama_siswa', 'rombel', 'email', 'password']): UploadedFile
    {
        $export = new class($rows, $headings) implements FromArray, WithHeadings
        {
            // Menyimpan data yang akan dipakai untuk membuat file uji.
            /**
             * Menjalankan proses   construct.
             */
            public function __construct(private array $rows, private array $headings) {}

            // Mengembalikan baris data untuk isi spreadsheet.
            public function array(): array
            {
                return $this->rows;
            }

            // Memberi nama pada setiap kolom spreadsheet.
            /**
             * Menjalankan proses headings.
             */
            public function headings(): array
            {
                return $this->headings;
            }
        };

        return UploadedFile::fake()->createWithContent('siswa.xlsx', Excel::raw($export, ExcelFormat::XLSX));
    }

    /**
     * Menjalankan proses test teacher downloads template.
     */
    public function test_teacher_downloads_template(): void
    {
        $response = $this->actingAs($this->teacherUser)->get(route('students.import.template'));

        $response->assertOk();
        $this->assertStringContainsString('template-impor-siswa.xlsx', (string) $response->headers->get('content-disposition'));
    }

    /**
     * Menjalankan proses test valid file imports all students with login accounts.
     */
    public function test_valid_file_imports_all_students_with_login_accounts(): void
    {
        $file = $this->xlsx([
            [12600001, 'Andi Pratama', 'x pplg 1', 'ANDI@example.test', ''],
            [12600002, 'Bunga Lestari', 'X PPLG 1', 'bunga@example.test', 'sandiBunga123'],
            [null, null, null, null, null],
        ]);

        $this->actingAs($this->teacherUser)
            ->post(route('students.import'), ['file' => $file, 'password_awal' => 'wikrama2026'])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('status', '2 siswa berhasil diimpor beserta akun masuknya.');

        $andi = Siswa::findOrFail(12600001);
        $this->assertSame('X PPLG 1', $andi->rombel);
        $this->assertSame('andi@example.test', $andi->user->email);
        $this->assertTrue(Hash::check('wikrama2026', $andi->user->password));
        $this->assertTrue(Hash::check('sandiBunga123', Siswa::findOrFail(12600002)->user->password));
    }

    /**
     * Menjalankan proses test any invalid row cancels the whole import.
     */
    public function test_any_invalid_row_cancels_the_whole_import(): void
    {
        $file = $this->xlsx([
            [12600001, 'Andi Pratama', 'X PPLG 1', 'andi@example.test', ''],
            [123456, 'NIS Sudah Ada', 'X PPLG 1', 'baru@example.test', ''],
            [12600003, 'Email Kembar', 'X PPLG 1', 'andi@example.test', ''],
            [12600004, 'Email Salah', 'X PPLG 1', 'bukan-email', ''],
        ]);

        $this->actingAs($this->teacherUser)
            ->post(route('students.import'), ['file' => $file, 'password_awal' => 'wikrama2026'])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('warning')
            ->assertSessionHas('import_errors', fn (array $errors) => count($errors) === 3
                && str_contains($errors[0], 'Baris 3: NIS 123456 sudah terdaftar')
                && str_contains($errors[1], 'Baris 4: email sama dengan baris 2')
                && str_contains($errors[2], 'Baris 5: format email tidak valid'));

        $this->assertNull(Siswa::find(12600001));
        $this->assertSame(0, User::where('email', 'andi@example.test')->count());
    }

    /**
     * Menjalankan proses test rayon column assigns the mentor and unknown rayon cancels the import.
     */
    public function test_rayon_column_assigns_the_mentor_and_unknown_rayon_cancels_the_import(): void
    {
        $mentor = $this->makeMentor(rayon: 'Cicurug 1', assignNis: null);
        $headings = ['nis', 'nama_siswa', 'rombel', 'email', 'password', 'rayon'];

        $this->actingAs($this->teacherUser)->post(route('students.import'), [
            'file' => $this->xlsx([[12600009, 'Citra Ayu', 'X PPLG 1', 'citra@example.test', '', 'Rayon Tidak Ada']], $headings),
            'password_awal' => 'wikrama2026',
        ])->assertSessionHas('import_errors', fn (array $errors) => str_contains($errors[0], 'rayon Rayon Tidak Ada belum memiliki Pembimbing Siswa'));
        $this->assertNull(Siswa::find(12600009));

        $this->actingAs($this->teacherUser)->post(route('students.import'), [
            'file' => $this->xlsx([
                [12600009, 'Citra Ayu', 'X PPLG 1', 'citra@example.test', '', 'cicurug 1'],
                [12600010, 'Dimas Putra', 'X PPLG 1', 'dimas@example.test', '', ''],
            ], $headings),
            'password_awal' => 'wikrama2026',
        ])->assertSessionHas('status');

        $citra = Siswa::findOrFail(12600009);
        $this->assertSame($mentor->id_pembimbing, $citra->id_pembimbing);
        $this->assertSame('Cicurug 1', $citra->rayon);
        $this->assertNull(Siswa::findOrFail(12600010)->id_pembimbing);
    }

    /**
     * Menjalankan proses test import requires valid file and teacher role.
     */
    public function test_import_requires_valid_file_and_teacher_role(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('students.import'), ['file' => UploadedFile::fake()->create('foto.png', 10, 'image/png'), 'password_awal' => 'pendek'])
            ->assertSessionHasErrors(['file', 'password_awal']);

        $this->actingAs($this->studentUser)
            ->post(route('students.import'), ['file' => $this->xlsx([]), 'password_awal' => 'wikrama2026'])
            ->assertForbidden();

        $this->actingAs($this->studentUser)->get(route('students.import.template'))->assertForbidden();
    }
}
