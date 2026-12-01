<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Template Excel untuk impor siswa, berisi judul kolom dan satu baris contoh.
 */
class StudentImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * Baris contoh pada templat impor siswa.
     *
     * @return list<list<string|int>>
     */
    /**
     * Menjalankan proses array.
     */
    public function array(): array
    {
        return [
            [12500001, 'Contoh Nama Siswa', 'X PPLG 1', 'contoh.siswa@smkwikrama.sch.id', '', ''],
        ];
    }

    /**
     * Judul kolom Excel (harus sama dengan yang dibaca saat impor). Kolom "rayon" opsional.
     *
     * @return list<string>
     */
    /**
     * Menjalankan proses headings.
     */
    public function headings(): array
    {
        return ['nis', 'nama_siswa', 'rombel', 'email', 'password', 'rayon'];
    }
}
