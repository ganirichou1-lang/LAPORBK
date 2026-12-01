<?php

namespace Database\Seeders;

use App\Enums\MetodeKonsultasi;
use App\Enums\StatusKasus;
use App\Enums\StatusKonsultasi;
use App\Enums\StatusOnline;
use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\KategoriMasalah;
use App\Models\Konsultasi;
use App\Models\LaporanBk;
use App\Models\Pembimbing;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data contoh yang meniru desain Figma. HANYA untuk pengembangan lokal:
 *   php artisan db:seed --class=DemoSeeder
 * Semua akun demo memakai kata sandi "password".
 */
/**
 * Mendefinisikan DemoSeeder beserta aturan dan perilakunya.
 */
class DemoSeeder extends Seeder
{
    /** Mengisi data demo (dilarang di production). */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $this->call(KategoriMasalahSeeder::class);

        DB::transaction(function (): void {
            $teacher = $this->teacher();
            $mentor = $this->mentor();
            $richou = $this->student(12571334, 'Richou Alberto Gani', 'XI PPLG 3', 'richou@smkwikrama.test', $mentor);
            $nandio = $this->student(12571335, 'Nandio Pratama', 'X PPLG 1', 'nandio@smkwikrama.test', $mentor);
            $iqbal = $this->student(12571336, 'Iqbal Ramadhan', 'XII PPLG 2', 'iqbal@smkwikrama.test', $mentor);

            $this->consultations($teacher, $richou, $nandio);
            $this->reports($teacher, $richou, $nandio, $iqbal);
        });
    }

    /** Akun & profil Guru BK demo. */
    private function teacher(): GuruBk
    {
        $user = User::updateOrCreate(
            ['email' => 'zuri@smkwikrama.test'],
            ['name' => 'Bu Zuri', 'password' => 'password', 'role' => 'guru_bk'],
        );

        return GuruBk::updateOrCreate(
            ['user_id' => $user->id],
            ['nama_guru' => 'Bu Zuri', 'status_online' => StatusOnline::Online],
        );
    }

    /** Akun & profil Pembimbing Siswa (pembimbing rayon) dari PembimbingSeeder. */
    private function mentor(): Pembimbing
    {
        return (new PembimbingSeeder)->seedAccount();
    }

    /** Akun & data satu siswa demo (sekaligus ditempatkan di rayon Pembimbing Siswa demo). */
    private function student(int $nis, string $name, string $rombel, string $email, Pembimbing $mentor): Siswa
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'role' => 'siswa'],
        );

        return Siswa::updateOrCreate(
            ['nis' => $nis],
            [
                'user_id' => $user->id, 'nama_siswa' => $name, 'rombel' => $rombel, 'password' => $user->password,
                'id_pembimbing' => $mentor->id_pembimbing, 'rayon' => $mentor->rayon,
            ],
        );
    }

    /** Contoh konsultasi, hasil, dan percakapan. */
    private function consultations(GuruBk $teacher, Siswa $richou, Siswa $nandio): void
    {
        $today = now()->startOfDay();

        $make = fn (Siswa $s, string $topic, StatusKonsultasi $status, $at, MetodeKonsultasi $metode = MetodeKonsultasi::Online) => Konsultasi::firstOrCreate(
            ['nis' => $s->nis, 'topik_konsultasi' => $topic],
            [
                'id_guru_bk' => $teacher->id_guru_bk,
                'tanggal_pengajuan' => now()->subDays(2),
                'jadwal_konsultasi' => $at,
                'status_konsultasi' => $status,
                'metode' => $metode,
            ],
        );

        $ongoing = $make($richou, 'Bullying', StatusKonsultasi::Berlangsung, $today->copy()->setTime(10, 0));
        $make($richou, 'Mengelola cemas ujian', StatusKonsultasi::Menunggu, $today->copy()->addDay()->setTime(9, 0), MetodeKonsultasi::TatapMuka);
        $make($nandio, 'Kesulitan beradaptasi dengan kelompok belajar', StatusKonsultasi::Menunggu, $today->copy()->addDays(2)->setTime(11, 0));
        $make($richou, 'Adaptasi kegiatan sekolah', StatusKonsultasi::Dibatalkan, $today->copy()->subDays(5)->setTime(13, 0), MetodeKonsultasi::TatapMuka);

        $done = $make($richou, 'Mengatur waktu belajar', StatusKonsultasi::Selesai, $today->copy()->subDays(7)->setTime(11, 0));
        HasilKonsultasi::firstOrCreate(['id_konsultasi' => $done->id_konsultasi], [
            'rangkuman_masalah' => 'Raka merasa cemas menjelang ujian karena khawatir nilainya menurun. Kecemasan memengaruhi waktu tidur dan konsentrasi saat belajar.',
            'saran_solusi' => "Susun 2 target belajar kecil setiap hari\nLatihan napas 4-4-6 saat mulai cemas\nJauhkan gawai 30 menit sebelum tidur",
            'tanggal_selesai' => now()->subDays(7),
            'tanggal_evaluasi' => now()->addDays(7)->toDateString(),
        ]);

        if ($ongoing->pesan()->doesntExist()) {
            $messages = [
                ['guru_bk', 'Halo, terima kasih sudah hadir. Apa yang paling mengganggu pikiranmu belakangan ini?'],
                ['siswa', 'Saya takut nilai saya turun, Bu. Akhir-akhir ini jadi susah tidur.'],
                ['guru_bk', 'Wajar merasa cemas. Kita coba atur target kecil dan latihan napas dulu, ya.'],
                ['siswa', 'Baik, Bu. Saya ingin mulai mengatur jadwal belajar dulu.'],
            ];

            foreach ($messages as $i => [$sender, $text]) {
                $ongoing->pesan()->create([
                    'pengirim' => $sender,
                    'isi_pesan' => $text,
                    'waktu_kirim' => now()->subMinutes(30 - $i * 5),
                    'is_read' => $sender === 'siswa' || $i < 2,
                ]);
            }
        }
    }

    /** Contoh laporan beserta kategori & tindak lanjut. */
    private function reports(GuruBk $teacher, Siswa $richou, Siswa $nandio, Siswa $iqbal): void
    {
        $category = fn (string $name) => KategoriMasalah::where('nama_kategori', $name)->value('id_kategori');

        $make = function (Siswa $s, string $text, StatusKasus $status, array $categories, ?string $note = null) use ($teacher): LaporanBk {
            $report = LaporanBk::firstOrCreate(
                ['nis' => $s->nis, 'isi_laporan' => $text],
                ['id_guru_bk' => $teacher->id_guru_bk, 'tanggal_laporan' => now()->subDays(2), 'status_kasus' => $status],
            );

            if ($report->detail()->doesntExist()) {
                foreach ($categories as $id) {
                    $report->detail()->create(['id_kategori' => $id, 'catatan_spesifik' => $note]);
                }
            }

            return $report;
        };

        $case = $make(
            $richou,
            'Cemas menjelang ujian, sulit tidur dan kurang fokus belajar.',
            StatusKasus::Diproses,
            [$category('Akademik'), $category('Kecemasan')],
            'Kecemasan meningkat saat membahas target nilai. Fokus pada regulasi emosi, rutinitas tidur, dan target belajar bertahap.',
        );

        $make($nandio, 'Kesulitan beradaptasi dengan kelompok belajar di kelas.', StatusKasus::Baru, [$category('Sosial')]);
        $make($iqbal, 'Kesulitan membagi waktu antara organisasi dan belajar.', StatusKasus::Selesai, [$category('Akademik')]);

        if ($case->tindakLanjut()->doesntExist()) {
            $case->tindakLanjut()->createMany([
                ['tanggal_tindak_lanjut' => now()->subDays(13), 'bentuk_tindakan' => 'Konseling individual', 'hasil_tindak_lanjut' => 'Raka mengenali pemicu cemasnya dan bersedia mencoba latihan napas.'],
                ['tanggal_tindak_lanjut' => now()->subDays(8), 'bentuk_tindakan' => 'Pemantauan kebiasaan', 'hasil_tindak_lanjut' => 'Lebih fokus belajar, waktu tidur mulai teratur.'],
                ['tanggal_tindak_lanjut' => now()->addDays(7), 'bentuk_tindakan' => 'Evaluasi perkembangan', 'hasil_tindak_lanjut' => null],
            ]);
        }
    }
}
