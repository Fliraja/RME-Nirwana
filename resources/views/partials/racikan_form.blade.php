{{--
    Form racikan bersama ralan, ranap, dan IGD (design.md bagian 14); perilakunya di public/js/racikan.js.
    Variabel: $idAwal (awalan id unik per modul), $metodeRacik (koleksi kd_racik + nm_racik),
    $aturanPakai (daftar teks master_aturan_pakai), opsional $kelasForm dan $tutupTarget (selector collapse IGD).
--}}
@php $p = $idAwal; @endphp
<form class="racikan-form {{ $kelasForm ?? '' }}" id="{{ $p }}-form-racikan" data-racikan-form novalidate aria-label="Racikan">
    <div class="racikan-isi">
        <div class="racikan-grid">
            <div>
                <label class="racikan-label" for="{{ $p }}-racik-nama">Nama racikan</label>
                <input type="text" id="{{ $p }}-racik-nama" name="nama_racik" maxlength="100" class="form-control form-control-sm" placeholder="Contoh: puyer batuk">
            </div>
            <fieldset class="igd-pilih mb-0">
                <legend class="racikan-label">Bentuk</legend>
                <div class="igd-pilih-daftar">
                    @foreach($metodeRacik as $m)
                        <label class="igd-pilih-opsi">
                            <input type="radio" name="kd_racik" value="{{ $m->kd_racik }}" data-satuan="{{ \App\Support\RacikanFormat::satuan($m->nm_racik) }}" @checked($loop->first)>
                            <i class="fas fa-check igd-pilih-centang" aria-hidden="true"></i>{{ $m->nm_racik }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label class="racikan-label" for="{{ $p }}-racik-aturan">Aturan pakai</label>
                <select id="{{ $p }}-racik-aturan" name="aturan_pakai" data-racikan-aturan>
                    <option value=""></option>
                    @foreach($aturanPakai as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="racikan-label" for="{{ $p }}-racik-jumlah">Jumlah</label>
                <div class="input-group input-group-sm">
                    <input type="number" id="{{ $p }}-racik-jumlah" name="jml_dr" min="1" max="999" step="1" value="10" class="form-control" inputmode="numeric">
                    <span class="input-group-text" data-satuan-jumlah>bungkus</span>
                </div>
            </div>
        </div>
        <div class="mt-2">
            <label class="racikan-label" for="{{ $p }}-racik-catatan">Catatan untuk apotek <span class="racikan-opsi">(boleh kosong)</span></label>
            <input type="text" id="{{ $p }}-racik-catatan" name="keterangan" maxlength="50" class="form-control form-control-sm" placeholder="Contoh: tanpa gula">
        </div>

        <div class="racikan-bahan-judul"><span>Bahan</span> <span class="racikan-opsi" data-judul-bahan>dosis per bungkus</span></div>
        <ul class="racikan-bahan-list" data-bahan-list></ul>
        <button type="button" class="btn btn-sm racikan-btn-garis" data-tambah-bahan><i class="fas fa-plus" aria-hidden="true"></i> Tambah bahan</button>

        <div class="racikan-aksi">
            @isset($tutupTarget)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="{{ $tutupTarget }}">Tutup</button>
            @endisset
            <button type="submit" class="btn btn-sm racikan-btn-utama">Kirim racikan</button>
        </div>
    </div>
</form>
