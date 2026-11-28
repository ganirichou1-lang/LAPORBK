{{-- PDF rekap hasil konsultasi (DomPDF). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Rekap Hasil Konsultasi</title>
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
            text-align: left;
        }
        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 6px;
            vertical-align: top;
        }
        ol {
            margin: 0;
            padding-left: 14px;
        }
        .late {
            color: #be123c;
            font-weight: bold;
        }
        .note {
            margin-top: 14px;
            color: #64748b;
            font-size: 9px;
        }
    </style>
</head>
<body>
    <h1>Rekap Hasil Konsultasi BK</h1>
    <p class="meta">
        Guru BK: {{ $teacher?->nama_guru ?? '-' }} · Filter evaluasi: {{ $evaluationLabel }}
        @if ($search !== '') · Kata kunci: "{{ $search }}" @endif
        · Diekspor {{ $exportedAt->format('d/m/Y H:i') }} · {{ $results->count() }} data
    </p>
    <table>
        <thead>
            <tr>
                <th style="width: 9%">Selesai</th>
                <th style="width: 15%">Siswa</th>
                <th style="width: 14%">Topik</th>
                <th style="width: 30%">Rangkuman</th>
                <th style="width: 22%">Langkah saran</th>
                <th style="width: 10%">Evaluasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($results as $result)
                <tr>
                    <td>{{ $result->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                    <td>
                        {{ $result->konsultasi?->siswa?->nama_siswa ?? '-' }}<br />{{ $result->konsultasi?->siswa?->rombel }}
                    </td>
                    <td>{{ $result->konsultasi?->topik_konsultasi }}</td>
                    <td>{{ $result->rangkuman_masalah }}</td>
                    <td>
                        <ol>
                            @foreach ($result->langkah() as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </td>
                    <td class="{{ $result->tanggal_evaluasi?->lt(now()->startOfDay()) ? 'late' : '' }}">
                        {{ $result->tanggal_evaluasi?->format('d/m/Y') ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada hasil konsultasi yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    <p class="note">
        Dokumen ini berisi data konseling yang bersifat rahasia. Simpan dan bagikan hanya untuk kepentingan layanan BK.
    </p>
</body>
</html>
