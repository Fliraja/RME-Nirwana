<div class="row ralan-resep">
    <div class="col-md-12">
        {{-- Nav pills Non-Racikan vs Racikan --}}
        <ul class="nav nav-pills mb-3 bg-light p-2 rounded" id="pills-tab-resep" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active btn-sm" id="pills-umum-tab" data-bs-toggle="pill" data-bs-target="#resep-umum" type="button" role="tab">
                    <i class="fas fa-pills me-1 text-primary"></i> Obat Non-Racikan (Reguler)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-sm" id="pills-racikan-tab" data-bs-toggle="pill" data-bs-target="#resep-racikan" type="button" role="tab">
                    <i class="fas fa-mortar-pestle me-1 text-success"></i> Obat Racikan
                </button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContentResep">
            {{-- SUBTAB 1: NON RACIKAN --}}
            <div class="tab-pane fade show active" id="resep-umum" role="tabpanel">
                <div class="ralan-card mb-3">
                    <div class="ralan-card-head">
                        <span class="fw-bold text-dark"><i class="fas fa-pills me-2 text-primary"></i>Form Resep Obat Non-Racikan (Ranap)</span>
                    </div>
                    <div class="ralan-card-body">
                        <div id="formResepObat">
                            @csrf
                            <input type="hidden" name="no_rawat" value="{{ $pasien->no_rawat }}">

                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="small fw-semibold text-muted">Nama Obat (Ketik untuk cari)</label>
                                    <select name="kode_obat" class="kd_obat_ajax"></select>
                                </div>
                                <div class="col-md-2">
                                    <label class="small fw-semibold text-muted">Jumlah</label>
                                    <input type="number" name="jumlah" class="form-control form-control-sm" value="1" min="1">
                                </div>
                                <div class="col-md-4">
                                    <label class="small fw-semibold text-muted" for="ranap-aturan-obat">Aturan Pakai</label>
                                    <select name="aturan_pakai" id="ranap-aturan-obat" class="select2-aturan">
                                        <option value=""></option>
                                        @foreach($masterAturan as $atp)
                                            <option value="{{ $atp->aturan }}">{{ $atp->aturan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1 d-grid">
                                    <button type="button" id="btnTambahObat" class="btn btn-success btn-sm" title="Tambah ke daftar" aria-label="Tambah obat ke daftar">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive mt-3">
                                <table class="table table-sm align-middle mb-2">
                                    <thead>
                                        <tr class="small text-muted">
                                            <th>Obat</th>
                                            <th style="width: 90px;">Jumlah</th>
                                            <th>Aturan Pakai</th>
                                            <th style="width: 44px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="staging-obat" data-cols="4" data-empty="Belum ada obat dipilih">
                                        <tr class="staging-empty"><td colspan="4" class="text-center text-muted small py-2">Belum ada obat dipilih</td></tr>
                                    </tbody>
                                </table>
                            </div>

                            <button type="button" id="btnSimpanResepObat" class="btn btn-primary btn-sm w-100">
                                <i class="fas fa-save me-1"></i> Simpan Resep Obat Ranap
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SUBTAB 2: OBAT RACIKAN --}}
            <div class="tab-pane fade" id="resep-racikan" role="tabpanel">
                <div class="ralan-card mb-3">
                    <div class="ralan-card-head">
                        <span class="fw-bold text-dark"><i class="fas fa-mortar-pestle me-2 text-success" aria-hidden="true"></i>Resep racikan</span>
                    </div>
                    @include('partials.racikan_form', [
                        'idAwal' => 'ranap', 'metodeRacik' => $masterMetode, 'aturanPakai' => $masterAturan->pluck('aturan'),
                    ])
                </div>
            </div>
        </div>

        {{-- BAGIAN 2: SEMUA RESEP DOKTER KUNJUNGAN INI (resep terbuka bisa lintas hari) --}}
        <div class="ralan-card mb-4">
            <div class="ralan-card-head">
                <span class="fw-bold text-dark">
                    <i class="fas fa-clipboard-list me-1 text-primary"></i> Resep Dokter Kunjungan Ini
                </span>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="reloadRanapTable('resep')">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
            </div>
            <div class="ralan-card-body p-0">
                <div id="resep-table-container">
                    @include('ranap.tabs.partials.resep_table')
                </div>
            </div>
        </div>

        {{-- BAGIAN 3: RIWAYAT REALISASI PEMBERIAN OBAT DI BANGSAL (HASIL) --}}
        <div class="ralan-card">
            <div class="ralan-card-head">
                <span class="fw-bold text-dark">
                    <i class="fas fa-syringe me-2 text-primary"></i>Riwayat Pemberian Obat di Ruang Perawatan (Realisasi Bangsal)
                </span>
                <span class="badge bg-light text-success border">
                    <i class="fas fa-check-circle me-1"></i> Data Real-Time Perawat
                </span>
            </div>
            <div class="ralan-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small">
                                <th style="width: 50px;">No</th>
                                <th style="width: 130px;">Waktu Diberikan</th>
                                <th>Nama Obat / Terapi</th>
                                <th style="width: 100px;">Jumlah</th>
                                <th style="width: 100px;">Satuan</th>
                                <th>Biaya Satuan</th>
                                <th>Total Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayatPemberian as $idx => $pemberian)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td class="small">
                                        <span class="fw-bold text-dark">{{ \Carbon\Carbon::parse($pemberian->tgl_perawatan)->translatedFormat('d/m/Y') }}</span>
                                        <small class="text-muted d-block">{{ $pemberian->jam }}</small>
                                    </td>
                                    <td class="small fw-semibold text-primary">
                                        <i class="fas fa-capsules me-1"></i> {{ $pemberian->nama_brng }}
                                    </td>
                                    <td class="small fw-bold">{{ $pemberian->jml }}</td>
                                    <td class="small text-muted">{{ $pemberian->kode_sat }}</td>
                                    <td class="small">Rp {{ number_format($pemberian->biaya_obat, 0, ',', '.') }}</td>
                                    <td class="small fw-bold">Rp {{ number_format($pemberian->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center p-4 text-muted">
                                        <i class="fas fa-pills fa-3x mb-2 d-block text-secondary" style="opacity: 0.3;"></i>
                                        Belum ada riwayat obat yang tercatat telah diberikan kepada pasien di bangsal.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
