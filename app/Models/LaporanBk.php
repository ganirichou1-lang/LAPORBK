<?php

namespace App\Models;

use App\Enums\StatusKasus;
use App\Enums\SumberLaporan;
use Database\Factories\LaporanBkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Tabel tb_laporan_bk: laporan/aduan BK beserta status, kategori, tindak lanjut, dan lampirannya.
 */
class LaporanBk extends Model
{
    /** @use HasFactory<LaporanBkFactory> */
    use HasFactory;

    protected $table = 'tb_laporan_bk';

    protected $primaryKey = 'id_laporan';

    public $timestamps = false;

    protected $fillable = [
        'nis', 'nis_terlapor', 'id_guru_bk', 'tanggal_laporan', 'isi_laporan', 'status_kasus', 'sumber_laporan',
        'kesimpulan_laporan', 'tanggal_selesai',
    ];

    protected $attributes = [
        'sumber_laporan' => 'siswa',
    ];

    /** Konversi tipe kolom otomatis (tanggal, enum, hash). */
    protected function casts(): array
    {
        return [
            'tanggal_laporan' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'status_kasus' => StatusKasus::class,
            'sumber_laporan' => SumberLaporan::class,
        ];
    }

    /** Relasi Eloquent: milik satu Siswa (belongsTo). */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'nis', 'nis');
    }

    /**
     * Relasi Eloquent: siswa yang dilaporkan (belongsTo, opsional).
     * Diisi saat siswa melaporkan siswa lain; kolom nis tetap berarti siswa pelapor.
     */
    public function terlapor(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'nis_terlapor', 'nis');
    }

    /** Relasi Eloquent: milik satu GuruBk (belongsTo). */
    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(GuruBk::class, 'id_guru_bk', 'id_guru_bk');
    }

    /** Relasi Eloquent: memiliki banyak DetailLaporan (hasMany). */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailLaporan::class, 'id_laporan', 'id_laporan');
    }

    /** Relasi Eloquent: memiliki banyak TindakLanjut (hasMany). */
    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'id_laporan', 'id_laporan')
            ->orderBy('tanggal_tindak_lanjut')
            ->orderBy('id_tindak_lanjut');
    }

    /** Relasi Eloquent: memiliki banyak SuratPanggilan (hasMany). */
    public function suratPanggilan(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'id_laporan', 'id_laporan')->orderByDesc('id_surat');
    }

    /** Relasi Eloquent: memiliki banyak LampiranLaporan (hasMany). */
    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranLaporan::class, 'id_laporan', 'id_laporan')->orderBy('id_lampiran');
    }

    /**
     * Riwayat perubahan status dari trigger database (hanya baris yang statusnya benar-benar berubah).
     */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'record_id', 'id_laporan')
            ->where('table_name', 'tb_laporan_bk')
            ->where('action', 'UPDATE')
            ->where(fn (Builder $query) => $query
                ->whereColumn('old_value', '!=', 'new_value')
                ->orWhereNull('old_value'))
            ->orderBy('id');
    }

    /** Query scope: laporan terkait siswa (NIS) tertentu. */
    public function scopeMilikSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->where('nis', $nis ?? -1);
    }

    /**
     * Query scope: semua laporan yang menyangkut siswa tertentu, baik sebagai pelapor/siswa terkait (nis)
     * maupun sebagai siswa yang dilaporkan (nis_terlapor). Dipakai untuk catatan/riwayat laporan siswa.
     */
    public function scopeTerkaitSiswa(Builder $query, ?int $nis): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('nis', $nis ?? -1)
            ->orWhere('nis_terlapor', $nis ?? -1));
    }

    /** Query scope: laporan yang ditangani Guru BK tertentu. */
    public function scopeUntukGuru(Builder $query, ?int $idGuru): Builder
    {
        return $query->where('id_guru_bk', $idGuru ?? -1);
    }

    /** Query scope: laporan yang belum selesai. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_kasus', StatusKasus::aktifValues());
    }

    /**
     * Pencarian berdasarkan kode laporan (BK-030), isi laporan, nama siswa (pelapor/terlapor), nama Guru BK, atau kategori.
     */
    public function scopeCari(Builder $query, string $keyword): Builder
    {
        $like = '%'.$keyword.'%';
        $code = preg_match('/^bk-?0*(\d+)$/i', $keyword, $match) ? (int) $match[1] : null;

        return $query->where(function (Builder $query) use ($like, $code): void {
            $query->where('isi_laporan', 'like', $like)
                ->orWhereHas('siswa', fn (Builder $siswa) => $siswa->where('nama_siswa', 'like', $like))
                ->orWhereHas('terlapor', fn (Builder $siswa) => $siswa->where('nama_siswa', 'like', $like))
                ->orWhereHas('guruBk', fn (Builder $guru) => $guru->where('nama_guru', 'like', $like))
                ->orWhereHas('detail.kategori', fn (Builder $kategori) => $kategori->where('nama_kategori', 'like', $like))
                ->when($code !== null, fn (Builder $query) => $query->orWhere('id_laporan', $code));
        });
    }

    /**
     * Urutan daftar laporan: "terbaru" (bawaan), "terlama", atau "status" (baru → diproses → selesai).
     */
    public function scopeUrutkan(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'terlama' => $query->orderBy('tanggal_laporan')->orderBy('id_laporan'),
            'status' => $query
                ->orderByRaw("CASE status_kasus WHEN 'baru' THEN 0 WHEN 'dibaca' THEN 1 WHEN 'diproses' THEN 2 ELSE 3 END")
                ->orderByDesc('tanggal_laporan')
                ->orderByDesc('id_laporan'),
            default => $query->orderByDesc('tanggal_laporan')->orderByDesc('id_laporan'),
        };
    }

    /** Siswa ini adalah siswa yang dilaporkan pada laporan ini (bukan pelapor). */
    public function terlaporAdalah(int|string|null $nis): bool
    {
        return $this->nis_terlapor !== null && $nis !== null && (int) $this->nis_terlapor === (int) $nis;
    }

    /**
     * Menyamarkan identitas siswa pelapor (nama lengkap, potongan nama, dan NIS) di dalam teks
     * yang dibaca pihak selain Guru BK dan pelapor sendiri, misalnya siswa terlapor, Pembimbing Siswa,
     * atau orang tua siswa terlapor. Potongan nama yang juga dimiliki siswa terlapor tidak disamarkan.
     */
    public function samarkanPelapor(?string $text): ?string
    {
        $reporter = $this->nis_terlapor !== null ? $this->siswa : null;

        if (blank($text) || $reporter === null) {
            return $text;
        }

        $ownNameParts = Str::of((string) $this->terlapor?->nama_siswa)->lower()->explode(' ')->filter();
        $nameParts = Str::of($reporter->nama_siswa)->squish()->explode(' ')
            ->filter(fn (string $part) => mb_strlen($part) >= 3 && ! $ownNameParts->contains(mb_strtolower($part)));

        collect([Str::squish($reporter->nama_siswa), (string) $reporter->nis])
            ->merge($nameParts)
            ->filter()
            ->unique()
            ->sortByDesc(fn (string $term) => mb_strlen($term))
            ->each(function (string $term) use (&$text): void {
                $text = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'(?![\p{L}\p{N}])/iu', '[dirahasiakan]', $text);
            });

        return $text;
    }

    /**
     * Tindak lanjut yang boleh dilihat siswa terlapor: tanpa surat panggilan untuk orang tua siswa lain
     * (misalnya orang tua pelapor). Teksnya tetap perlu disamarkan dengan samarkanPelapor() saat ditampilkan.
     *
     * @return Collection<int, TindakLanjut>
     */
    public function tindakLanjutUntukTerlapor(): Collection
    {
        return $this->tindakLanjut
            ->reject(fn (TindakLanjut $step) => $step->suratPanggilan !== null
                && ! $this->terlaporAdalah($step->suratPanggilan->nis))
            ->values();
    }

    /** Teks laporan untuk catatan siswa $nis: identitas pelapor disamarkan bila siswa itu terlapor. */
    public function teksUntukSiswa(?string $text, int|string|null $nis): ?string
    {
        return $this->terlaporAdalah($nis) ? $this->samarkanPelapor($text) : $text;
    }

    /**
     * Tindak lanjut untuk catatan siswa $nis (bila ia terlapor: tanpa surat untuk orang tua siswa lain).
     *
     * @return Collection<int, TindakLanjut>
     */
    public function tindakLanjutUntukSiswa(int|string|null $nis): Collection
    {
        return $this->terlaporAdalah($nis) ? $this->tindakLanjutUntukTerlapor() : $this->tindakLanjut;
    }

    /** Laporan yang dibuat oleh Guru BK (bukan aduan siswa). */
    public function dibuatGuru(): bool
    {
        return $this->sumber_laporan === SumberLaporan::GuruBk;
    }

    /** Kode laporan yang ditampilkan di UI, misalnya "BK-030". */
    public function kode(): string
    {
        return sprintf('BK-%03d', $this->id_laporan);
    }

    /** Catatan spesifik gabungan (disimpan per kategori, nilainya sama). */
    public function catatanSpesifik(): ?string
    {
        return $this->detail->pluck('catatan_spesifik')->filter()->first();
    }
}
