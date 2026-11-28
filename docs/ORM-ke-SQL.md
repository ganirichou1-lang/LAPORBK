# ORM ke Query SQL — Ruang BK

Dokumen ini menerjemahkan beberapa query **ORM (Eloquent)** yang dipakai aplikasi Ruang BK ke bentuk **SQL mentah**.

> **Penting:** dokumen ini hanya penjelasan. Aplikasi tetap memakai ORM; tidak ada kode yang diganti.
> Semua SQL di bawah adalah hasil asli yang dibuat Laravel (diambil dengan `toRawSql()` / `DB::pretend()`)
> dan sudah diuji berjalan tanpa error di database MySQL proyek ini.

**Cara melihat SQL asli sendiri:** buka `php artisan tinker`, ketik query ORM lalu akhiri dengan `->toRawSql()`.
Contoh: `App\Models\Siswa::where('rombel', 'XII PPLG 3')->orderBy('nama_siswa')->toRawSql();`

## Daftar isi

| No | Operasi | Fitur di aplikasi |
|---|---|---|
| 1 | `INSERT` (Create) | Tambah kategori masalah |
| 2 | `UPDATE` (Update) | Ubah kategori masalah |
| 3 | `DELETE` (Delete) | Hapus kategori masalah |
| 4 | `SELECT … WHERE … ORDER BY` (filter + urut) | Daftar siswa per rombel |
| 5 | `SELECT … WHERE … IN` (filter status) | Antrean konsultasi Guru BK |
| 6 | `COUNT(*)` (agregat) | Jumlah kasus aktif di dashboard |
| 7 | Subquery `COUNT` (relasi `withCount`) | Jumlah pemakaian tiap kategori |
| 8 | Relasi `with()` / `JOIN` (eager loading) | Laporan beserta nama siswa |
| 9 | `CASE` di `ORDER BY` (urut khusus) | Urutkan laporan berdasarkan status |
| 10 | `LIKE` + `EXISTS` + `LIMIT` (cari + halaman) | Pencarian daftar laporan |
| 11 | `START TRANSACTION … COMMIT` (transaksi) | Tambah siswa beserta akunnya |

---

## 1. Create — Tambah kategori masalah

**Fungsi:** menyimpan kategori baru (mis. "Akademik") dari halaman *Master → Kategori*.
**Lokasi kode:** `app/Http/Controllers/CategoryController.php` → method `store()`

**ORM**
```php
KategoriMasalah::create(['nama_kategori' => 'Contoh Kategori']);
```

**SQL**
```sql
INSERT INTO tb_kategori_masalah (nama_kategori)
VALUES ('Contoh Kategori');
```

**Penjelasan:** `create()` = `INSERT INTO`. Kolom `id_kategori` tidak ditulis karena terisi otomatis (*auto increment*).

---

## 2. Update — Ubah kategori masalah

**Fungsi:** mengganti nama kategori yang sudah ada.
**Lokasi kode:** `CategoryController.php` → method `update()`

**ORM**
```php
$category->update(['nama_kategori' => 'Baru']);
```

**SQL**
```sql
UPDATE tb_kategori_masalah
SET nama_kategori = 'Baru'
WHERE id_kategori = 1;
```

**Penjelasan:** `update()` = `UPDATE … SET`. Laravel otomatis menambahkan `WHERE id_kategori = …` (primary key),
jadi hanya satu baris yang berubah.

---

## 3. Delete — Hapus kategori masalah

**Fungsi:** menghapus kategori dari daftar master.
**Lokasi kode:** `CategoryController.php` → method `destroy()`

**ORM**
```php
$category->delete();
```

**SQL**
```sql
DELETE FROM tb_kategori_masalah
WHERE id_kategori = 1;
```

**Penjelasan:** `delete()` = `DELETE FROM`. Tanpa `WHERE`, seluruh isi tabel akan terhapus — ORM mencegah kesalahan itu.

---

## 4. Read + filter + urut — Daftar siswa per rombel

**Fungsi:** menampilkan siswa dari satu rombel, diurutkan sesuai abjad nama.
**Lokasi kode:** `app/Http/Controllers/StudentMasterController.php` → method `index()` (filter rombel)

**ORM**
```php
Siswa::query()
    ->where('rombel', 'XII PPLG 3')
    ->orderBy('nama_siswa')
    ->get();
```

**SQL**
```sql
SELECT *
FROM tb_siswa
WHERE rombel = 'XII PPLG 3'
ORDER BY nama_siswa ASC;
```

**Penjelasan:** `where()` = `WHERE` (pemfilteran), `orderBy()` = `ORDER BY` (pengurutan, `ASC` = A→Z), `get()` = jalankan `SELECT`.

---

## 5. Filter status — Antrean konsultasi Guru BK

**Fungsi:** menampilkan pengajuan konsultasi yang masih **menunggu** untuk Guru BK yang sedang login, dari yang paling lama diajukan.
**Lokasi kode:** `app/Services/DashboardService.php` → method `forTeacher()`
(scope `untukGuru()` & `berstatus()` ada di `app/Models/Konsultasi.php`)

**ORM**
```php
Konsultasi::query()
    ->untukGuru(1)
    ->berstatus(StatusKonsultasi::Menunggu)
    ->orderBy('tanggal_pengajuan')
    ->get();
```

**SQL**
```sql
SELECT *
FROM tb_konsultasi
WHERE id_guru_bk = 1
  AND status_konsultasi IN ('menunggu')
ORDER BY tanggal_pengajuan ASC;
```

**Penjelasan:** *scope* adalah filter siap pakai di model. `untukGuru(1)` berubah menjadi `WHERE id_guru_bk = 1`,
`berstatus(...)` menjadi `AND status_konsultasi IN (...)`.

---

## 6. Agregat — Jumlah kasus aktif

**Fungsi:** angka "kasus aktif" di dashboard Guru BK (laporan yang belum selesai).
**Lokasi kode:** `DashboardService.php` → method `forTeacher()` (`activeCases`)

**ORM**
```php
LaporanBk::query()->untukGuru(1)->aktif()->count();
```

**SQL**
```sql
SELECT COUNT(*) AS aggregate
FROM tb_laporan_bk
WHERE id_guru_bk = 1
  AND status_kasus IN ('baru', 'dibaca', 'diproses');
```

**Penjelasan:** `count()` = `SELECT COUNT(*)`. Database langsung menghitung, data lengkapnya tidak diambil — jadi hemat memori.

---

## 7. Relasi + hitung — Jumlah pemakaian tiap kategori

**Fungsi:** menampilkan berapa laporan yang memakai setiap kategori (mis. "Akademik — 5 laporan").
**Lokasi kode:** `CategoryController.php` → method `index()`; relasi `detailLaporan()` di `app/Models/KategoriMasalah.php`

**ORM**
```php
KategoriMasalah::query()
    ->withCount('detailLaporan')
    ->orderBy('nama_kategori')
    ->get();
```

**SQL**
```sql
SELECT tb_kategori_masalah.*,
       (SELECT COUNT(*)
        FROM tb_detail_laporan
        WHERE tb_kategori_masalah.id_kategori = tb_detail_laporan.id_kategori) AS detail_laporan_count
FROM tb_kategori_masalah
ORDER BY nama_kategori ASC;
```

**Penjelasan:** `withCount('relasi')` menambahkan *subquery* `COUNT(*)` sebagai kolom baru `detail_laporan_count`.
Cukup **1 query** untuk semua kategori, tidak perlu menghitung satu per satu.

---

## 8. Relasi eager loading — Laporan beserta nama siswa

**Fungsi:** daftar laporan yang menampilkan nama & rombel siswa pelapor.
**Lokasi kode:** `app/Http/Controllers/ReportController.php` → method `index()`;
relasi `siswa()` di `app/Models/LaporanBk.php` (`belongsTo(Siswa::class, 'nis', 'nis')`)

**ORM**
```php
LaporanBk::query()
    ->with('siswa')
    ->latest('tanggal_laporan')
    ->get();
```

**SQL yang dijalankan Laravel (2 query)**
```sql
-- Query 1: ambil semua laporan
SELECT * FROM tb_laporan_bk ORDER BY tanggal_laporan DESC;

-- Query 2: ambil SEMUA siswa terkait sekaligus (nis diambil dari hasil query 1)
SELECT * FROM tb_siswa WHERE nis IN (1254125, 12500001, 12500002);
```

**SQL manual yang setara (JOIN)**
```sql
SELECT l.*, s.nama_siswa, s.rombel
FROM tb_laporan_bk l
JOIN tb_siswa s ON s.nis = l.nis
ORDER BY l.tanggal_laporan DESC;
```

**Penjelasan:** inilah **eager loading**. Tanpa `with('siswa')`, Laravel akan menjalankan 1 query siswa **untuk setiap laporan**
(21 laporan = 22 query; disebut masalah *N+1*). Dengan `with()`, berapa pun jumlah laporannya **tetap 2 query**.

---

## 9. Urutan khusus — Urutkan laporan berdasarkan status

**Fungsi:** pilihan urutan "Status (baru → selesai)" di daftar laporan.
**Lokasi kode:** scope `urutkan()` di `app/Models/LaporanBk.php`

**ORM**
```php
LaporanBk::query()->urutkan('status')->get();
```

**SQL**
```sql
SELECT *
FROM tb_laporan_bk
ORDER BY CASE status_kasus
             WHEN 'baru'     THEN 0
             WHEN 'dibaca'   THEN 1
             WHEN 'diproses' THEN 2
             ELSE 3
         END,
         tanggal_laporan DESC,
         id_laporan DESC;
```

**Penjelasan:** urutan abjad biasa akan menghasilkan baru → dibaca → diproses → selesai secara kebetulan saja.
`CASE` memberi **nomor urut sendiri** untuk tiap status sehingga urutannya pasti sesuai alur kerja.
Jika statusnya sama, laporan terbaru tampil lebih dulu.

---

## 10. Pencarian + halaman — Cari di daftar laporan

**Fungsi:** kotak pencarian di halaman Laporan: mencari kata di isi laporan, nama siswa, nama Guru BK, atau nama kategori;
hasilnya 10 per halaman.
**Lokasi kode:** `ReportController.php` → method `index()`; scope `cari()` & `urutkan()` di `app/Models/LaporanBk.php`

**ORM**
```php
LaporanBk::query()
    ->where('status_kasus', 'baru')
    ->cari('budi')
    ->urutkan('terbaru')
    ->paginate(10);
```

**SQL**
```sql
SELECT *
FROM tb_laporan_bk
WHERE status_kasus = 'baru'
  AND (
        isi_laporan LIKE '%budi%'
     OR EXISTS (SELECT * FROM tb_siswa
                WHERE tb_laporan_bk.nis = tb_siswa.nis
                  AND nama_siswa LIKE '%budi%')
     OR EXISTS (SELECT * FROM tb_guru_bk
                WHERE tb_laporan_bk.id_guru_bk = tb_guru_bk.id_guru_bk
                  AND nama_guru LIKE '%budi%')
     OR EXISTS (SELECT * FROM tb_detail_laporan
                WHERE tb_laporan_bk.id_laporan = tb_detail_laporan.id_laporan
                  AND EXISTS (SELECT * FROM tb_kategori_masalah
                              WHERE tb_detail_laporan.id_kategori = tb_kategori_masalah.id_kategori
                                AND nama_kategori LIKE '%budi%'))
  )
ORDER BY tanggal_laporan DESC, id_laporan DESC
LIMIT 10 OFFSET 0;
```

**Penjelasan:**
- `LIKE '%budi%'` = mengandung kata "budi" di posisi mana saja.
- `EXISTS (…)` = mencari lewat **tabel relasi** (siswa, Guru BK, kategori) tanpa menggandakan baris hasil.
- Kurung `( … OR … )` memastikan filter `status_kasus = 'baru'` tetap berlaku untuk semua kemungkinan.
- `paginate(10)` = `LIMIT 10 OFFSET 0` (halaman 1). Halaman 2 menjadi `OFFSET 10`, dan seterusnya.

---

## 11. Transaksi — Tambah siswa beserta akunnya

**Fungsi:** saat Guru BK menambah siswa, sistem membuat **akun login** (`users`) **dan** **data siswa** (`tb_siswa`).
Keduanya harus tersimpan bersama; jika salah satu gagal, keduanya dibatalkan.
**Lokasi kode:** `app/Services/MasterDataService.php` → method `createStudent()` (memakai `DB::transaction`)

**ORM**
```php
DB::transaction(function () use ($data) {
    $user = User::create([
        'name' => $data['nama_siswa'], 'email' => $data['email'],
        'password' => $data['password'], 'role' => Role::Siswa,
    ]);

    return Siswa::create([
        'nis' => $data['nis'], 'user_id' => $user->id,
        'nama_siswa' => $data['nama_siswa'], 'rombel' => $data['rombel'],
        'password' => $user->password,
    ]);
});
```

**SQL**
```sql
START TRANSACTION;

-- Langkah 1: buat akun login
INSERT INTO users (name, email, password, role, created_at, updated_at)
VALUES ('Contoh Siswa', 'contoh@smkwikrama.sch.id', '<hash-bcrypt>', 'siswa', NOW(), NOW());

-- Langkah 2: buat data siswa yang terhubung ke akun tadi
INSERT INTO tb_siswa (nis, user_id, nama_siswa, rombel, password)
VALUES (12599999, LAST_INSERT_ID(), 'Contoh Siswa', 'XII PPLG 3', '<hash-bcrypt>');

COMMIT;      -- kedua langkah berhasil → simpan permanen
-- ROLLBACK; -- jika salah satu langkah gagal → batalkan semuanya
```

**Penjelasan:**
- `START TRANSACTION` memulai "paket" perubahan.
- `LAST_INSERT_ID()` mengambil `id` akun yang baru dibuat (di ORM: `$user->id`).
- `COMMIT` menyimpan semuanya; `ROLLBACK` membatalkan semuanya. Laravel melakukan `ROLLBACK` otomatis bila terjadi error,
  sehingga tidak pernah ada akun tanpa data siswa (atau sebaliknya).
- Kata sandi tidak pernah disimpan sebagai teks biasa; Laravel menyimpannya dalam bentuk *hash* bcrypt.

---

## Ringkasan padanan ORM → SQL

| ORM (Eloquent) | SQL |
|---|---|
| `Model::create([...])` | `INSERT INTO … VALUES …` |
| `$model->update([...])` | `UPDATE … SET … WHERE id = …` |
| `$model->delete()` | `DELETE FROM … WHERE id = …` |
| `->where('kolom', nilai)` | `WHERE kolom = nilai` |
| `->whereIn('kolom', [...])` | `WHERE kolom IN (...)` |
| `->orderBy('kolom')` / `->latest('kolom')` | `ORDER BY kolom ASC` / `ORDER BY kolom DESC` |
| `->count()` | `SELECT COUNT(*)` |
| `->withCount('relasi')` | subquery `(SELECT COUNT(*) …) AS relasi_count` |
| `->with('relasi')` | query kedua `WHERE … IN (...)` (setara `JOIN`) |
| `->whereHas('relasi', …)` | `WHERE EXISTS (SELECT … )` |
| `->paginate(10)` | `LIMIT 10 OFFSET …` |
| `DB::transaction(fn)` | `START TRANSACTION … COMMIT / ROLLBACK` |
