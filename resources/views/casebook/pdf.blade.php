{{-- PDF Buku Kasus Siswa (DomPDF). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Buku Kasus {{ $student->nama_siswa }}</title>
    <style>
        body {
            font-family:
                DejaVu Sans,
                sans-serif;
            font-size: 10px;
            color: #172033;
        }
        h1 {
            font-size: 17px;
            margin: 0 0 2px;
        }
        h2 {
            font-size: 12px;
            margin: 16px 0 6px;
            padding-bottom: 3px;
            border-bottom: 1px solid #cbd5e1;
        }
        .meta {
            color: #64748b;
            margin: 0 0 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #eef2ff;
            text-align: left;
        }
        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 5px;
            vertical-align: top;
        }
        .stats td {
            text-align: center;
            border: 1px solid #cbd5e1;
        }
        .stats b {
            display: block;
            font-size: 15px;
        }
        .note {
            white-space: pre-line;
            border: 1px solid #cbd5e1;
            padding: 6px;
        }
        .footer {
            margin-top: 14px;
            color: #64748b;
            font-size: 8.5px;
        }
    </style>
</head>
<body>
    <h1>Buku Kasus Siswa</h1>
    <p class="meta">
        {{ $student->nama_siswa }} · NIS {{ $student->nis }} · {{ $student->rombel }}<br />
        Guru BK: {{ $teacher->nama_guru }} · Dicetak {{ $exportedAt->format('d/m/Y H:i') }}
    </p>

    <table class="stats">
        <tr>
            <td><b>{{ $stats['laporan'] }}</b>Laporan ({{ $stats['laporan_aktif'] }} aktif)</td>
            <td><b>{{ $stats['konsultasi'] }}</b>Konsultasi</td>
            <td><b>{{ $stats['tindak_lanjut'] }}</b>Tindak lanjut</td>
            <td><b>{{ $stats['tindak_lanjut_terlambat'] }}</b>Tindak lanjut terlambat</td>
        </tr>
    </table>

    @if ($topCategories->isNotEmpty())
        <h2>Masalah yang sering muncul</h2>
        <p>{{ $topCategories->map(fn ($total, $name) => $name.' ('.$total.'×)')->implode(', ') }}</p>
    @endif

    @if ($student->riwayat_kasus)
        <h2>Catatan riwayat kasus</h2>
        <div class="note">{{ $student->riwayat_kasus }}</div>
    @endif

    <h2>Laporan BK</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 9%">Kode</th>
                <th style="width: 10%">Tanggal</th>
                <th style="width: 15%">Kategori</th>
                <th>Isi & kesimpulan</th>
                <th style="width: 22%">Tindak lanjut</th>
                <th style="width: 9%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reports as $report)
                <tr>
                    <td>{{ $report->kode() }}</td>
                    <td>{{ $report->tanggal_laporan?->format('d/m/Y') }}</td>
                    <td>
                        {{ $report->detail->pluck('kategori.nama_kategori')->filter()->unique()->implode(', ') ?: '-' }}
                    </td>
                    <td>
                        {{ $report->isi_laporan }}
                        @if ($report->kesimpulan_laporan)
                            <br
                            /><i>Kesimpulan: {{ $report->kesimpulan_laporan }}</i>
                        @endif
                    </td>
                    <td>
                        @forelse ($report->tindakLanjut as $step)
                            {{ $step->tanggal_tindak_lanjut?->format('d/m/Y') }} — {{ $step->bentuk_tindakan }}{{ $step->hasil_tindak_lanjut ? ': '.$step->hasil_tindak_lanjut : ' (terjadwal)' }}<br
                             />
                        @empty
                            -
                        @endforelse
                    </td>
                    <td>{{ $report->status_kasus?->label() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada laporan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>Konsultasi</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 12%">Jadwal</th>
                <th style="width: 20%">Topik</th>
                <th>Rangkuman hasil</th>
                <th style="width: 10%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($consultations as $consultation)
                <tr>
                    <td>{{ $consultation->jadwal_konsultasi?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $consultation->topik_konsultasi }}</td>
                    <td>{{ $consultation->hasil?->rangkuman_masalah ?? '-' }}</td>
                    <td>{{ $consultation->status_konsultasi?->label() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada konsultasi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">
        Dokumen rahasia layanan Bimbingan dan Konseling. Hanya untuk keperluan penanganan siswa yang bersangkutan.
    </p>
</body>
</html>
