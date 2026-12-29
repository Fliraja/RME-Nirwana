{{--
    Kotak resep ketik bebas (design.md bagian 15); perilakunya di public/js/resep/resep-ketik.js.
    Variabel: $idAwal (awalan id unik per modul), $metodeRacik (koleksi kd_racik + nm_racik).
--}}
@php
    $p = $idAwal;
    $bentuk = $metodeRacik->map(fn ($m) => [
        'kd_racik' => $m->kd_racik, 'nm_racik' => $m->nm_racik, 'satuan' => \App\Support\RacikanFormat::satuan($m->nm_racik),
    ])->values();
@endphp
<div class="ketik" id="{{ $p }}-resep-ketik" data-bentuk="{{ json_encode($bentuk) }}">
    <label class="racikan-label" for="{{ $p }}-ketik-teks">Resep (satu obat per baris)</label>
    <div class="ketik-panduan" id="{{ $p }}-ketik-panduan">
        <div><strong>Obat tunggal</strong> (nama, aturan pakai, jumlah): <span class="ketik-panduan-contoh">paracetamol 500 mg 3x1 sesudah makan 15</span></div>
        <div><strong>Racikan</strong> ((bahan, bahan) bentuk aturan (jumlah)): <span class="ketik-panduan-contoh">(paracetamol 200 mg, simdrol 1/2 tab) kapsul 3x1 (15)</span></div>
    </div>
    <textarea id="{{ $p }}-ketik-teks" class="form-control ketik-teks" data-ketik-teks rows="5" spellcheck="false" autocomplete="off"
        aria-describedby="{{ $p }}-ketik-panduan"
        placeholder="Ketik resep di sini..."></textarea>
    <div class="ketik-katalog" data-ketik-katalog role="status" hidden></div>
    <h3 class="ketik-judul">Hasil baca</h3>
    <div data-ketik-hasil></div>
    <div class="ketik-bilah">
        <p class="ketik-ringkas" data-ketik-ringkas role="status"></p>
        <button type="button" class="btn btn-sm btn-resume-utama" data-ketik-kirim>Kirim resep</button>
    </div>
</div>
