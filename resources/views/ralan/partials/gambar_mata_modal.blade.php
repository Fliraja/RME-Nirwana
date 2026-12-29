<div class="modal fade" id="modalGambarMata" tabindex="-1" aria-labelledby="modalGambarMataJudul" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalGambarMataJudul">Gambar Mata Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="gm-status" data-gm-status role="status" hidden></div>
                <div class="gm-toolbar" role="toolbar" aria-label="Alat gambar mata">
                    <button type="button" class="btn btn-sm gm-alat aktif" data-gm-pen aria-pressed="true">
                        <i class="fas fa-pen me-1" aria-hidden="true"></i> Pen
                    </button>
                    <button type="button" class="btn btn-sm gm-alat" data-gm-undo aria-label="Undo (Ctrl+Z)" title="Undo (Ctrl+Z)" disabled>
                        <i class="fas fa-rotate-left" aria-hidden="true"></i> Undo
                    </button>
                    <button type="button" class="btn btn-sm gm-alat" data-gm-redo aria-label="Redo (Ctrl+Y)" title="Redo (Ctrl+Y)" disabled>
                        <i class="fas fa-rotate-right" aria-hidden="true"></i> Redo
                    </button>
                    <button type="button" class="btn btn-sm gm-alat aktif" data-gm-template aria-pressed="true">
                        Sembunyikan Template
                    </button>
                    <button type="button" class="btn btn-sm gm-alat gm-alat-hapus" data-gm-clear>
                        <i class="fas fa-eraser me-1" aria-hidden="true"></i> Clear
                    </button>
                    <label class="gm-kontrol" for="gm-warna">
                        <span>Warna</span>
                        <input type="color" id="gm-warna" class="gm-warna" value="#000000" aria-label="Warna coretan">
                    </label>
                    <label class="gm-kontrol" for="gm-tebal">
                        <span>Tebal</span>
                        <select id="gm-tebal" class="form-select form-select-sm gm-tebal" aria-label="Ketebalan garis">
                            <option value="1">1 px</option>
                            <option value="3" selected>3 px</option>
                            <option value="5">5 px</option>
                            <option value="8">8 px</option>
                        </select>
                    </label>
                </div>

                <div class="gm-kanvas-wadah">
                    <canvas id="gm-kanvas" width="800" height="500" class="gm-kanvas"></canvas>
                </div>

                <div class="mt-3">
                    <label for="gm-keterangan" class="form-label fw-semibold small text-muted">Keterangan</label>
                    <textarea id="gm-keterangan" class="form-control" rows="3" maxlength="1000" placeholder="Keterangan hasil pemeriksaan mata..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <input type="hidden" id="gm-no-rawat" value="">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-resume-utama" data-gm-simpan>
                    <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan Gambar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalLihatGambarMata" tabindex="-1" aria-labelledby="modalLihatGambarMataJudul" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalLihatGambarMataJudul">Lihat Gambar Mata Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="gm-status" data-gm-lihat-status role="status" hidden></div>
                <div class="gm-lihat-wadah">
                    <img id="gm-lihat-img" src="" alt="Hasil pemeriksaan gambar mata" class="gm-lihat-img" hidden>
                </div>
                <dl class="gm-meta mt-3">
                    <dt>Keterangan</dt>
                    <dd id="gm-lihat-keterangan">-</dd>
                    <dt>Nama Pasien</dt>
                    <dd id="gm-lihat-nama">-</dd>
                    <dt>No. RM</dt>
                    <dd id="gm-lihat-rm">-</dd>
                    <dt>Tanggal Lahir</dt>
                    <dd id="gm-lihat-lahir">-</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <a id="gm-cetak-pdf" href="#" target="_blank" rel="noopener" class="btn btn-resume-utama" hidden>
                    <i class="fas fa-print me-1" aria-hidden="true"></i> Cetak PDF
                </a>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
