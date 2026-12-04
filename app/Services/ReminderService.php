<?php

namespace App\Services;

use App\Enums\StatusKonsultasi;
use App\Models\GuruBk;
use App\Models\HasilKonsultasi;
use App\Models\Konsultasi;
use App\Models\Rujukan;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Notifications\PengingatNotification;

/**
 * Pengingat harian (dijalankan scheduler lewat perintah `bk:kirim-pengingat`).
 * Setiap pengingat membawa kunci unik sehingga menjalankan perintah berulang kali tidak menggandakan notifikasi.
 */
/**
 * Mendefinisikan ReminderService beserta aturan dan perilakunya.
 */
class ReminderService
{
    /**
     * Mengirim semua jenis pengingat dan mengembalikan jumlah yang terkirim per jenis.
     *
     * @return array{konsultasi: int, tindak_lanjut: int, terlambat: int, evaluasi: int, rujukan: int}
     */
    /**
     * Menjalankan proses send all.
     */
    public function sendAll(): array
    {
        return [
            'konsultasi' => $this->consultationsTomorrow(),
            'tindak_lanjut' => $this->followUpsDueTomorrow(),
            'terlambat' => $this->overdueFollowUpSummaries(),
            'evaluasi' => $this->evaluationsTomorrow(),
            'rujukan' => $this->referralsDueTomorrow(),
        ];
    }

    /** Surat panggilan yang pertemuannya besok tetapi belum diserahkan ke orang tua: ke Pembimbing Siswa penerima. */
    private function referralsDueTomorrow(): int
    {
        $sent = 0;

        Rujukan::query()
            ->belumDiserahkan()
            ->whereDate('tanggal_panggilan', now()->addDay()->toDateString())
            ->with(['laporan.siswa', 'surat.siswa', 'pembimbing.user'])
            ->each(function (Rujukan $referral) use (&$sent): void {
                $sent += (int) $this->remind($referral->pembimbing?->user, new PengingatNotification(
                    'Surat panggilan besok belum diserahkan',
                    ($referral->siswaDipanggil()?->nama_siswa ?? 'Siswa').' · pertemuan orang tua '
                        .$referral->tanggal_panggilan->translatedFormat('l, j M · H.i'),
                    route('referrals.index', absolute: false).'#rujukan-'.$referral->id_rujukan,
                    'rujukan-h1-'.$referral->id_rujukan,
                    'mail',
                ));
            });

        return $sent;
    }

    /**
     * Sesi konsultasi yang sudah diterima dan dijadwalkan besok: ke siswa dan Guru BK.
     * Kunci pengingat memuat jadwalnya, jadi sesi yang dijadwalkan ulang tetap diingatkan lagi untuk jadwal barunya.
     */
    private function consultationsTomorrow(): int
    {
        $sent = 0;

        Konsultasi::query()
            ->berstatus(StatusKonsultasi::Berlangsung)
            ->jadwalPada(now()->addDay())
            ->with(['siswa.user', 'guruBk.user'])
            ->each(function (Konsultasi $consultation) use (&$sent): void {
                $time = $consultation->jadwal_konsultasi->translatedFormat('l, j M · H.i');
                $url = route('consultations.index', ['tanggal' => $consultation->jadwal_konsultasi->toDateString()], absolute: false);

                $sent += (int) $this->remind($consultation->siswa?->user, new PengingatNotification(
                    'Besok kamu ada sesi konsultasi',
                    $consultation->topik_konsultasi.' bersama '.($consultation->guruBk?->nama_guru ?? 'Guru BK').' · '.$time,
                    route('consultations.index', absolute: false),
                    'konsultasi-h1-siswa-'.$consultation->id_konsultasi.'-'.$consultation->jadwal_konsultasi->format('YmdHi'),
                    'calendar',
                ));

                $sent += (int) $this->remind($consultation->guruBk?->user, new PengingatNotification(
                    'Sesi konsultasi besok',
                    ($consultation->siswa?->nama_siswa ?? 'Siswa').' · '.$consultation->topik_konsultasi.' · '.$time,
                    $url,
                    'konsultasi-h1-guru-'.$consultation->id_konsultasi.'-'.$consultation->jadwal_konsultasi->format('YmdHi'),
                    'calendar',
                ));
            });

        return $sent;
    }

    /** Tindak lanjut yang dijadwalkan besok dan belum ada hasilnya: ke Guru BK penanggung jawab. */
    private function followUpsDueTomorrow(): int
    {
        $sent = 0;

        TindakLanjut::query()
            ->whereNull('hasil_tindak_lanjut')
            ->whereDate('tanggal_tindak_lanjut', now()->addDay()->toDateString())
            ->with(['laporan.siswa', 'laporan.guruBk.user'])
            ->each(function (TindakLanjut $followUp) use (&$sent): void {
                $sent += (int) $this->remind($followUp->laporan?->guruBk?->user, new PengingatNotification(
                    'Tindak lanjut besok',
                    $followUp->laporan->kode().' · '.($followUp->laporan->siswa?->nama_siswa ?? 'Siswa').' · '.str($followUp->bentuk_tindakan)->limit(60),
                    route('reports.followups.index', $followUp->laporan, absolute: false),
                    'tindak-lanjut-h1-'.$followUp->id_tindak_lanjut,
                    'clipboard',
                ));
            });

        return $sent;
    }

    /** Satu ringkasan per hari untuk setiap Guru BK yang memiliki tindak lanjut terlambat. */
    private function overdueFollowUpSummaries(): int
    {
        $sent = 0;
        $today = now()->toDateString();

        GuruBk::query()->with('user')->each(function (GuruBk $teacher) use (&$sent, $today): void {
            $overdue = TindakLanjut::query()->untukGuru($teacher->id_guru_bk)->terlambat()->count();

            if ($overdue === 0) {
                return;
            }

            $sent += (int) $this->remind($teacher->user, new PengingatNotification(
                $overdue.' tindak lanjut terlambat',
                'Tanggalnya sudah lewat tetapi hasilnya belum dicatat. Buka agenda untuk memperbaruinya.',
                route('followups.agenda', ['tab' => 'terlambat'], absolute: false),
                'tindak-lanjut-terlambat-'.$teacher->id_guru_bk.'-'.$today,
                'alert',
            ));
        });

        return $sent;
    }

    /** Hasil konsultasi yang jadwal evaluasinya besok: ke Guru BK. */
    private function evaluationsTomorrow(): int
    {
        $sent = 0;

        HasilKonsultasi::query()
            ->whereDate('tanggal_evaluasi', now()->addDay()->toDateString())
            ->with(['konsultasi.siswa', 'konsultasi.guruBk.user'])
            ->each(function (HasilKonsultasi $result) use (&$sent): void {
                $consultation = $result->konsultasi;

                $sent += (int) $this->remind($consultation?->guruBk?->user, new PengingatNotification(
                    'Evaluasi konsultasi besok',
                    ($consultation?->siswa?->nama_siswa ?? 'Siswa').' · '.$consultation?->topik_konsultasi,
                    route('consultations.result', $consultation, absolute: false),
                    'evaluasi-h1-'.$result->id_hasil,
                    'check-circle',
                ));
            });

        return $sent;
    }

    /** Mengirim pengingat bila penerima ada dan pengingat dengan kunci yang sama belum pernah dikirim. */
    private function remind(?User $user, PengingatNotification $notification): bool
    {
        if ($user === null) {
            return false;
        }

        $alreadySent = $user->notifications()
            ->where('type', PengingatNotification::class)
            ->where('data->kunci', $notification->reminderKey)
            ->exists();

        if ($alreadySent) {
            return false;
        }

        $user->notify($notification);

        return true;
    }
}
