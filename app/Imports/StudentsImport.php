<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Pembaca file impor siswa. Baris pertama adalah judul kolom:
 * nis, nama_siswa, rombel, email, password (password boleh kosong).
 */
/**
 * Mendefinisikan StudentsImport beserta aturan dan perilakunya.
 */
class StudentsImport implements Import, WithHeadingRow {}
