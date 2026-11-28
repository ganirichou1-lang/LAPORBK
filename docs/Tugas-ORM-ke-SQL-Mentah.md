# Konversi ORM Laravel ke Query SQL Mentah — Ruang BK

**Nama / Rombel:** Richou Alberto Gani / PPLG XI-3

> Semua query mentah di bawah memakai **parameter binding (`?`)** dan sudah dijalankan di database proyek ini (MySQL `db_LAPORBK`).
> Hasilnya dibandingkan baris per baris dengan hasil ORM dan dinyatakan **sama**.

---

## Proses 1: ORM tanpa relasi

**Fungsi:** daftar Guru BK di dashboard siswa. Guru yang sedang online tampil paling atas, lalu diurutkan berdasarkan nama.
**Lokasi file dan method:** `app/Services/DashboardService.php` → method `forStudent()` (kunci `teachers`);
scope `onlineDulu()` ada di `app/Models/GuruBk.php`

**Kode ORM**
```php
// DashboardService.php — forStudent()
'teachers' => GuruBk::query()
    ->onlineDulu()
    ->orderBy('nama_guru')
    ->get(),

// GuruBk.php — scopeOnlineDulu()
return $query->orderByRaw(
    "CASE WHEN status_online = 'online' AND terakhir_aktif >= ? THEN 0 ELSE 1 END",
    [now()->subSeconds(PresenceService::WINDOW_SECONDS)->toDateTimeString()],
);
```

**Query SQL mentah**
```sql
SELECT id_guru_bk, nama_guru, status_online, terakhir_aktif, user_id
FROM tb_guru_bk
ORDER BY CASE WHEN status_online = ? AND terakhir_aktif >= ? THEN 0 ELSE 1 END,
         nama_guru ASC;
```

**Implementasi di Laravel**
```php
$teachers = DB::select(
    'SELECT id_guru_bk, nama_guru, status_online, terakhir_aktif, user_id
     FROM tb_guru_bk
     ORDER BY CASE WHEN status_online = ? AND terakhir_aktif >= ? THEN 0 ELSE 1 END,
              nama_guru ASC',
    ['online', now()->subSeconds(120)->toDateTimeString()]
);
```

**Penjelasan:** query hanya membaca satu tabel (`tb_guru_bk`). `CASE` di `ORDER BY` memberi nilai 0 untuk guru yang online (aktif dalam 120 detik terakhir) dan 1 untuk yang lain, sehingga guru online tampil lebih dulu. Status `'online'` dan batas waktunya dikirim sebagai parameter `?`.

---

## Proses 2: ORM dengan relasi

**Fungsi:** antrean pengajuan konsultasi berstatus **menunggu** milik Guru BK yang login, beserta nama dan rombel siswanya (halaman *Atur jadwal*).
**Lokasi file dan method:** `app/Http/Controllers/ConsultationController.php` → method `teacherSchedule()` (variabel `$pending`);
relasi `siswa()` di `app/Models/Konsultasi.php` (`belongsTo(Siswa::class, 'nis', 'nis')`)

**Kode ORM**
```php
$pending = Konsultasi::query()
    ->untukGuru($teacherId)->berstatus(StatusKonsultasi::Menunggu)
    ->with('siswa')->orderBy('jadwal_konsultasi')->orderBy('tanggal_pengajuan')->get();
```

**Query SQL mentah**
```sql
SELECT tb_konsultasi.id_konsultasi, tb_konsultasi.topik_konsultasi,
       tb_konsultasi.jadwal_konsultasi, tb_konsultasi.tanggal_pengajuan, tb_konsultasi.metode,
       tb_siswa.nama_siswa, tb_siswa.rombel
FROM tb_konsultasi
INNER JOIN tb_siswa ON tb_siswa.nis = tb_konsultasi.nis
WHERE tb_konsultasi.id_guru_bk = ?
  AND tb_konsultasi.status_konsultasi IN (?)
ORDER BY tb_konsultasi.jadwal_konsultasi ASC, tb_konsultasi.tanggal_pengajuan ASC;
```

**Implementasi di Laravel**
```php
$pending = DB::select(
    'SELECT tb_konsultasi.id_konsultasi, tb_konsultasi.topik_konsultasi,
            tb_konsultasi.jadwal_konsultasi, tb_konsultasi.tanggal_pengajuan, tb_konsultasi.metode,
            tb_siswa.nama_siswa, tb_siswa.rombel
     FROM tb_konsultasi
     INNER JOIN tb_siswa ON tb_siswa.nis = tb_konsultasi.nis
     WHERE tb_konsultasi.id_guru_bk = ?
       AND tb_konsultasi.status_konsultasi IN (?)
     ORDER BY tb_konsultasi.jadwal_konsultasi ASC, tb_konsultasi.tanggal_pengajuan ASC',
    [$teacherId, 'menunggu']
);
```

**Penjelasan (jenis JOIN dan kolom penghubung):** query ini memakai **INNER JOIN** antara `tb_konsultasi` dan `tb_siswa`, dihubungkan lewat kolom **`nis`** (`tb_siswa.nis = tb_konsultasi.nis`). `with('siswa')` menjalankan dua query terpisah, sedangkan versi mentah cukup satu query. Kolom `nis` bersifat NOT NULL, jadi setiap konsultasi pasti punya siswa dan hasil INNER JOIN sama dengan ORM.

---

## Proses 3: ORM dengan relasi

**Fungsi:** data laporan BK milik Guru BK yang login, beserta nama dan rombel siswa serta nama Guru BK, untuk ekspor PDF.
**Lokasi file dan method:** `app/Http/Controllers/ReportController.php` → method `exportPdf()`;
relasi `siswa()` dan `guruBk()` di `app/Models/LaporanBk.php` (`belongsTo`)

**Kode ORM**
```php
$reports = LaporanBk::query()
    ->untukGuru($user->guruBk?->id_guru_bk)
    ->with(['siswa', 'guruBk', 'detail.kategori', 'tindakLanjut'])
    ->latest('tanggal_laporan')
    ->get();
```
*(Yang dikonversi adalah bagian utama beserta relasi `siswa` dan `guruBk`. Relasi `detail.kategori` dan `tindakLanjut` bertipe hasMany, jadi tetap diambil dengan query terpisah agar baris laporan tidak tergandakan.)*

**Query SQL mentah**
```sql
SELECT tb_laporan_bk.id_laporan, tb_laporan_bk.tanggal_laporan, tb_laporan_bk.isi_laporan,
       tb_laporan_bk.status_kasus, tb_siswa.nama_siswa, tb_siswa.rombel, tb_guru_bk.nama_guru
FROM tb_laporan_bk
INNER JOIN tb_siswa   ON tb_siswa.nis = tb_laporan_bk.nis
INNER JOIN tb_guru_bk ON tb_guru_bk.id_guru_bk = tb_laporan_bk.id_guru_bk
WHERE tb_laporan_bk.id_guru_bk = ?
ORDER BY tb_laporan_bk.tanggal_laporan DESC;
```

**Implementasi di Laravel**
```php
$reports = DB::select(
    'SELECT tb_laporan_bk.id_laporan, tb_laporan_bk.tanggal_laporan, tb_laporan_bk.isi_laporan,
            tb_laporan_bk.status_kasus, tb_siswa.nama_siswa, tb_siswa.rombel, tb_guru_bk.nama_guru
     FROM tb_laporan_bk
     INNER JOIN tb_siswa   ON tb_siswa.nis = tb_laporan_bk.nis
     INNER JOIN tb_guru_bk ON tb_guru_bk.id_guru_bk = tb_laporan_bk.id_guru_bk
     WHERE tb_laporan_bk.id_guru_bk = ?
     ORDER BY tb_laporan_bk.tanggal_laporan DESC',
    [$user->guruBk?->id_guru_bk]
);
```

**Penjelasan (jenis JOIN dan kolom penghubung):** query ini memakai dua **INNER JOIN** pada tiga tabel. `tb_laporan_bk` dihubungkan ke `tb_siswa` lewat kolom **`nis`** dan ke `tb_guru_bk` lewat kolom **`id_guru_bk`**. `latest('tanggal_laporan')` menjadi `ORDER BY tanggal_laporan DESC`.

---

## Proses 4: ORM dengan database transaction dan trigger

**Fungsi:** Guru BK menambahkan tindak lanjut pada sebuah laporan. Laporan yang masih berstatus **baru** otomatis berubah menjadi **diproses**.
**Lokasi file dan method:** `app/Services/CaseService.php` → method `addFollowUp()` (beserta `advanceStatusIfNew()`);
trigger dibuat di `database/migrations/2026_11_25_083409_create_category_activity_trigger.php`

**Kode ORM**
```php
$followUp = DB::transaction(function () use ($report, $data): TindakLanjut {
    $followUp = $report->tindakLanjut()->create([
        'tanggal_tindak_lanjut' => $data['tanggal_tindak_lanjut'],
        'bentuk_tindakan' => trim($data['bentuk_tindakan']),
        'hasil_tindak_lanjut' => filled($data['hasil_tindak_lanjut'] ?? null) ? trim($data['hasil_tindak_lanjut']) : null,
    ]);

    $this->advanceStatusIfNew($report); // baru → diproses

    return $followUp;
});
```

**Query SQL mentah**
```sql
START TRANSACTION;

-- 1. Simpan tindak lanjut (memicu trigger trg_tindak_lanjut_update_status)
INSERT INTO tb_tindak_lanjut (id_laporan, tanggal_tindak_lanjut, bentuk_tindakan, hasil_tindak_lanjut)
VALUES (?, ?, ?, ?);

-- 2. Ubah status laporan baru → diproses (memicu trigger trg_laporan_status_activity)
UPDATE tb_laporan_bk
SET status_kasus = ?
WHERE id_laporan = ? AND status_kasus = ?;

COMMIT;      -- dijalankan jika langkah 1 dan 2 berhasil
ROLLBACK;    -- dijalankan jika salah satu langkah gagal: semua perubahan dibatalkan
```

**Trigger yang terlibat**
```sql
DELIMITER $$

CREATE TRIGGER trg_tindak_lanjut_update_status
AFTER INSERT ON tb_tindak_lanjut
FOR EACH ROW
BEGIN
    UPDATE tb_laporan_bk
    SET status_kasus = 'diproses'
    WHERE id_laporan = NEW.id_laporan
      AND status_kasus = 'baru';
END$$

CREATE TRIGGER trg_laporan_status_activity
AFTER UPDATE ON tb_laporan_bk
FOR EACH ROW
BEGIN
    INSERT INTO tb_activity_log (table_name, record_id, action, old_value, new_value, created_at, updated_at)
    VALUES ('tb_laporan_bk', CAST(NEW.id_laporan AS CHAR), 'UPDATE',
            OLD.status_kasus, NEW.status_kasus, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);
END$$

DELIMITER ;
```

**Implementasi di Laravel**
```php
DB::beginTransaction();                       // START TRANSACTION
try {
    DB::insert(
        'INSERT INTO tb_tindak_lanjut (id_laporan, tanggal_tindak_lanjut, bentuk_tindakan, hasil_tindak_lanjut)
         VALUES (?, ?, ?, ?)',
        [$report->id_laporan, $data['tanggal_tindak_lanjut'], trim($data['bentuk_tindakan']), $data['hasil_tindak_lanjut'] ?? null]
    );

    DB::update(
        'UPDATE tb_laporan_bk SET status_kasus = ? WHERE id_laporan = ? AND status_kasus = ?',
        ['diproses', $report->id_laporan, 'baru']
    );

    DB::commit();                             // COMMIT
} catch (\Throwable $e) {
    DB::rollBack();                           // ROLLBACK
    throw $e;
}
```

**Penjelasan (urutan operasi dalam transaction / trigger yang terlibat):** ada dua operasi yang harus berhasil bersama-sama: **INSERT tindak lanjut** dan **UPDATE status laporan**. Kalau salah satu gagal, `ROLLBACK` membatalkan keduanya, sehingga tidak ada tindak lanjut yang tersimpan tanpa perubahan status (dan sebaliknya). Saat INSERT dijalankan, trigger `trg_tindak_lanjut_update_status` langsung mengubah status `baru` menjadi `diproses`. Setiap perubahan status lalu dicatat oleh trigger `trg_laporan_status_activity` ke `tb_activity_log`. UPDATE pada langkah 2 berfungsi sebagai pengaman dan tidak mengubah apa pun jika trigger sudah mengubah statusnya.
*(Uji coba: di dalam transaksi status berubah menjadi `diproses` dan log bertambah 1. Setelah `ROLLBACK`, status kembali `baru` dan tidak ada data baru yang tersimpan.)*

---

## Proses 5: ORM agregasi atau operasi kompleks

**Fungsi:** grafik "jumlah laporan per kategori masalah" di dashboard Guru BK. Hanya kategori yang pernah dipakai yang ditampilkan, diurutkan dari yang terbanyak.
**Lokasi file dan method:** `app/Services/DashboardService.php` → method `reportsPerCategory()`

**Kode ORM**
```php
$categories = KategoriMasalah::query()
    ->withCount(['detailLaporan as total' => fn ($query) => $query
        ->whereHas('laporan', fn ($laporan) => $laporan->untukGuru($teacherId))])
    ->orderByDesc('total')
    ->orderBy('nama_kategori')
    ->get()
    ->filter(fn (KategoriMasalah $category) => $category->total > 0)
    ->values();
```

**Query SQL mentah**
```sql
SELECT tb_kategori_masalah.id_kategori,
       tb_kategori_masalah.nama_kategori,
       COUNT(tb_detail_laporan.id_detail_laporan) AS total
FROM tb_kategori_masalah
INNER JOIN tb_detail_laporan ON tb_detail_laporan.id_kategori = tb_kategori_masalah.id_kategori
INNER JOIN tb_laporan_bk     ON tb_laporan_bk.id_laporan     = tb_detail_laporan.id_laporan
WHERE tb_laporan_bk.id_guru_bk = ?
GROUP BY tb_kategori_masalah.id_kategori, tb_kategori_masalah.nama_kategori
HAVING COUNT(tb_detail_laporan.id_detail_laporan) > ?
ORDER BY total DESC, tb_kategori_masalah.nama_kategori ASC;
```

**Implementasi di Laravel**
```php
$categories = DB::select(
    'SELECT tb_kategori_masalah.id_kategori,
            tb_kategori_masalah.nama_kategori,
            COUNT(tb_detail_laporan.id_detail_laporan) AS total
     FROM tb_kategori_masalah
     INNER JOIN tb_detail_laporan ON tb_detail_laporan.id_kategori = tb_kategori_masalah.id_kategori
     INNER JOIN tb_laporan_bk     ON tb_laporan_bk.id_laporan     = tb_detail_laporan.id_laporan
     WHERE tb_laporan_bk.id_guru_bk = ?
     GROUP BY tb_kategori_masalah.id_kategori, tb_kategori_masalah.nama_kategori
     HAVING COUNT(tb_detail_laporan.id_detail_laporan) > ?
     ORDER BY total DESC, tb_kategori_masalah.nama_kategori ASC',
    [$teacherId, 0]
);
```

**Penjelasan (fungsi agregat dan kolom GROUP BY / HAVING yang dipakai):** fungsi agregat **`COUNT(id_detail_laporan)`** menghitung jumlah laporan per kategori, dengan **`GROUP BY id_kategori, nama_kategori`**. ORM menyaring kategori yang `total > 0` di PHP (`->filter()`). Versi mentah melakukannya langsung di database dengan **`HAVING COUNT(...) > ?`**, sehingga kategori yang tidak dipakai tidak ikut terambil.
