<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\KategoriMasalah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CRUD master kategori masalah (khusus Guru BK).
 */
class CategoryController extends Controller
{
    /** Daftar kategori beserta jumlah pemakaiannya. */
    public function index(): View
    {
        Gate::authorize('manageCategories', KategoriMasalah::class);

        return view('categories.index', [
            'categories' => KategoriMasalah::query()
                ->withCount('detailLaporan')
                ->orderBy('nama_kategori')
                ->paginate(12),
        ]);
    }

    /** Menambah kategori baru. */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('manageCategories', KategoriMasalah::class);

        KategoriMasalah::create($request->validated());

        return redirect()->route('categories.index')
            ->with('status', 'Kategori masalah berhasil ditambahkan.');
    }

    /** Mengubah nama kategori. */
    public function update(UpdateCategoryRequest $request, KategoriMasalah $category): RedirectResponse
    {
        Gate::authorize('manageCategories', KategoriMasalah::class);

        $category->update($request->validated());

        return redirect()->route('categories.index')
            ->with('status', 'Kategori masalah berhasil diperbarui.');
    }

    /** Menghapus kategori yang belum dipakai laporan. */
    public function destroy(KategoriMasalah $category): RedirectResponse
    {
        Gate::authorize('manageCategories', KategoriMasalah::class);

        if ($category->detailLaporan()->exists()) {
            return back()->with('warning', 'Kategori tidak dapat dihapus karena masih digunakan oleh laporan.');
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('status', 'Kategori masalah berhasil dihapus.');
    }
}
