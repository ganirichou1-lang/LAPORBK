<?php

namespace App\Http\Controllers;

use App\Exports\StudentImportTemplateExport;
use App\Http\Requests\Master\ImportStudentsRequest;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Impor data siswa dari file Excel (beserta template).
 */
class StudentImportController extends Controller
{
    /** Mengunduh template Excel impor siswa. */
    public function template(): BinaryFileResponse
    {
        Gate::authorize('manageMasterData');

        return Excel::download(new StudentImportTemplateExport, 'template-impor-siswa.xlsx');
    }

    /** Mengimpor siswa; bila ada baris salah, tidak ada yang disimpan. */
    public function store(ImportStudentsRequest $request, StudentImportService $importer): RedirectResponse
    {
        $result = $importer->import($request->file('file'), $request->validated('password_awal'));

        if ($result['errors'] !== []) {
            return redirect()->route('students.index')
                ->with('import_errors', $result['errors'])
                ->with('warning', 'Impor dibatalkan. Tidak ada data yang disimpan; perbaiki baris berikut lalu unggah ulang.');
        }

        return redirect()->route('students.index')
            ->with('status', $result['imported'].' siswa berhasil diimpor beserta akun masuknya.');
    }
}
