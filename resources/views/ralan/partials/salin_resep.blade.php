{{-- $resepTerakhir: kunjungan terakhir ke dokter dan poli yang sama, dari RiwayatKunjungan::resepTerakhir(). --}}
@php($tanggalResep = \App\Services\Kunjungan\RiwayatKunjungan::tanggal($resepTerakhir->tanggal))
<div class="salin-resep" data-resep="{{ json_encode($resepTerakhir->obat_salin) }}" data-tanggal="{{ $tanggalResep }}">
    <button type="button" class="btn btn-sm btn-outline-secondary salin-resep-buka" data-buka-salin-resep aria-expanded="false" aria-controls="salin-resep-panel">
        <i class="fas fa-copy me-1" aria-hidden="true"></i> Salin resep terakhir
    </button>
    <div id="salin-resep-panel" class="salin-resep-panel" hidden>
        <fieldset class="salin-resep-grup">
            <legend class="salin-resep-judul">
                <span class="salin-resep-tanggal">{{ $tanggalResep }}</span>
                <span class="salin-resep-meta">{{ $resepTerakhir->unit }} · {{ $resepTerakhir->dokter ?? '-' }}</span>
            </legend>
            <div class="salin-resep-daftar">
                @foreach($resepTerakhir->obat_salin as $o)
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="obat_salin" value="{{ $o['kode_brng'] }}" id="salin-resep-{{ $loop->index }}" @checked($o['bisa_disalin']) @disabled(!$o['bisa_disalin'])>
                        <label class="form-check-label" for="salin-resep-{{ $loop->index }}">{{ $o['nama'] }} ({{ $o['jumlah_teks'] }} {{ $o['satuan'] }}@if($o['aturan'] !== '') · {{ $o['aturan'] }}@endif)@if(!$o['bisa_disalin']) ({{ $o['alasan_mati'] }})@endif</label>
                    </div>
                @endforeach
            </div>
        </fieldset>
        <p class="salin-resep-ket">Obat masuk ke daftar tunggu Obat Umum, atau ke tulisan bila Ketik bebas sedang dibuka. Jumlah dan aturan masih bisa diubah.</p>
        <button type="button" class="btn btn-sm btn-resume-utama" data-salin-resep @disabled(!collect($resepTerakhir->obat_salin)->contains('bisa_disalin', true))>Salin</button>
    </div>
</div>
