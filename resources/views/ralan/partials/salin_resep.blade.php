{{-- $resepLama: kunjungan poli sebelumnya dari RiwayatKunjungan::resepLama(). --}}
<div class="salin-resep">
    <button type="button" class="btn btn-sm btn-outline-secondary salin-resep-buka" data-buka-salin-resep aria-expanded="false" aria-controls="salin-resep-panel">
        <i class="fas fa-copy me-1" aria-hidden="true"></i> Salin resep lama
    </button>
    <div id="salin-resep-panel" class="salin-resep-panel" role="region" aria-label="Resep lama pasien" hidden>
        @foreach($resepLama as $k)
            <details class="salin-resep-kunjungan" data-resep="{{ json_encode($k->obat_salin) }}" data-tanggal="{{ \App\Services\Kunjungan\RiwayatKunjungan::tanggal($k->tanggal) }}" @if($loop->first) open @endif>
                <summary>
                    <span class="salin-resep-tanggal">{{ \App\Services\Kunjungan\RiwayatKunjungan::tanggal($k->tanggal) }}</span>
                    <span class="salin-resep-meta">{{ $k->unit }} · {{ $k->dokter ?? '-' }} · {{ count($k->obat_salin) }} obat</span>
                </summary>
                <fieldset class="salin-resep-daftar">
                    <legend class="visually-hidden">Obat yang disalin</legend>
                    @foreach($k->obat_salin as $o)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="obat_salin" value="{{ $o['kode_brng'] }}" id="salin-resep-{{ $loop->parent->index }}-{{ $loop->index }}" @checked($o['bisa_disalin']) @disabled(!$o['bisa_disalin'])>
                            <label class="form-check-label" for="salin-resep-{{ $loop->parent->index }}-{{ $loop->index }}">{{ $o['nama'] }} ({{ $o['jumlah_teks'] }} {{ $o['satuan'] }}@if($o['aturan'] !== '') · {{ $o['aturan'] }}@endif)@if(!$o['bisa_disalin']) ({{ $o['alasan_mati'] }})@endif</label>
                        </div>
                    @endforeach
                </fieldset>
                <button type="button" class="btn btn-sm btn-resume-utama" data-salin-resep @disabled(!collect($k->obat_salin)->contains('bisa_disalin', true))>Salin</button>
            </details>
        @endforeach
        <p class="salin-resep-ket">Obat masuk ke daftar tunggu Obat Umum. Jumlah dan aturan masih bisa diubah.</p>
    </div>
</div>
