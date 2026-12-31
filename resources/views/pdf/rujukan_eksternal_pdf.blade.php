<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Surat Pengantar Rujukan - {{ $reg->no_rawat }}</title>
    <style>
        @page { margin: 1.2cm 1.5cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9pt; line-height: 1.45; color: #000; margin: 0; }
        .judul { text-align: center; font-size: 11pt; font-weight: bold; margin: 10px 0 12px; letter-spacing: 0.4px; }
        .tujuan { margin-bottom: 10px; }
        table.identitas { width: 100%; border-collapse: collapse; margin-bottom: 12px; border: 0.8px solid #000; }
        table.identitas td { padding: 3px 6px; vertical-align: top; }
        table.identitas .lbl { width: 105px; font-weight: bold; }
        table.identitas .sep { width: 8px; }
        table.isi { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.isi td { border: 0.8px solid #000; padding: 6px 8px; vertical-align: top; }
        .isian-lbl { font-weight: bold; margin-bottom: 3px; }
        .teks { white-space: pre-line; }
        .ttd { width: 100%; margin-top: 10px; }
        .ttd td { vertical-align: top; text-align: center; }
        .ttd-ruang { height: 1.8cm; }
        .catatan { margin-top: 14px; font-size: 7pt; color: #555; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.kop')

    <div class="judul">SURAT PENGANTAR RUJUKAN</div>

    <div class="tujuan">
        <div>Kepada Yth.</div>
        <div><strong>{{ $tujuanYth }}</strong></div>
        <div>Di <strong>{{ $rujukan->nama_rs }}</strong></div>
    </div>

    <table class="identitas">
        <tr>
            <td class="lbl">Nama Pasien</td><td class="sep">:</td><td><strong>{{ $reg->nm_pasien ?? '-' }}</strong></td>
            <td class="lbl">No. RM</td><td class="sep">:</td><td>{{ $reg->no_rkm_medis }}</td>
        </tr>
        <tr>
            <td class="lbl">JK / Tgl Lahir</td><td class="sep">:</td><td>{{ ($reg->jk ?? '') === 'P' ? 'Perempuan' : 'Laki-laki' }} / {{ $tglLahir }} ({{ $umur ?: '-' }})</td>
            <td class="lbl">No. Rawat</td><td class="sep">:</td><td>{{ $reg->no_rawat }}</td>
        </tr>
        <tr>
            <td class="lbl">Unit Pengirim</td><td class="sep">:</td><td>{{ $unitAsal }}</td>
            <td class="lbl">Tanggal Rujukan</td><td class="sep">:</td><td>{{ $tglRujukan }}</td>
        </tr>
        <tr>
            <td class="lbl">Penjamin</td><td class="sep">:</td><td colspan="4">{{ $reg->png_jawab ?? '-' }}</td>
        </tr>
    </table>

    <p style="margin: 0 0 8px;">Dengan hormat, bersama ini kami rujuk pasien tersebut di atas untuk pemeriksaan dan tatalaksana lebih lanjut:</p>

    <table class="isi">
        <tr>
            <td>
                <div class="isian-lbl">Diagnosa :</div>
                <div class="teks">{{ $rujukan->diagnosa }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="isian-lbl">Deskripsi / Alasan Rujukan :</div>
                <div class="teks">{{ $rujukan->deskripsi }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="isian-lbl">Terapi yang Telah Diberikan :</div>
                <div class="teks">{{ trim((string) ($rujukan->terapi ?? '')) !== '' ? $rujukan->terapi : '-' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="isian-lbl">Pemeriksaan Penunjang :</div>
                <div class="teks">{{ trim((string) ($rujukan->penunjang ?? '')) !== '' ? $rujukan->penunjang : '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="ttd">
        <tr>
            <td style="width: 55%;"></td>
            <td>
                <div>Banjarbaru, {{ $tglRujukan }}</div>
                <div style="margin-top: 2px;">Dokter yang Merujuk,</div>
                <div class="ttd-ruang"></div>
                <div><strong><u>{{ $namaDokter }}</u></strong></div>
            </td>
        </tr>
    </table>

    <div class="catatan">Dicetak dari RME RSU Nirwana, {{ $tglCetak }}.</div>
</body>
</html>
