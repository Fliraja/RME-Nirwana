<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Pemeriksaan Mata - {{ $noRawat }}</title>
    <style>
        @page { margin: 1.2cm 1.5cm; }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .judul {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin: 10px 0 12px;
            letter-spacing: 0.4px;
        }
        .identitas {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .identitas td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .identitas .lbl {
            width: 115px;
            font-weight: bold;
        }
        .identitas .titik {
            width: 10px;
        }
        .kotak-gambar {
            text-align: center;
            margin: 8px 0 12px;
        }
        .kotak-gambar img {
            width: 17cm;
            height: auto;
            border: 0.8px solid #000;
        }
        .keterangan-judul {
            font-weight: bold;
            margin-bottom: 4px;
        }
        .keterangan-isi {
            border: 0.8px solid #000;
            padding: 6px 8px;
            min-height: 40px;
            white-space: pre-line;
        }
        .catatan-kaki {
            margin-top: 14px;
            font-size: 7.5pt;
            color: #555;
            text-align: right;
        }
    </style>
</head>
<body>
    @include('pdf.kop')

    <div class="judul">HASIL PEMERIKSAAN MATA</div>

    <table class="identitas">
        <tr>
            <td class="lbl">Nama Pasien</td>
            <td class="titik">:</td>
            <td>{{ $namaPasien }}</td>
            <td class="lbl">No. Rawat</td>
            <td class="titik">:</td>
            <td>{{ $noRawat }}</td>
        </tr>
        <tr>
            <td class="lbl">No. RM</td>
            <td class="titik">:</td>
            <td>{{ $noRm }}</td>
            <td class="lbl">Tanggal Pelayanan</td>
            <td class="titik">:</td>
            <td>{{ $tglPelayanan }}</td>
        </tr>
        <tr>
            <td class="lbl">Tanggal Lahir</td>
            <td class="titik">:</td>
            <td>{{ $tglLahir }}</td>
            <td class="lbl">Dokter</td>
            <td class="titik">:</td>
            <td>{{ $namaDokter }}</td>
        </tr>
    </table>

    <div class="kotak-gambar">
        <img src="{{ $gambarUri }}" alt="Hasil pemeriksaan mata">
    </div>

    <div class="keterangan-judul">Keterangan:</div>
    <div class="keterangan-isi">{{ $keterangan }}</div>

    <div class="catatan-kaki">Dicetak dari RME RSU Nirwana, {{ $tglCetak }}</div>
</body>
</html>
