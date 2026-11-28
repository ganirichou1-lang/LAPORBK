{{-- PDF rekap laporan BK (DomPDF). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Laporan BK</title>
    <style>
        body {
            font-family:
                DejaVu Sans,
                sans-serif;
            font-size: 10px;
            color: #172033;
        }
        h1 {
            font-size: 18px;
            margin-bottom: 4px;
        }
        .meta {
            color: #64748b;
            margin-bottom: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #eef2ff;
        }
        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 6px;
            vertical-align: top;
        }
    </style>
</head>
<body>
    <h1>Laporan Bimbingan dan Konseling</h1>
    <p class="meta">Diekspor pada {{ $exportedAt->format('d/m/Y H:i') }}</p>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Sumber</th>
                <th>Siswa</th>
                <th>Kategori</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reports as $report)
                <tr>
                    <td>{{ $report->kode() }}</td>
                    <td>{{ $report->tanggal_laporan?->format('d/m/Y') }}</td>
                    <td>{{ $report->sumber_laporan->label() }}</td>
                    <td>{{ $report->siswa?->nama_siswa }} ({{ $report->nis }})</td>
                    <td>
                        {{ $report->detail->pluck('kategori.nama_kategori')->filter()->unique()->implode(', ') ?: '-' }}
                    </td>
                    <td>{{ $report->status_kasus?->label() ?? $report->status_kasus }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
