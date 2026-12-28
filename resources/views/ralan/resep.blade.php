<div class="row ralan-resep">
    <div class="col-md-12">
        @if($pesanKunci)
        @include('ralan.partials.kunci_ranap')
        @else
        @includeWhen($resepTerakhir, 'ralan.partials.salin_resep')
        <ul class="nav nav-tabs nav-pills mb-3 bg-light p-2 rounded" id="pills-tab-resep" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active btn-sm" id="pills-umum-tab" data-bs-toggle="pill" data-bs-target="#resep-umum" type="button" role="tab">
                    <i class="fas fa-pills me-1"></i> Obat Umum (Non-Racikan)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-sm" id="pills-racikan-tab" data-bs-toggle="pill" data-bs-target="#resep-racikan" type="button" role="tab">
                    <i class="fas fa-mortar-pestle me-1"></i> Obat Racikan
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-sm" id="pills-ketik-tab" data-bs-toggle="pill" data-bs-target="#resep-ketik" type="button" role="tab" aria-controls="resep-ketik" aria-selected="false">
                    <i class="fas fa-keyboard me-1" aria-hidden="true"></i> Ketik bebas
                </button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContentResep">
            <div class="tab-pane fade show active" id="resep-umum" role="tabpanel">
                <div class="ralan-card mb-3">
                    <div class="ralan-card-head">
                        <span><i class="fas fa-pills me-2 text-success"></i>Resep Obat (Non-Racikan)</span>
                    </div>
                    <div class="ralan-card-body">
                        <div id="formResepObat">
                            @csrf
                            <input type="hidden" name="no_rawat" value="{{ $pasien->no_rawat }}">

                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="small fw-semibold text-muted">Nama Obat</label>
                                    <select name="kode_obat" class="kd_obat_ajax"></select>
                                </div>
                                <div class="col-md-2">
                                    <label class="small fw-semibold text-muted">Jumlah</label>
                                    <input type="number" name="jumlah" class="form-control form-control-sm" value="1" min="1">
                                </div>
                                <div class="col-md-4">
                                    <label class="small fw-semibold text-muted" for="ralan-aturan-obat">Aturan Pakai</label>
                                    <select name="aturan_pakai" id="ralan-aturan-obat" class="select2-aturan">
                                        <option value=""></option>
                                        @foreach($masterAturan as $atp)
                                            <option value="{{ $atp->aturan }}">{{ $atp->aturan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1 d-grid">
                                    <button type="button" id="btnTambahObat" class="btn btn-success btn-sm" title="Tambah ke daftar">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>

                            <datalist id="ralan-datalist-aturan">
                                @foreach($masterAturan as $atp)
                                    <option value="{{ $atp->aturan }}"></option>
                                @endforeach
                            </datalist>

                            <div class="table-responsive mt-3">
                                <table class="table table-sm align-middle mb-2">
                                    <thead>
                                        <tr class="small text-muted">
                                            <th>Obat</th>
                                            <th style="width: 120px;">Jumlah</th>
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
                                <i class="fas fa-save me-1"></i> Simpan Semua Obat
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="resep-racikan" role="tabpanel">
                <div class="ralan-card mb-3">
                    <div class="ralan-card-head">
                        <span><i class="fas fa-mortar-pestle me-2 text-success" aria-hidden="true"></i>Resep racikan</span>
                    </div>
                    @include('partials.racikan_form', [
                        'idAwal' => 'ralan', 'metodeRacik' => $masterMetode, 'aturanPakai' => $masterAturan->pluck('aturan'),
                    ])
                </div>
            </div>

            <div class="tab-pane fade" id="resep-ketik" role="tabpanel" aria-labelledby="pills-ketik-tab">
                <div class="ralan-card mb-3">
                    <div class="ralan-card-head">
                        <span><i class="fas fa-keyboard me-2 text-success" aria-hidden="true"></i>Resep ketik bebas</span>
                    </div>
                    <div class="ralan-card-body">
                        @include('partials.resep_ketik', ['idAwal' => 'ralan', 'metodeRacik' => $masterMetode])
                    </div>
                </div>
            </div>
        </div>

        @endif

        <hr class="my-4">

        <div class="card border">
            <div class="card-header bg-light py-2 fw-semibold">
                <i class="fas fa-list-alt me-1"></i> Daftar Resep Pasien
            </div>
            <div class="card-body p-0">
                <div id="tabel-resep-container">
                    @include('ralan.resep_table') 
                </div>
            </div>
        </div>
    </div>
</div>