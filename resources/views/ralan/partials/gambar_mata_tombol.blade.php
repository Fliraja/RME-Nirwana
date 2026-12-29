@if($bolehGambarMata ?? false)
    <span class="gm-aksi" data-gambar-mata-aksi data-no-rawat="{{ $pasien->no_rawat }}">
        @if($adaGambarMata ?? false)
            <button type="button" class="btn btn-outline-secondary" data-gm-buka="edit">
                <i class="fas fa-pen-to-square me-1" aria-hidden="true"></i> Edit Gambar
            </button>
            <button type="button" class="btn btn-outline-secondary" data-gm-lihat>
                <i class="fas fa-eye me-1" aria-hidden="true"></i> Lihat Gambar
            </button>
        @else
            <button type="button" class="btn btn-outline-secondary" data-gm-buka="buat">
                <i class="fas fa-pen-to-square me-1" aria-hidden="true"></i> Buat Gambar
            </button>
        @endif
    </span>
@endif
