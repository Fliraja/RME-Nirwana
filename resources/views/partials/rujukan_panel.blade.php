@php
    $safeNoRawat = str_replace('/', '-', $noRawat);
    $bagian = $bagian ?? 'semua';
    $tampilBlokInternal = $bagian === 'semua' || $bagian === 'internal';
    $tampilBlokEksternal = $bagian === 'semua' || $bagian === 'eksternal';
    $poliTerpakai = $internal->pluck('kd_poli_tujuan')->all();
    $adaPoliTersisa = $daftarPoli->contains(fn ($p) => !in_array($p->kd_poli, $poliTerpakai, true));
    $jenisAktif = ($eksternal && $internal->isEmpty()) ? 'eksternal' : 'internal';
    $sembunyiKartuInternalRanap = $bagian === 'internal' && $internal->isEmpty();
@endphp

<div class="rujukan-panel"
     data-rujukan-panel
     data-bagian="{{ $bagian }}"
     data-no-rawat="{{ $noRawat }}"
     data-url-panel="{{ route('rujukan.panel', ['no_rawat' => $safeNoRawat, 'bagian' => $bagian]) }}"
     data-url-internal="{{ route('rujukan.internal.store') }}"
     data-url-eksternal="{{ route('rujukan.eksternal.store') }}"
     data-ada-internal="{{ $internal->isNotEmpty() ? '1' : '0' }}"
     data-ada-eksternal="{{ $eksternal ? '1' : '0' }}"
     data-autofill="{{ json_encode($autofill ?? []) }}">

    @if($bagian === 'semua')
        <div class="rujukan-jenis" role="radiogroup" aria-label="Jenis rujukan">
            <label class="rujukan-jenis-pilihan {{ $jenisAktif === 'internal' ? 'aktif' : '' }}">
                <input type="radio" class="form-check-input mt-0" data-rujukan-jenis="internal" @checked($jenisAktif === 'internal')>
                <span>Rujukan Internal (Antar Poli)</span>
                @if($internal->isNotEmpty())
                    <span class="resume-status resume-status-ok">{{ $internal->count() }} poli</span>
                @endif
            </label>
            <label class="rujukan-jenis-pilihan {{ $jenisAktif === 'eksternal' ? 'aktif' : '' }}">
                <input type="radio" class="form-check-input mt-0" data-rujukan-jenis="eksternal" @checked($jenisAktif === 'eksternal')>
                <span>Rujukan Eksternal (RS / Faskes Lain)</span>
                @if($eksternal)
                    <span class="resume-status resume-status-ok">Tersimpan</span>
                @endif
            </label>
        </div>
    @endif

    @if($tampilBlokInternal)
        @if($sembunyiKartuInternalRanap && $bolehMenulis && $adaPoliTersisa)
            <div data-rujukan-ranap-pemicu>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-internal-tambah>
                    <i class="fas fa-plus me-1" aria-hidden="true"></i>Rujukan internal antar poli
                </button>
            </div>
        @endif
        <div class="rujukan-kotak" data-kartu-rujukan-internal @if(($bagian === 'semua' && $jenisAktif !== 'internal') || $sembunyiKartuInternalRanap) hidden @endif>
            <div class="rujukan-kotak-kepala">
                <span class="d-flex align-items-center gap-2 flex-wrap">
                    <i class="fas fa-hospital-user text-success" aria-hidden="true"></i>
                    <span class="fw-semibold">Rujukan Internal Antar Poli</span>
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
            <div class="rujukan-kotak-badan">
                @if($internal->isEmpty())
                    <p class="rujukan-kosong">Belum ada rujukan internal untuk kunjungan ini.</p>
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
                    {{-- Memakai div + data-rujukan-field (tanpa name) agar tidak bentrok dengan form Resume induk. --}}
                    <div class="rujukan-form" data-form-rujukan-internal hidden>
                        <input type="hidden" data-rujukan-field="no_rawat" value="{{ $noRawat }}">
                        <input type="hidden" data-rujukan-field="id" value="">
                        <h4 class="rujukan-form-judul" data-form-judul>Buat Rujukan Internal</h4>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold" for="ri-poli-{{ $safeNoRawat }}">Poli Tujuan</label>
                                <select data-rujukan-field="kd_poli_tujuan" id="ri-poli-{{ $safeNoRawat }}" class="form-select form-select-sm">
                                    <option value="">Pilih poliklinik tujuan...</option>
                                    @foreach($daftarPoli as $poli)
                                        <option value="{{ $poli->kd_poli }}" data-terpakai="{{ in_array($poli->kd_poli, $poliTerpakai, true) ? '1' : '0' }}">{{ trim($poli->nm_poli) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold" for="ri-diagnosa-{{ $safeNoRawat }}">Diagnosa</label>
                                <textarea data-rujukan-field="diagnosa" id="ri-diagnosa-{{ $safeNoRawat }}" data-batas="500" class="form-control form-control-sm" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="ri-deskripsi-{{ $safeNoRawat }}">Deskripsi / Alasan Rujukan</label>
                                <textarea data-rujukan-field="deskripsi" id="ri-deskripsi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3" placeholder="Tulis alasan rujukan atau evaluasi yang diminta ke poli tujuan..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="ri-terapi-{{ $safeNoRawat }}">Terapi <span class="rujukan-opsional">(opsional)</span></label>
                                <textarea data-rujukan-field="terapi" id="ri-terapi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="ri-penunjang-{{ $safeNoRawat }}">Penunjang <span class="rujukan-opsional">(opsional)</span></label>
                                <textarea data-rujukan-field="penunjang" id="ri-penunjang-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="rujukan-form-aksi">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-batal>Batal</button>
                            <button type="button" class="btn btn-sm btn-resume-utama" data-rujukan-simpan="internal">Simpan Rujukan Internal</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if($tampilBlokEksternal)
        <div class="rujukan-kotak" data-kartu-rujukan-eksternal @if($bagian === 'semua' && $jenisAktif !== 'eksternal') hidden @endif>
            <div class="rujukan-kotak-kepala">
                <span class="d-flex align-items-center gap-2 flex-wrap">
                    <i class="fas fa-truck-medical text-success" aria-hidden="true"></i>
                    <span class="fw-semibold">Rujukan Eksternal (RS / Faskes Lain)</span>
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
            <div class="rujukan-kotak-badan">
                @if(!$eksternal)
                    <p class="rujukan-kosong">Belum ada surat rujukan eksternal untuk kunjungan ini.</p>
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
                    <div class="rujukan-form" data-form-rujukan-eksternal hidden>
                        <input type="hidden" data-rujukan-field="no_rawat" value="{{ $noRawat }}">
                        <h4 class="rujukan-form-judul" data-form-judul>Buat Rujukan Eksternal</h4>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold" for="re-tgl-{{ $safeNoRawat }}">Tanggal Rujukan</label>
                                <input type="date" data-rujukan-field="tanggal_rujukan" id="re-tgl-{{ $safeNoRawat }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold" for="re-rs-{{ $safeNoRawat }}">Nama Rumah Sakit / Faskes Tujuan</label>
                                <select data-rujukan-field="nama_rs" data-rujukan-rs-select id="re-rs-{{ $safeNoRawat }}" class="form-select form-select-sm" placeholder="Cari atau ketik nama RS tujuan...">
                                    <option value="">Cari atau ketik nama RS tujuan...</option>
                                    @foreach($saranRs as $rs)
                                        <option value="{{ $rs }}">{{ $rs }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="re-poli-{{ $safeNoRawat }}">Poli Tujuan <span class="rujukan-opsional">(opsional)</span></label>
                                <input type="text" data-rujukan-field="poli_tujuan" id="re-poli-{{ $safeNoRawat }}" maxlength="100" class="form-control form-control-sm" placeholder="Mis. Poli Bedah Saraf atau IGD">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="re-dokter-{{ $safeNoRawat }}">Dokter Tujuan <span class="rujukan-opsional">(opsional)</span></label>
                                <input type="text" data-rujukan-field="dokter_tujuan" id="re-dokter-{{ $safeNoRawat }}" maxlength="100" class="form-control form-control-sm" placeholder="Mis. dr. Nama Dokter, Sp.BS">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="re-diagnosa-{{ $safeNoRawat }}">Diagnosa</label>
                                <textarea data-rujukan-field="diagnosa" id="re-diagnosa-{{ $safeNoRawat }}" data-batas="500" class="form-control form-control-sm" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="re-deskripsi-{{ $safeNoRawat }}">Deskripsi / Alasan Rujukan</label>
                                <textarea data-rujukan-field="deskripsi" id="re-deskripsi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3" placeholder="Tulis alasan merujuk, kondisi klinis, dan tindakan yang sudah dilakukan..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="re-terapi-{{ $safeNoRawat }}">Terapi <span class="rujukan-opsional">(opsional)</span></label>
                                <textarea data-rujukan-field="terapi" id="re-terapi-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="re-penunjang-{{ $safeNoRawat }}">Penunjang <span class="rujukan-opsional">(opsional)</span></label>
                                <textarea data-rujukan-field="penunjang" id="re-penunjang-{{ $safeNoRawat }}" data-batas="1500" class="form-control form-control-sm" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="rujukan-form-aksi">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-rujukan-batal>Batal</button>
                            <button type="button" class="btn btn-sm btn-resume-utama" data-rujukan-simpan="eksternal">Simpan Rujukan Eksternal</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
