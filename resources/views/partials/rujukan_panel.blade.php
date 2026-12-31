@php
    $safeNoRawat = str_replace('/', '-', $noRawat);
    $poliTerpakai = $internal->pluck('kd_poli_tujuan')->all();
    $adaPoliTersisa = $daftarPoli->contains(fn ($p) => !in_array($p->kd_poli, $poliTerpakai, true));
    $tampilEksternal = (bool) $eksternal || (bool) ($sedangDirujuk ?? false);
@endphp

<div class="rujukan-panel"
     data-rujukan-panel
     data-no-rawat="{{ $noRawat }}"
     data-url-panel="{{ route('rujukan.panel', $safeNoRawat) }}"
     data-url-internal="{{ route('rujukan.internal.store') }}"
     data-url-eksternal="{{ route('rujukan.eksternal.store') }}"
     data-autofill="{{ json_encode($autofill ?? []) }}">

    {{-- Kartu 1: Rujukan Internal Antar Poli --}}
    <div class="ralan-card mt-3">
        <div class="ralan-card-head flex-wrap gap-2">
            <span class="d-flex align-items-center gap-2 flex-wrap">
                <i class="fas fa-hospital-user text-success" aria-hidden="true"></i>
                <span>Rujukan Internal Antar Poli</span>
                @if($internal->isNotEmpty())
                    <span class="resume-status resume-status-ok">{{ $internal->count() }} poli</span>
                @endif
            </span>
            @if($bolehMenulis && $adaPoliTersisa)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-internal-tambah>
                    <i class="fas fa-plus me-1" aria-hidden="true"></i>Buat Rujukan Internal
                </button>
            @endif
        </div>
        <div class="ralan-card-body">
            @if($internal->isEmpty())
                <p class="rujukan-kosong" data-rujukan-internal-kosong>Belum ada rujukan internal untuk kunjungan ini.</p>
            @else
                <div class="rujukan-daftar">
                    @foreach($internal as $item)
                        @php
                            $payloadItem = [
                                'id'             => $item->id,
                                'kd_poli_tujuan' => $item->kd_poli_tujuan,
                                'diagnosa'       => $item->diagnosa,
                                'deskripsi'      => $item->deskripsi,
                                'terapi'         => (string) ($item->terapi ?? ''),
                                'penunjang'      => (string) ($item->penunjang ?? ''),
                            ];
                        @endphp
                        <article class="rujukan-item">
                            <div class="rujukan-item-kepala">
                                <span class="rujukan-poli-badge">{{ $item->poliTujuan->nm_poli ?? $item->kd_poli_tujuan }}</span>
                                <span class="rujukan-meta">
                                    {{ $item->dokter->nm_dokter ?? $item->kd_dokter }}
                                    @if($item->dibuat_pada) · {{ $item->dibuat_pada->format('d/m/Y H.i') }}@endif
                                </span>
                                <div class="rujukan-item-aksi">
                                    <a href="{{ route('rujukan.internal.pdf', $item->id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Cetak PDF</a>
                                    @if($bolehMenulis)
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-internal-edit data-item="{{ json_encode($payloadItem) }}">Edit</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-rujukan-hapus data-url="{{ route('rujukan.internal.destroy', $item->id) }}" data-judul="Hapus rujukan ke {{ $item->poliTujuan->nm_poli ?? $item->kd_poli_tujuan }}?">Hapus</button>
                                    @endif
                                </div>
                            </div>
                            <dl class="rujukan-ringkas">
                                <dt>Diagnosa</dt><dd>{{ $item->diagnosa }}</dd>
                                <dt>Deskripsi</dt><dd>{{ $item->deskripsi }}</dd>
                                @if(trim((string) $item->terapi) !== '')
                                    <dt>Terapi</dt><dd>{{ $item->terapi }}</dd>
                                @endif
                                @if(trim((string) $item->penunjang) !== '')
                                    <dt>Penunjang</dt><dd>{{ $item->penunjang }}</dd>
                                @endif
                            </dl>
                        </article>
                    @endforeach
                </div>
            @endif

            @if($bolehMenulis)
                <form class="rujukan-form" data-form-rujukan-internal hidden novalidate>
                    <input type="hidden" name="no_rawat" value="{{ $noRawat }}">
                    <input type="hidden" name="id" value="">
                    <h4 class="rujukan-form-judul" data-form-judul>Buat Rujukan Internal</h4>

                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold" for="ri-poli-{{ $safeNoRawat }}">Poli Tujuan</label>
                            <select name="kd_poli_tujuan" id="ri-poli-{{ $safeNoRawat }}" class="form-select form-select-sm" required>
                                <option value="">Pilih poliklinik tujuan...</option>
                                @foreach($daftarPoli as $poli)
                                    <option value="{{ $poli->kd_poli }}" data-terpakai="{{ in_array($poli->kd_poli, $poliTerpakai, true) ? '1' : '0' }}">{{ trim($poli->nm_poli) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold" for="ri-diagnosa-{{ $safeNoRawat }}">Diagnosa</label>
                            <textarea name="diagnosa" id="ri-diagnosa-{{ $safeNoRawat }}" data-batas="500" class="form-control form-control-sm" rows="2" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="ri-deskripsi-{{ $safeNoRawat }}">Deskripsi / Alasan Rujukan</label>
                            <textarea name="deskripsi" id="ri-deskripsi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3" placeholder="Tulis alasan rujukan atau evaluasi yang diminta ke poli tujuan..." required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="ri-terapi-{{ $safeNoRawat }}">Terapi <span class="rujukan-opsional">(opsional)</span></label>
                            <textarea name="terapi" id="ri-terapi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="ri-penunjang-{{ $safeNoRawat }}">Penunjang <span class="rujukan-opsional">(opsional)</span></label>
                            <textarea name="penunjang" id="ri-penunjang-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                        </div>
                    </div>

                    <div class="rujukan-form-aksi">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-batal>Batal</button>
                        <button type="submit" class="btn btn-sm btn-resume-utama">Simpan Rujukan Internal</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Kartu 2: Rujukan Eksternal (hanya tampil bila kondisi pulang Dirujuk atau sudah tersimpan) --}}
    <div class="ralan-card mt-3" data-kartu-rujukan-eksternal @unless($tampilEksternal) hidden @endunless>
        <div class="ralan-card-head flex-wrap gap-2">
            <span class="d-flex align-items-center gap-2 flex-wrap">
                <i class="fas fa-truck-medical text-success" aria-hidden="true"></i>
                <span>Rujukan Eksternal (RS / Faskes Lain)</span>
                @if($eksternal)
                    <span class="resume-status resume-status-ok">Tersimpan</span>
                @endif
            </span>
            @if($bolehMenulis && !$eksternal)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-eksternal-tambah>
                    <i class="fas fa-plus me-1" aria-hidden="true"></i>Buat Rujukan Eksternal
                </button>
            @endif
        </div>
        <div class="ralan-card-body">
            @if(!$eksternal)
                <p class="rujukan-kosong" data-rujukan-eksternal-kosong>Belum ada rujukan eksternal untuk kunjungan ini.</p>
            @else
                @php
                    $payloadEks = [
                        'tanggal_rujukan' => $eksternal->tanggal_rujukan?->format('Y-m-d') ?? '',
                        'nama_rs'         => $eksternal->nama_rs,
                        'poli_tujuan'     => (string) ($eksternal->poli_tujuan ?? ''),
                        'dokter_tujuan'   => (string) ($eksternal->dokter_tujuan ?? ''),
                        'diagnosa'        => $eksternal->diagnosa,
                        'deskripsi'       => $eksternal->deskripsi,
                        'terapi'          => (string) ($eksternal->terapi ?? ''),
                        'penunjang'       => (string) ($eksternal->penunjang ?? ''),
                    ];
                @endphp
                <article class="rujukan-item">
                    <div class="rujukan-item-kepala">
                        <span class="rujukan-poli-badge">{{ $eksternal->nama_rs }}</span>
                        <span class="rujukan-meta">
                            Tgl rujukan {{ $eksternal->tanggal_rujukan?->format('d/m/Y') }}
                            @if($eksternal->poli_tujuan) · {{ $eksternal->poli_tujuan }}@endif
                            @if($eksternal->dokter_tujuan) · {{ $eksternal->dokter_tujuan }}@endif
                            · {{ $eksternal->dokter->nm_dokter ?? $eksternal->kd_dokter }}
                        </span>
                        <div class="rujukan-item-aksi">
                            <a href="{{ route('rujukan.eksternal.pdf', $safeNoRawat) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Cetak PDF</a>
                            @if($bolehMenulis)
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-eksternal-edit data-item="{{ json_encode($payloadEks) }}">Edit</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-rujukan-hapus data-url="{{ route('rujukan.eksternal.destroy', $safeNoRawat) }}" data-judul="Hapus rujukan ke {{ $eksternal->nama_rs }}?">Hapus</button>
                            @endif
                        </div>
                    </div>
                    <dl class="rujukan-ringkas">
                        <dt>Diagnosa</dt><dd>{{ $eksternal->diagnosa }}</dd>
                        <dt>Deskripsi</dt><dd>{{ $eksternal->deskripsi }}</dd>
                        @if(trim((string) $eksternal->terapi) !== '')
                            <dt>Terapi</dt><dd>{{ $eksternal->terapi }}</dd>
                        @endif
                        @if(trim((string) $eksternal->penunjang) !== '')
                            <dt>Penunjang</dt><dd>{{ $eksternal->penunjang }}</dd>
                        @endif
                    </dl>
                </article>
            @endif

            @if($bolehMenulis)
                <datalist id="datalist-rs-rujukan">
                    @foreach($saranRs as $rs)
                        <option value="{{ $rs }}"></option>
                    @endforeach
                </datalist>
                <form class="rujukan-form" data-form-rujukan-eksternal hidden novalidate>
                    <input type="hidden" name="no_rawat" value="{{ $noRawat }}">
                    <h4 class="rujukan-form-judul" data-form-judul>Buat Rujukan Eksternal</h4>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="re-tgl-{{ $safeNoRawat }}">Tanggal Rujukan</label>
                            <input type="date" name="tanggal_rujukan" id="re-tgl-{{ $safeNoRawat }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold" for="re-rs-{{ $safeNoRawat }}">Nama Rumah Sakit / Faskes Tujuan</label>
                            <input type="text" name="nama_rs" id="re-rs-{{ $safeNoRawat }}" list="datalist-rs-rujukan" maxlength="150" class="form-control form-control-sm" placeholder="Ketik atau pilih nama RS tujuan..." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="re-poli-{{ $safeNoRawat }}">Poli Tujuan <span class="rujukan-opsional">(opsional)</span></label>
                            <input type="text" name="poli_tujuan" id="re-poli-{{ $safeNoRawat }}" maxlength="100" class="form-control form-control-sm" placeholder="Mis. Poli Bedah Saraf atau IGD">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="re-dokter-{{ $safeNoRawat }}">Dokter Tujuan <span class="rujukan-opsional">(opsional)</span></label>
                            <input type="text" name="dokter_tujuan" id="re-dokter-{{ $safeNoRawat }}" maxlength="100" class="form-control form-control-sm" placeholder="Mis. dr. Nama Dokter, Sp.BS">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="re-diagnosa-{{ $safeNoRawat }}">Diagnosa</label>
                            <textarea name="diagnosa" id="re-diagnosa-{{ $safeNoRawat }}" data-batas="500" class="form-control form-control-sm" rows="2" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="re-deskripsi-{{ $safeNoRawat }}">Deskripsi / Alasan Rujukan</label>
                            <textarea name="deskripsi" id="re-deskripsi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3" placeholder="Tulis alasan merujuk, kondisi klinis, dan tindakan yang sudah dilakukan..." required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="re-terapi-{{ $safeNoRawat }}">Terapi <span class="rujukan-opsional">(opsional)</span></label>
                            <textarea name="terapi" id="re-terapi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="re-penunjang-{{ $safeNoRawat }}">Penunjang <span class="rujukan-opsional">(opsional)</span></label>
                            <textarea name="penunjang" id="re-penunjang-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                        </div>
                    </div>

                    <div class="rujukan-form-aksi">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-batal>Batal</button>
                        <button type="submit" class="btn btn-sm btn-resume-utama">Simpan Rujukan Eksternal</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
