# Ruang BK — SMK Wikrama Bogor

Aplikasi layanan Bimbingan dan Konseling berbasis Laravel 13: pengajuan konsultasi dengan jadwal, chat privat, hasil konsultasi, laporan pribadi, serta pengelolaan kasus dan linimasa tindak lanjut oleh Guru BK. Tampilan mengikuti desain Figma (mobile-first dengan bilah navigasi bawah, otomatis menjadi sidebar di desktop).

## Fitur

**Siswa**: Beranda · ajukan konsultasi (kalender + slot jam kosong, online/tatap muka) · status jadwal · ruang chat · hasil konsultasi (unduh catatan) · laporan pribadi · linimasa tindak lanjut · profil & ubah kata sandi.

**Guru BK**: dashboard "Ruang guru" (status siap mendampingi, statistik, antrean) · Atur jadwal (terima / ubah waktu / batalkan) · detail kasus (status, kategori, catatan) · linimasa tindak lanjut (tambah tindakan, catat hasil) · tulis hasil konsultasi & selesaikan sesi · inbox pesan.

**Umum**: login tunggal (peran dikenali otomatis) · pendaftaran khusus siswa · lupa/atur ulang kata sandi · landing page.

## Arsitektur

| Lapisan | Isi |
|---|---|
| **Model** (`app/Models`) | Eloquent + relasi, *query scope* (`milikSiswa`, `untukGuru`, `aktif`, `jadwalPada`), helper domain (`kode()`, `rentangJam()`, `langkah()`) |
| **Enum** (`app/Enums`, `app/Contracts`) | `Role`, `StatusKonsultasi`, `StatusKasus`, `MetodeKonsultasi`, `StatusOnline`, `StatusTindakLanjut`; yang tampil sebagai lencana mengimplementasikan `Badgeable` |
| **Controller** (`app/Http/Controllers`) | Tipis: validasi (Form Request) → otorisasi (Policy) → service → view |
| **Form Request** (`app/Http/Requests/*`) | Seluruh input tervalidasi dengan pesan bahasa Indonesia |
| **Service** (`app/Services`) | `CounselingService`, `ScheduleService`, `CaseService`, `DashboardService`, `InboxService`, `ProfileService`, `StudentRegistrationService` |
| **Policy** (`app/Policies`) | `KonsultasiPolicy`, `LaporanBkPolicy` — siswa hanya data miliknya, Guru BK hanya yang ditugaskan |
| **Middleware** | `role:` (pembatasan peran), `profile` (akun harus tertaut ke data siswa/Guru BK), `SecurityHeaders`; rate limit `login` & `messages` |
| **View Composer** | `NavigationComposer` menyuplai menu & jumlah pesan belum dibaca |
| **View** | Komponen Blade (`x-layouts.app`, `x-icon`, `x-badge`, `x-avatar`, …) + Tailwind v4 dengan token desain Figma |

## Migration

Migration lama **tidak diubah**. Ditambahkan (hanya bersifat aditif):

- `add_tanggal_evaluasi_to_tb_hasil_konsultasi_table` — tanggal evaluasi pada hasil konsultasi
- `create_password_reset_tokens_table` — untuk fitur lupa kata sandi
- `add_indexes_for_scheduling_and_chat` — indeks untuk jadwal, chat, dan daftar kasus

Aturan jadwal ada di `config/bk.php` (jam slot, hari kerja, durasi, rentang pemesanan).

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # bila memakai SQLite
php artisan migrate
npm install && npm run build          # atau: npm run dev
php artisan serve
```

Akun Guru BK dibuat lewat seeder (isi `BK_TEACHER_NAME`, `BK_TEACHER_EMAIL`, `BK_TEACHER_PASSWORD` di `.env`, lalu `php artisan db:seed`).

> Kategori masalah kini mengikuti Figma: Akademik, Kecemasan, Pribadi, Sosial, Keluarga, Karier. Pada database yang sudah berisi kategori lama, jalankan `php artisan migrate:fresh --seed` (data pengembangan) atau ubah isi `tb_kategori_masalah` secara manual.

### Data contoh untuk melihat tampilan (hanya lokal)

```bash
php artisan db:seed --class=DemoSeeder
```

Akun: `zuri@smkwikrama.test` (Guru BK), `pembimbing@smkwikrama.test` (Pembimbing Siswa Rayon Cicurug 1), `richou@smkwikrama.test`, `nandio@smkwikrama.test`, `iqbal@smkwikrama.test` (siswa) — kata sandi `password`. Seeder ini menolak berjalan di `production`.

### Lupa kata sandi

Email atur ulang dikirim lewat mailer Laravel. Default `.env.example` memakai `MAIL_MAILER=log` (tautan tertulis di `storage/logs/laravel.log`). Untuk produksi, isi pengaturan SMTP sekolah.

## Pengujian

```bash
php artisan test
```

Mencakup autentikasi, alur konsultasi & jadwal (bentrok slot, akhir pekan), otorisasi antarsiswa, hasil konsultasi & unduhan, kasus & linimasa tindak lanjut, atur ulang kata sandi, dan render semua halaman utama untuk kedua peran.
