{{-- PDF surat panggilan orang tua (kop sekolah, DomPDF). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Surat Panggilan {{ $letter->nomor_surat }}</title>
    <style>
        @page {
            margin: 2cm 2.2cm;
        }
        body {
            font-family:
                DejaVu Serif,
                serif;
            font-size: 11.5px;
            color: #111;
            line-height: 1.55;
        }
        .kop {
            width: 100%;
            border-bottom: 3px double #111;
            padding-bottom: 8px;
            margin-bottom: 18px;
        }
        .kop td {
            vertical-align: middle;
        }
        .kop .logo {
            width: 70px;
        }
        .kop .name {
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .kop .unit {
            font-size: 12px;
        }
        .kop .addr {
            font-size: 9.5px;
            color: #333;
        }
        table.meta td {
            padding: 1px 6px 1px 0;
            vertical-align: top;
        }
        table.detail {
            margin: 8px 0 8px 28px;
        }
        table.detail td {
            padding: 2px 8px 2px 0;
            vertical-align: top;
        }
        .sign {
            width: 45%;
            margin-left: 55%;
            margin-top: 28px;
        }
        .sign .space {
            height: 62px;
        }
        p {
            margin: 0 0 9px;
            text-align: justify;
        }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td class="logo">
                <img src="{{ public_path('images/smk-wikrama-logo.png') }}" alt="" style="width: 62px" />
            </td>
            <td style="text-align: center">
                <div class="name">{{ strtoupper($school['name']) }}</div>
                <div class="unit">{{ $school['unit'] }}</div>
                @if ($school['address'] || $school['phone'])
                    <div class="addr">
                        {{ $school['address'] }}{{ $school['address'] && $school['phone'] ? ' · ' : '' }}{{ $school['phone'] ? 'Telp. '.$school['phone'] : '' }}
                    </div>
                @endif
            </td>
            <td class="logo"></td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>Nomor</td>
            <td>:</td>
            <td>{{ $letter->nomor_surat }}</td>
        </tr>
        <tr>
            <td>Lampiran</td>
            <td>:</td>
            <td>-</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td><b>Panggilan Orang Tua/Wali Siswa</b></td>
        </tr>
    </table>

    <p style="margin-top: 16px">
        Kepada Yth.<br />
        <b>{{ $letter->sapaan() }}</b><br />
        {{ $letter->hubungan === 'Wali' ? 'Wali' : 'Orang tua' }} dari {{ $student?->nama_siswa }}<br />
        di tempat
    </p>

    <p>Dengan hormat,</p>
    <p>Sehubungan dengan penanganan layanan Bimbingan dan Konseling terhadap putra/putri Bapak/Ibu:</p>
    <table class="detail">
        <tr>
            <td>Nama</td>
            <td>:</td>
            <td>{{ $student?->nama_siswa }}</td>
        </tr>
        <tr>
            <td>NIS</td>
            <td>:</td>
            <td>{{ $student?->nis }}</td>
        </tr>
        <tr>
            <td>Rombel</td>
            <td>:</td>
            <td>{{ $student?->rombel }}</td>
        </tr>
    </table>
    <p>dengan keperluan <i>{{ $report->teksUntukSiswa($letter->keperluan, $student?->nis) }}</i>, kami mengharapkan kehadiran Bapak/Ibu pada:</p>
    <table class="detail">
        <tr>
            <td>Hari, tanggal</td>
            <td>:</td>
            <td>{{ $letter->waktu_pertemuan->translatedFormat('l, j F Y') }}</td>
        </tr>
        <tr>
            <td>Waktu</td>
            <td>:</td>
            <td>Pukul {{ $letter->waktu_pertemuan->format('H.i') }} WIB</td>
        </tr>
        <tr>
            <td>Tempat</td>
            <td>:</td>
            <td>{{ $letter->tempat }}</td>
        </tr>
    </table>
    <p>
        Mengingat pentingnya pertemuan ini bagi perkembangan putra/putri Bapak/Ibu, kami sangat mengharapkan kehadiran
        Bapak/Ibu tepat pada waktunya. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
    </p>

    <div class="sign">
        {{ $school['city'] }}, {{ $letter->created_at?->translatedFormat('j F Y') }}<br />
        Guru Bimbingan dan Konseling,
        <div class="space"></div>
        <b><u>{{ $report->guruBk?->nama_guru }}</u></b>
    </div>

    @if ($mentor = $letter->rujukan?->pembimbing)
        {{-- Surat diserahkan ke orang tua melalui Pembimbing Siswa (pembimbing rayon). --}}
        <p style="margin-top: 26px; font-size: 10.5px">
            Disampaikan melalui Pembimbing Siswa Rayon {{ $mentor->rayon }}: {{ $mentor->nama_pembimbing }}
        </p>
    @endif
</body>
</html>
