<?php

namespace App\Services;

use App\Enums\StatusRujukan;
use App\Models\Pembimbing;
use App\Models\Rujukan;
use App\Models\SuratPanggilan;

/**
 * Alur surat panggilan orang tua lewat Pembimbing Siswa:
 * Guru BK membuat surat → dititipkan ke Pembimbing Siswa (menunggu) → PS mengonfirmasi diterima
 * → PS menyerahkannya ke orang tua (diserahkan). Setiap langkah mengirim notifikasi.
 */
/**
 * Mendefinisikan RujukanService beserta aturan dan perilakunya.
 */
class RujukanService
{
    /** Dependensi yang disuntikkan otomatis oleh Laravel. */
    public function __construct(private readonly NotifikasiService $notifier) {}

    /**
     * Menitipkan surat panggilan ke Pembimbing Siswa siswa tersebut, lalu memberi tahu PS.
     * Dipanggil di dalam transaksi pembuatan surat sehingga surat & rujukan selalu tersimpan bersama.
     */
    public function createForLetter(SuratPanggilan $letter, Pembimbing $mentor): Rujukan
    {
        $referral = Rujukan::create([
            'id_laporan' => $letter->id_laporan,
            'id_surat' => $letter->id_surat,
            'id_pembimbing' => $mentor->id_pembimbing,
            'tanggal_panggilan' => $letter->waktu_pertemuan,
            'keperluan' => $letter->keperluan,
            'status_rujukan' => StatusRujukan::Menunggu,
        ]);

        $this->notifier->referralCreated($referral);

        return $referral;
    }

    /** Pembimbing Siswa mengonfirmasi surat sudah ada di tangannya. */
    public function receive(Rujukan $referral): Rujukan
    {
        $referral->update([
            'status_rujukan' => StatusRujukan::Diterima,
            'tanggal_diterima' => now(),
        ]);

        $this->notifier->referralUpdated($referral);

        return $referral;
    }

    /** Pembimbing Siswa menandai surat sudah diserahkan ke orang tua/wali, dengan catatan opsional. */
    public function deliver(Rujukan $referral, ?string $note): Rujukan
    {
        $referral->update([
            'status_rujukan' => StatusRujukan::Diserahkan,
            'tanggal_diserahkan' => now(),
            'catatan_penyerahan' => filled($note) ? trim($note) : null,
        ]);

        $this->notifier->referralUpdated($referral);

        return $referral;
    }
}
