/* Ralan core JS — dipisah dari resources/views/ralan/index.blade.php.
 * Route & CSRF disuntik dari blade lewat window.RALAN (lihat bootstrap inline di index.blade.php).
 * Variabel global: currentNoRawat, currentSafeNoRawat (didefinisikan di bootstrap). */


function ralanUrl(path) {
    const base = (window.RALAN && window.RALAN.baseUrl) ? window.RALAN.baseUrl.replace(/\/+$/, '') : '';
    return base + (path.startsWith('/') ? path : '/' + path);
}

function tampilkanError(message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: message
        });
    } else if (typeof swal !== 'undefined') {
        swal("Gagal!", message, "error");
    } else {
        alert(message);
    }
}

function tampilkanSukses(message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: message,
            timer: 1500,
            showConfirmButton: false
        });
    } else if (typeof swal !== 'undefined') {
        swal("Berhasil!", message, "success");
    } else {
        alert(message);
    }
}

/* ===== Tom Select helpers (pengganti Select2) ===== */
/* Opsi barang dari /ralan/search-obat membawa tingkat stok apotek; barang habis tidak bisa dipilih (disabled). */
function renderOpsiBarang(data, escape) {
    if (!data.tingkat) return '<div>' + escape(data.text) + '</div>';
    var ikon = { aman: 'fa-circle-check', tipis: 'fa-triangle-exclamation', habis: 'fa-ban' }[data.tingkat] || '';
    return '<div class="opsi-barang">' +
        '<span class="opsi-barang-nama">' + escape(data.text) + '</span>' +
        '<span class="stok-badge stok-' + escape(data.tingkat) + '"><i class="fas ' + ikon + '" aria-hidden="true"></i> ' + escape(data.label) + '</span>' +
        '</div>';
}

function initRemoteSelect(selector, opts) {
    var el = document.querySelector(selector);
    if (!el) return null;
    if (el.tomselect) el.tomselect.destroy();
    var minLen = opts.minLen || 2;
    return new TomSelect(el, {
        valueField: 'id',
        labelField: 'text',
        searchField: opts.obat ? CariObat.searchField : 'text',
        sortField: opts.obat ? CariObat.sortField : [{ field: 'urut', direction: 'asc' }, { field: '$score' }],
        render: { option: renderOpsiBarang, no_results: TeksPilihan.tidakDitemukan(opts.daftar || 'daftar') },
        maxItems: opts.multiple ? null : 1,
        maxOptions: 50,
        loadThrottle: 200,
        placeholder: opts.placeholder || 'Ketik untuk mencari...',
        plugins: opts.multiple ? ['remove_button'] : [],
        load: function(query, callback) {
            if (query.length < minLen) return callback();
            if (opts.obat) return CariObat.muat(this, opts.url, query, callback);
            if (opts.segarkan) this.clearOptions(); // buang opsi pencarian lama supaya tidak ikut cocok dengan kata baru
            var params = new URLSearchParams({ search: query });
            if (opts.withNoRawat) params.append('no_rawat', currentNoRawat);
            fetch(opts.url + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(json) { callback(json); })
                .catch(function() { callback(); });
        },
        shouldLoad: function(q) { return q.length >= minLen; },
        onItemAdd: function(value, $item) {
            if (typeof opts.onItemAdd === 'function') {
                var data = this.options[value] || { id: value, text: value };
                opts.onItemAdd(data, this);
            }
        }
    });
}

function clearRemoteSelect(selector) {
    var el = document.querySelector(selector);
    if (el && el.tomselect) el.tomselect.clear();
}

var loadedTabs = {
    soap: false,
    vital: false,
    lab: false,
    radiologi: false,
    resep: false,
    resume: false
};

var loadingTabs = {
    soap: false,
    vital: false,
    lab: false,
    radiologi: false,
    resep: false,
    resume: false
};

// Reload paksa saat tab masih dimuat: tandai, lalu jalankan sekali setelah selesai.
var pendingTabs = {};

function tundaReload(tab, forceReload) {
    if (forceReload) pendingTabs[tab] = true;
}

function jalankanReloadTertunda(tab, loader) {
    if (!pendingTabs[tab]) return;
    pendingTabs[tab] = false;
    loader(true);
}

var penungguSoap = [];

function selesaikanPenungguSoap(berhasil) {
    if (loadingTabs.soap || pendingTabs.soap) return;
    var antrean = penungguSoap.splice(0);
    for (var i = 0; i < antrean.length; i++) {
        if (berhasil && $('#formSoap').length > 0) {
            antrean[i].resolve();
        } else {
            antrean[i].reject();
        }
    }
}

function pastikanSoap() {
    var d = $.Deferred();
    if (currentNoRawat === "") {
        return d.reject().promise();
    }
    if ($('#formSoap').length > 0 && !loadingTabs.soap && !pendingTabs.soap) {
        return d.resolve().promise();
    }
    penungguSoap.push(d);
    loadSoap();
    return d.promise();
}

function loadSoap(forceReload = false) {
    if (currentNoRawat === "") return;
    if (loadedTabs.soap && !forceReload) return;
    if (loadingTabs.soap) return tundaReload('soap', forceReload);

    if (!loadedTabs.soap) {
        $('#content-soap').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><p>Memuat Form SOAP...</p></div>');
    }

    loadingTabs.soap = true;
    var berhasil = false;
    var url = ralanUrl('/ralan/soap/' + currentSafeNoRawat);
    $.get(url, function(data) {
        $('#content-soap').html(data);
        loadedTabs.soap = true;
        loadingTabs.soap = false;
        berhasil = true;
    }).fail(function(xhr) {
        console.error('[RALAN] Failed SOAP:', xhr.status, xhr.statusText, xhr.responseText);
        loadingTabs.soap = false;
        if (!loadedTabs.soap) $('#content-soap').html('<div class="alert alert-danger">Gagal memuat form SOAP (HTTP ' + xhr.status + ').</div>');
    }).always(function() {
        jalankanReloadTertunda('soap', loadSoap);
        selesaikanPenungguSoap(berhasil);
    });
}

function loadVital(forceReload = false) {
    if (currentNoRawat === "") return;
    if (loadedTabs.vital && !forceReload) return;
    if (loadingTabs.vital) return tundaReload('vital', forceReload);

    if (!loadedTabs.vital) {
        $('#content-vital-sign').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><p>Memuat Form Vital Sign...</p></div>');
    }

    loadingTabs.vital = true;
    var url = ralanUrl('/ralan/get-vital-pasien/' + currentSafeNoRawat);
    $.get(url, function(data) {
        $('#content-vital-sign').html(data);
        loadedTabs.vital = true;
        loadingTabs.vital = false;
    }).fail(function(xhr) {
        console.error('[RALAN] Failed Vital:', xhr.status, xhr.statusText, xhr.responseText);
        loadingTabs.vital = false;
        if (!loadedTabs.vital) $('#content-vital-sign').html('<div class="alert alert-danger">Gagal memuat form Vital Sign (HTTP ' + xhr.status + ').</div>');
    }).always(function() {
        jalankanReloadTertunda('vital', loadVital);
    });
}

function loadResep(forceReload = false) {
    if (currentNoRawat === "") return;
    if (loadedTabs.resep && !forceReload) return;
    if (loadingTabs.resep) return tundaReload('resep', forceReload);

    if (!loadedTabs.resep) {
        $('#content-resep').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><p>Memuat data resep...</p></div>');
    }

    loadingTabs.resep = true;
    var url = ralanUrl('/ralan/get-resep-pasien/' + currentSafeNoRawat);
    $.ajax({
        url: url,
        method: 'GET',
        success: function(data) {
            $('#content-resep').html(data);
            loadedTabs.resep = true;
            loadingTabs.resep = false;
            setTimeout(function() {
                initSelect2();
                window.Racikan && Racikan.pasang(document.getElementById('ralan-form-racikan'), {
                    noRawat: currentNoRawat,
                    urlSimpan: window.RALAN.routes.storeResepRacikan,
                    urlCariObat: window.RALAN.routes.searchObat,
                    setelahTersimpan: function (res) {
                        tampilkanSukses(res.message || 'Resep racikan berhasil disimpan');
                        reloadResepTable();
                    }
                });
                pasangResepKetik();
            }, 100);
        },
        error: function(xhr) {
            console.error('[RALAN] Failed Resep:', xhr.status, xhr.statusText, xhr.responseText);
            loadingTabs.resep = false;
            if (!loadedTabs.resep) $('#content-resep').html('<div class="alert alert-danger">Gagal memuat data resep (HTTP ' + xhr.status + ').</div>');
        },
        complete: function() {
            jalankanReloadTertunda('resep', loadResep);
        }
    });
}

function pasangResepKetik() {
    var ketik = ResepKetik.pasang(document.getElementById('ralan-resep-ketik'), {
        noRawat: currentNoRawat,
        urlKatalog: window.RALAN.routes.katalogObat,
        urlSimpan: window.RALAN.routes.storeResepKetikan,
        setelahTersimpan: function (res) {
            tampilkanSukses(res.message);
            reloadResepTable();
        },
        setelahGagal: tampilkanError
    });
    if (!ketik) return;

    // Dokter yang terbiasa mengetik tidak perlu memindah sub-tab di setiap pasien.
    var KUNCI = 'resep-subtab';
    $('#pills-tab-resep [data-bs-toggle="pill"]').on('shown.bs.tab', function () {
        try { localStorage.setItem(KUNCI, this.id); } catch (e) { /* localStorage tidak tersedia */ }
    });
    $('#pills-ketik-tab').on('show.bs.tab', ketik.buka);
    var terakhir = null;
    try { terakhir = localStorage.getItem(KUNCI); } catch (e) { /* localStorage tidak tersedia */ }
    var tombol = terakhir && document.getElementById(terakhir);
    if (tombol) bootstrap.Tab.getOrCreateInstance(tombol).show();
}

function loadFormLab(forceReload = false) {
    if (currentNoRawat === "") return;
    if (loadedTabs.lab && !forceReload) return;
    if (loadingTabs.lab) return tundaReload('lab', forceReload);

    if (!loadedTabs.lab) {
        $('#content-lab').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><p>Memuat Form Permintaan Lab...</p></div>');
    }

    loadingTabs.lab = true;
    var url = ralanUrl('/ralan/get-lab-pasien/' + currentSafeNoRawat);
    $.ajax({
        url: url,
        method: 'GET',
        success: function(data) {
            $('#content-lab').html(data);
            loadedTabs.lab = true;
            loadingTabs.lab = false;
            setTimeout(function() { initSelect2Lab(); }, 100);
        },
        error: function(xhr) {
            console.error('[RALAN] Failed Lab:', xhr.status, xhr.statusText, xhr.responseText);
            loadingTabs.lab = false;
            if (!loadedTabs.lab) $('#content-lab').html('<div class="alert alert-danger">Gagal memuat form permintaan lab (HTTP ' + xhr.status + ').</div>');
        },
        complete: function() {
            jalankanReloadTertunda('lab', loadFormLab);
        }
    });
}

function loadFormRadiologi(forceReload = false) {
    if (currentNoRawat === "") return;
    if (loadedTabs.radiologi && !forceReload) return;
    if (loadingTabs.radiologi) return tundaReload('radiologi', forceReload);

    if (!loadedTabs.radiologi) {
        $('#content-radiologi').html('<div class="text-center p-5"><div class="spinner-border text-info"></div><p>Memuat Form Permintaan Radiologi...</p></div>');
    }

    loadingTabs.radiologi = true;
    var url = ralanUrl('/ralan/get-radiologi-pasien/' + currentSafeNoRawat);
    $.ajax({
        url: url,
        method: 'GET',
        success: function(data) {
            $('#content-radiologi').html(data);
            loadedTabs.radiologi = true;
            loadingTabs.radiologi = false;
            setTimeout(function() { initSelect2Radiologi(); }, 100);
        },
        error: function(xhr) {
            console.error('[RALAN] Failed Radiologi:', xhr.status, xhr.statusText, xhr.responseText);
            loadingTabs.radiologi = false;
            if (!loadedTabs.radiologi) $('#content-radiologi').html('<div class="alert alert-danger">Gagal memuat form permintaan radiologi (HTTP ' + xhr.status + ').</div>');
        },
        complete: function() {
            jalankanReloadTertunda('radiologi', loadFormRadiologi);
        }
    });
}

/* ===== Resume medis ralan ===== */
function loadResume(forceReload = false, pakaiTerbaru = false) {
    if (currentNoRawat === "") return;
    if (loadedTabs.resume && !forceReload) return;
    if (loadingTabs.resume) return tundaReload('resume', forceReload);

    $('#content-resume').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><p>Memuat resume...</p></div>');
    loadingTabs.resume = true;
    var url = ralanUrl('/ralan/resume/' + currentSafeNoRawat) + (pakaiTerbaru ? '?pakai=terbaru' : '');
    $.get(url)
        .done(function(html) {
            $('#content-resume').html(html);
            loadedTabs.resume = true;
            nomoriBarisResume();
        })
        .fail(function(xhr) {
            loadedTabs.resume = false;
            $('#content-resume').html(
                '<div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2">' +
                '<span>Resume belum bisa disusun (HTTP ' + xhr.status + ').</span>' +
                '<button type="button" class="btn btn-sm btn-outline-danger" id="btn-resume-coba-lagi">Coba lagi</button></div>');
        })
        .always(function() {
            loadingTabs.resume = false;
            jalankanReloadTertunda('resume', loadResume);
        });
}

// Data sumber berubah di tab lain: resume dimuat ulang saat tab dibuka lagi.
function tandaiResumeBasi() { loadedTabs.resume = false; }

function barisResumeHtml(nama, nilai) {
    var $baris = $(
        '<div class="resume-baris">' +
        '<span class="resume-baris-label"></span>' +
        '<input type="text" class="form-control form-control-sm" maxlength="80">' +
        '<div class="btn-group btn-group-sm" role="group">' +
        '<button type="button" class="btn btn-outline-secondary resume-naik" aria-label="Naikkan">↑</button>' +
        '<button type="button" class="btn btn-outline-secondary resume-turun" aria-label="Turunkan">↓</button>' +
        '<button type="button" class="btn btn-outline-danger resume-hapus" aria-label="Hapus baris">✕</button>' +
        '</div></div>');
    $baris.find('input').attr('name', nama + '[]').val(nilai || '');
    return $baris;
}

function nomoriBarisResume() {
    $('.resume-daftar').each(function() {
        var $daftar = $(this);
        var maks = parseInt($daftar.data('maks'), 10);
        var $baris = $daftar.children('.resume-baris');
        $baris.each(function(i) {
            var label = i === 0 ? 'Utama' : 'Sekunder ' + i;
            $(this).find('.resume-baris-label').text(label).toggleClass('utama', i === 0);
            $(this).find('input').attr('aria-label', ($daftar.data('nama') === 'diagnosa' ? 'Diagnosis ' : 'Prosedur ') + label.toLowerCase());
        });
        $daftar.nextAll('.resume-tambah').first().prop('disabled', $baris.length >= maks);
    });
}

function tampilkanErrorResume($form, errors) {
    $.each(errors, function(kunci, pesan) {
        var cocok = kunci.match(/^(\w+)\.(\d+)$/);
        var $el = cocok ? $form.find('[name="' + cocok[1] + '[]"]').eq(parseInt(cocok[2], 10)) : $form.find('[name="' + kunci + '"]').not(':hidden').first();
        if (!$el.length) return;
        $el.addClass('is-invalid');
        var $setelah = $el.closest('.resume-baris').length ? $el.closest('.resume-baris') : $el;
        $('<div class="invalid-feedback d-block resume-err"></div>').text(pesan[0]).insertAfter($setelah);
    });
}

// --- Fragment-only table reloads (no form re-fetch, no Tom Select re-init) ---
var ralanTables = {
    soap:      { url: '/ralan/table/soap/',          target: '#ralan-soap-table' },
    vital:     { url: '/ralan/table/vital/',         target: '#ralan-vital-table' },
    lab:       { url: '/ralan/get-lab-table/',       target: '#tabel-riwayat-lab' },
    radiologi: { url: '/ralan/get-radiologi-table/', target: '#tabel-riwayat-rad' },
    resep:     { url: '/ralan/get-resep-table/',     target: '#tabel-resep-container' }
};
var ralanTableXhr = {};

function reloadRalanTable(nama) {
    var cfg = ralanTables[nama];
    if (currentNoRawat === "" || !cfg || !$(cfg.target).length) return;

    // Tabel sumber resume dimuat ulang hanya sesudah simpan/hapus.
    if (['soap', 'vital', 'resep', 'lab', 'radiologi'].indexOf(nama) !== -1) tandaiResumeBasi();

    // Simpan/hapus beruntun: batalkan request lama agar respons terakhir yang tampil.
    if (ralanTableXhr[nama]) ralanTableXhr[nama].abort();

    var req = $.get(ralanUrl(cfg.url + currentSafeNoRawat))
        .done(function(html) { $(cfg.target).html(html); })
        .fail(function(xhr, status) {
            if (status !== 'abort') tampilkanError('Gagal memuat ulang tabel (HTTP ' + xhr.status + ').');
        })
        .always(function() {
            if (ralanTableXhr[nama] === req) ralanTableXhr[nama] = null;
        });
    ralanTableXhr[nama] = req;
}

function reloadLabTable() { reloadRalanTable('lab'); }
function reloadRadiologiTable() { reloadRalanTable('radiologi'); }
function reloadResepTable() { reloadRalanTable('resep'); }

function kosongkanStaging(tbody) {
    var $tbody = $(tbody);
    if (!$tbody.length) return;
    var cols = $tbody.data('cols') || 3;
    var empty = $tbody.data('empty') || 'Belum ada data';
    $tbody.html('<tr class="staging-empty"><td colspan="' + cols + '" class="text-center text-muted small py-2">' + empty + '</td></tr>');
}

function clearStagingObat() { kosongkanStaging('#staging-obat'); }

function tambahBarisStagingObat(item) {
    var kode = String(item.kode || '');
    var nama = String(item.nama || kode);
    var satuan = String(item.satuan || '');
    var jumlah = item.jumlah != null ? String(item.jumlah) : '1';
    var aturan = item.aturan != null ? String(item.aturan) : '';

    $('#staging-obat .staging-empty').remove();

    var $tr = $('<tr>').attr('data-kode', kode).attr('data-nama', nama);
    $('<td>').addClass('small').text(nama).appendTo($tr);

    var $wadahJumlah = $('<div>').addClass('d-flex align-items-center gap-1');
    $('<input>')
        .attr({ type: 'number', min: '0.01', step: 'any', 'aria-label': 'Jumlah ' + nama })
        .addClass('form-control form-control-sm staging-jumlah')
        .val(jumlah)
        .appendTo($wadahJumlah);
    if (satuan !== '') {
        $('<span>').addClass('text-muted small text-nowrap').text(satuan).appendTo($wadahJumlah);
    }
    $('<td>').addClass('small').append($wadahJumlah).appendTo($tr);

    var $inputAturan = $('<input>')
        .attr({
            type: 'text',
            maxlength: '150',
            list: 'ralan-datalist-aturan',
            placeholder: 'Isi aturan pakai...',
            'aria-label': 'Aturan pakai ' + nama
        })
        .addClass('form-control form-control-sm staging-aturan')
        .val(aturan);
    $('<td>').addClass('small').append($inputAturan).appendTo($tr);

    var $btnHapus = $('<button>')
        .attr({ type: 'button', 'aria-label': 'Hapus ' + nama + ' dari daftar' })
        .addClass('btn btn-sm btn-outline-danger border-0 staging-remove')
        .append($('<i>').addClass('fas fa-times').attr('aria-hidden', 'true'));
    $('<td>').addClass('text-center').append($btnHapus).appendTo($tr);

    $('#staging-obat').append($tr);
    return $tr;
}

function initSelect2() {
    initRemoteSelect('.kd_obat_ajax', {
        url: window.RALAN.routes.searchObat,
        obat: true,
        multiple: false,
        minLen: 3,
        daftar: 'daftar obat',
        placeholder: 'Ketik Nama Obat / Kode Obat...'
    });
    AturanPakai.pasang(document.querySelector('.select2-aturan'));
}

function initSelect2Lab() {
    initRemoteSelect('#select-lab', {
        url: window.RALAN.routes.searchLab,
        multiple: true,
        withNoRawat: true,
        daftar: 'daftar pemeriksaan lab',
        placeholder: 'Cari Pemeriksaan Lab...',
        segarkan: true,
        // Butir template diganti tag paketnya; handler change #select-lab lalu melewati paket yang sedang dimuat.
        onItemAdd: function(data, ts) {
            LabSubItem.pilihButir(ts, data.id, document.getElementById('list-template-checkbox'), ralanUrl('/ralan/get-templates-lab'));
        }
    });
}

function initSelect2Radiologi() {
    initRemoteSelect('#select-rad', {
        url: window.RALAN.routes.searchRadiologi,
        multiple: true,
        withNoRawat: true,
        daftar: 'daftar pemeriksaan radiologi',
        placeholder: 'Cari Pemeriksaan Radiologi...'
    });
}

function hapusObat(no_resep, kode_brng) {

    if (typeof Swal !== 'undefined') {
        SwalHapus.fire({
            title: 'Hapus obat ini?',
            text: "Data akan dihapus secara permanen",
            confirmButtonText: 'Ya, Hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                prosesHapusObat(no_resep, kode_brng);
            }
        });
    } else {
        if (confirm('Hapus obat ini?')) {
            prosesHapusObat(no_resep, kode_brng);
        }
    }
}

function prosesHapusObat(no_resep, kode_brng) {
    $.ajax({
        url: ralanUrl('/ralan/delete-resep-obat/' + no_resep + '/' + kode_brng),
        method: 'POST',
        data: {
            _token: window.RALAN.csrf,
            _method: 'DELETE'
        },
        success: function(response) {

            var isSuccess = false;
            if (response.status === 'success' ||
                response.status === 'success-obat' ||
                response.success === true ||
                response.message === 'Item resep berhasil dihapus') {
                isSuccess = true;
            }

            if(isSuccess) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: response.message || 'Data berhasil dihapus',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        reloadResepTable();
                    });
                } else if (typeof swal !== 'undefined') {
                    swal("Terhapus!", response.message || 'Data berhasil dihapus', "success");
                    setTimeout(function() {
                        reloadResepTable();
                    }, 1000);
                } else {
                    alert('Data berhasil dihapus');
                    reloadResepTable();
                }
            } else {
                tampilkanError(response.message || "Gagal menghapus obat");
            }
        },
        error: function(xhr) {
            console.error('Delete error:', xhr);
            var errorMsg = "Gagal menghapus obat";

            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            } else if (xhr.status === 404) {
                errorMsg = "Data tidak ditemukan";
            } else if (xhr.status === 500) {
                errorMsg = "Terjadi kesalahan server";
            }

            tampilkanError(errorMsg);
        }
    });
}

function hapusRacikan(no_resep, no_racik) {

    if (typeof Swal !== 'undefined') {
        SwalHapus.fire({
            title: 'Hapus Racikan ini?',
            text: "Data akan dihapus secara permanen",
            confirmButtonText: 'Ya, Hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                prosesHapusRacikan(no_resep, no_racik);
            }
        });
    } else {
        if (confirm('Hapus racikan ini?')) {
            prosesHapusRacikan(no_resep, no_racik);
        }
    }
}

function prosesHapusRacikan(no_resep, no_racik) {
    $.ajax({
        url: ralanUrl('/ralan/delete-resep-racikan/' + no_resep + '/' + no_racik),
        method: 'POST',
        data: {
            _token: window.RALAN.csrf,
            _method: 'DELETE'
        },
        success: function(response) {

            var isSuccess = false;
            if (response.status === 'success' ||
                response.status === 'success-hapus-racikan' ||
                response.success === true ||
                response.message === 'Item resep berhasil dihapus') {
                isSuccess = true;
            }

            if(isSuccess) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Terhapus!',
                        text: response.message || 'Data berhasil dihapus',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function() {
                        reloadResepTable();
                    });
                } else if (typeof swal !== 'undefined') {
                    swal("Terhapus!", response.message || 'Data berhasil dihapus', "success");
                    setTimeout(function() {
                        reloadResepTable();
                    }, 1000);
                } else {
                    alert('Data berhasil dihapus');
                    reloadResepTable();
                }
            } else {
                tampilkanError(response.message || "Gagal menghapus obat");
            }
        },
        error: function(xhr) {
            console.error('Delete error:', xhr);
            var errorMsg = "Gagal menghapus obat";

            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            } else if (xhr.status === 404) {
                errorMsg = "Data tidak ditemukan";
            } else if (xhr.status === 500) {
                errorMsg = "Terjadi kesalahan server";
            }

            tampilkanError(errorMsg);
        }
    });
}

function hapusLab(noorder, kd_jenis_prw = null, id_template = null) {
    let title = 'Hapus Order?';
    let text = "Seluruh pemeriksaan dalam nomor order ini akan dihapus.";
    let url = ralanUrl(`/ralan/delete-lab/${noorder}`);

    if (kd_jenis_prw && !id_template) {
        title = 'Hapus Pemeriksaan?';
        text = "Jenis pemeriksaan ini dan detailnya akan dihapus.";
        url += `/${kd_jenis_prw}`;
    } else if (id_template) {
        title = 'Hapus Item?';
        text = "Hanya item pemeriksaan ini yang akan dihapus.";
        url += `/${kd_jenis_prw}/${id_template}`;
    }

    SwalHapus.fire({
        title: title,
        text: text,
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: url,
                method: 'POST',
                data: { _token: window.RALAN.csrf, _method: 'DELETE' },
                success: function(res) {
                    tampilkanSukses(res.message);
                    reloadLabTable();
                },
                error: function(xhr) {
                    tampilkanError(xhr.responseJSON?.message || "Gagal menghapus.");
                }
            });
        }
    });
}

function hapusRadiologi(noorder, kd_jenis_prw = null) {
    let title = 'Hapus Order?';
    let text = "Seluruh pemeriksaan dalam nomor order ini akan dihapus.";
    let url = ralanUrl(`/ralan/delete-radiologi/${noorder}`);

    if (kd_jenis_prw) {
        title = 'Hapus Pemeriksaan?';
        text = "Jenis pemeriksaan ini akan dihapus dari order.";
        url += `/${kd_jenis_prw}`;
    }

    SwalHapus.fire({
        title: title,
        text: text,
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: url,
                method: 'POST',
                data: {
                    _token: window.RALAN.csrf,
                    _method: 'DELETE'
                },
                success: function(res) {
                    tampilkanSukses(res.message);
                    reloadRadiologiTable();
                },
                error: function(xhr) {
                    tampilkanError(xhr.responseJSON?.message || "Gagal menghapus.");
                }
            });
        }
    });
}

function resetFormUmum() {
    var form = $('#formResepObat');
    clearRemoteSelect('.kd_obat_ajax');
    form.find('input[name="jumlah"]').val('1');
    clearRemoteSelect('.select2-aturan');
}

$('a[href="#pemeriksaan-soap"]').on('shown.bs.tab', function (e) {
    loadSoap();
});

$('a[href="#pemeriksaan-vital-sign"]').on('shown.bs.tab', function (e) {
    loadVital();
});

$('a[href="#resep"]').on('shown.bs.tab', function (e) {
    loadResep();
});

$('a[href="#permintaan-lab"]').on('shown.bs.tab', function (e) {
    loadFormLab();
});

$('a[href="#permintaan-radiologi"]').on('shown.bs.tab', function (e) {
    loadFormRadiologi();
});

$('a[href="#resume"]').on('shown.bs.tab', function () {
    loadResume();
});

$(document).ready(function() {

    $(document).on('submit', '#formSoap', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        var originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: window.RALAN.routes.soapSimpan,
            method: 'POST',
            data: form.serialize(),
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                tampilkanSukses(res.message || 'Data SOAP berhasil disimpan');
                if (res.kfr && window.KfrRalan) window.KfrRalan.tandaiTersimpan(res.kfr);
                // SOAP & TTV berbagi satu baris pemeriksaan_ralan: kedua tabel ikut berubah.
                reloadRalanTable('soap');
                reloadRalanTable('vital');
                $('#soap-resume-hint').remove();
                $('#soap-salin-hint').remove();
                if (['disusun', 'tetap', 'terverifikasi'].indexOf(res.resume) !== -1) {
                    var pesan = res.resume === 'terverifikasi'
                        ? 'Resume sudah diverifikasi. Buka untuk cek data baru.'
                        : 'Resume disusun dari SOAP ini.';
                    $('<div id="soap-resume-hint" class="resume-banner" role="status"></div>')
                        .append($('<span></span>').text(pesan))
                        .append('<button type="button" class="btn btn-sm btn-resume-utama" id="btn-lihat-resume">Lihat Resume</button>')
                        .insertAfter(form);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalText);
                if (xhr.status === 422 && xhr.responseJSON && tampilkanGalatIsian(form[0], xhr.responseJSON.errors)) {
                    tampilkanError('SOAP belum disimpan. Perbaiki isian yang ditandai merah.');
                    return;
                }
                tampilkanError(xhr.responseJSON?.message || 'Gagal menyimpan SOAP.');
            }
        });
    });

    $(document).on('submit', '#formVital', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        var originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: window.RALAN.routes.vitalSimpan,
            method: 'POST',
            data: form.serialize(),
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                tampilkanSukses(res.message || 'Data Vital Sign berhasil disimpan');
                reloadRalanTable('vital');
                reloadRalanTable('soap');
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalText);
                if (xhr.status === 422 && xhr.responseJSON && tampilkanGalatIsian(form[0], xhr.responseJSON.errors)) {
                    tampilkanError('Vital sign belum disimpan. Perbaiki isian yang ditandai merah.');
                    return;
                }
                tampilkanError(xhr.responseJSON?.message || 'Gagal menyimpan Vital Sign.');
            }
        });
    });

    // Klik baris tabel riwayat vital sign ralan untuk mengisi form input
    $(document).on('click', '#tableVitalRalan tbody tr.vital-row-item', function(e) {
        if ($(e.target).closest('button, .btn, a').length) return;
        var vital = $(this).data('vital');
        if (!vital) return;

        var form = $('#formVital');
        form.find('input[name="tensi"]').val(vital.tensi || '');
        form.find('input[name="suhu_tubuh"]').val(vital.suhu_tubuh || '');
        form.find('input[name="nadi"]').val(vital.nadi || '');
        form.find('input[name="respirasi"]').val(vital.respirasi || '');
        form.find('input[name="tinggi"]').val(vital.tinggi || '');
        form.find('input[name="berat"]').val(vital.berat || '');
        form.find('input[name="spo2"]').val(vital.spo2 || '');
        form.find('input[name="gcs"]').val(vital.gcs || '');
        form.find('input[name="alergi"]').val(vital.alergi || '');
        if (vital.kesadaran) {
            form.find('select[name="kesadaran"]').val(vital.kesadaran);
        }

        $('#tableVitalRalan tbody tr').removeClass('table-primary');
        $(this).addClass('table-primary');

        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true
            });
            Toast.fire({
                icon: 'info',
                title: 'Data Vital Sign disalin ke form input'
            });
        }
    });

    // Tambah obat ke daftar staging (belum simpan)
    $(document).on('click', '#btnTambahObat', function() {
        var form = $('#formResepObat');
        var obatEl = document.querySelector('.kd_obat_ajax');
        var obatTs = obatEl ? obatEl.tomselect : null;
        var kode = obatTs ? obatTs.getValue() : '';
        var jumlah = form.find('input[name="jumlah"]').val();
        var aturanEl = document.querySelector('.select2-aturan');
        var aturan = (aturanEl && aturanEl.tomselect) ? aturanEl.tomselect.getValue() : form.find('select[name="aturan_pakai"]').val();

        if (!kode) { tampilkanError('Silakan pilih obat terlebih dahulu.'); return; }
        if (!jumlah || parseFloat(jumlah) <= 0) { tampilkanError('Jumlah obat harus lebih dari 0.'); return; }
        if (!aturan) { tampilkanError('Silakan isi aturan pakai.'); return; }
        if ($('#staging-obat tr[data-kode]').filter(function() { return $(this).attr('data-kode') === kode; }).length) {
            tampilkanError('Obat sudah ada di daftar.');
            return;
        }

        var opsi = obatTs && obatTs.options[kode] ? obatTs.options[kode] : {};
        tambahBarisStagingObat({
            kode: kode,
            nama: opsi.text || kode,
            satuan: opsi.satuan || '',
            jumlah: jumlah,
            aturan: aturan
        });

        resetFormUmum();
    });

    $(document).on('input', '#staging-obat .staging-jumlah, #staging-obat .staging-aturan', function() {
        $(this).removeClass('is-invalid');
    });

    // Simpan semua obat non-racikan sekaligus
    $(document).on('click', '#btnSimpanResepObat', function() {
        var rows = $('#staging-obat tr[data-kode]');
        if (!rows.length) { tampilkanError('Belum ada obat di daftar.'); return; }

        var obat = [];
        var valid = true;
        rows.each(function() {
            var $row = $(this);
            var nama = $row.attr('data-nama') || $row.attr('data-kode');
            var $jumlah = $row.find('.staging-jumlah');
            var $aturan = $row.find('.staging-aturan');
            var jumlah = String($jumlah.val() || '').trim();
            var aturan = String($aturan.val() || '').trim();

            if (!(parseFloat(jumlah) > 0)) {
                $jumlah.addClass('is-invalid').trigger('focus');
                tampilkanError('Jumlah untuk ' + nama + ' harus lebih dari 0.');
                valid = false;
                return false;
            }
            if (aturan === '') {
                $aturan.addClass('is-invalid').trigger('focus');
                tampilkanError('Isi aturan pakai untuk ' + nama + ' sebelum menyimpan.');
                valid = false;
                return false;
            }
            if (aturan.length > 150) {
                $aturan.addClass('is-invalid').trigger('focus');
                tampilkanError('Aturan pakai untuk ' + nama + ' paling banyak 150 karakter.');
                valid = false;
                return false;
            }

            obat.push({
                kode_obat: $row.attr('data-kode'),
                jumlah: jumlah,
                aturan_pakai: aturan
            });
        });
        if (!valid) return;

        var btn = $(this);
        var original = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: window.RALAN.routes.storeResepObat,
            method: 'POST',
            data: {
                _token: window.RALAN.csrf,
                no_rawat: $('#formResepObat input[name="no_rawat"]').val(),
                obat: obat
            },
            success: function(res) {
                btn.prop('disabled', false).html(original);
                tampilkanSukses(res.message || 'Resep obat berhasil disimpan');
                $('#resep-salin-hint').remove();
                clearStagingObat();
                reloadResepTable();
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(original);
                tampilkanError(xhr.responseJSON?.message || 'Gagal menyimpan resep.');
            }
        });
    });

    /* Sub-item paket lab mengikuti pilihan pemeriksaan (public/js/lab-subitem.js). */
    $(document).on('change', '#select-lab', function() {
        var el = this;
        var dipilih = $(el).val() || [];
        var wadah = document.getElementById('list-template-checkbox');
        $(wadah).find('.lab-subitem-grup').each(function() {
            if (dipilih.indexOf(this.dataset.kd) === -1) this.remove();
        });
        dipilih.forEach(function(kd) {
            var opsi = el.tomselect && el.tomselect.options[kd];
            LabSubItem.muat(wadah, ralanUrl('/ralan/get-templates-lab'), kd, opsi ? opsi.text : kd, function(k) {
                return ($(el).val() || []).indexOf(k) !== -1;
            });
        });
        $('#detail-pemeriksaan-placeholder').toggle(dipilih.length === 0);
    });

    $(document).on('click', '#btnSimpanLab', function(e) {
        e.preventDefault();

        let btn = $(this);
        let formContainer = $('#formPermintaanLab');
        let wadahSub = document.getElementById('list-template-checkbox');

        let data = {
            _token: $('meta[name="csrf-token"]').attr('content') || window.RALAN.csrf,
            no_rawat: formContainer.find('input[name="no_rawat"]').val(),
            kd_jenis_prw: $('#select-lab').val(),
            diagnosa_klinis: formContainer.find('textarea[name="diagnosa_klinis"]').val(),
            informasi_tambahan: formContainer.find('textarea[name="informasi_tambahan"]').val(),
            detail_lab: LabSubItem.kumpulkan(wadahSub)
        };

        if (!data.kd_jenis_prw || data.kd_jenis_prw.length === 0) {
            tampilkanError("Pilih minimal satu pemeriksaan lab.");
            return;
        }
        let paketKosong = LabSubItem.paketKosong(wadahSub);
        if (paketKosong) {
            tampilkanError(LabSubItem.pesanKosong(paketKosong));
            return;
        }

        let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengirim...');

        $.ajax({
            url: window.RALAN.routes.storeLab,
            method: "POST",
            data: data,
            success: function(res) {

                btn.prop('disabled', false).html(originalText);

                tampilkanSukses(res.message || 'Permintaan lab berhasil disimpan');

                clearRemoteSelect('#select-lab');
                formContainer.find('textarea').val('');
                $('#list-template-checkbox').empty();
                $('#detail-pemeriksaan-placeholder').show();

                reloadLabTable();
            },
            error: function(xhr) {
                console.error('=== LAB SAVE ERROR ===');
                console.error('Response:', xhr.responseText);

                btn.prop('disabled', false).html(originalText);

                let errorMsg = "Terjadi kesalahan saat menyimpan.";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMsg = "Data yang diinput tidak valid";
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        let errors = xhr.responseJSON.errors;
                        errorMsg += ":\n" + Object.values(errors).flat().join("\n");
                    }
                }

                tampilkanError(errorMsg);
            }
        });
    });

    $(document).on('click', '#btnSimpanRad', function(e) {
        e.preventDefault();

        let btn = $(this);
        let formContainer = $('#formPermintaanRad'); // ID div utama radiologi

        let data = {
            _token: $('meta[name="csrf-token"]').attr('content') || window.RALAN.csrf,
            no_rawat: formContainer.find('input[name="no_rawat"]').val(),
            kd_jenis_prw_rad: $('#select-rad').val(),
            diagnosa_klinis: formContainer.find('textarea[name="diagnosa_klinis"]').val(),
            informasi_tambahan: formContainer.find('textarea[name="informasi_tambahan"]').val()
        };

        if (!data.kd_jenis_prw_rad || data.kd_jenis_prw_rad.length === 0) {
            tampilkanError("Pilih minimal satu pemeriksaan radiologi.");
            return;
        }

        let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Mengirim...');

        $.ajax({
            url: window.RALAN.routes.storeRadiologi,
            method: "POST",
            data: data,
            success: function(res) {
                btn.prop('disabled', false).html(originalText);

                tampilkanSukses(res.message || 'Permintaan radiologi berhasil disimpan');

                clearRemoteSelect('#select-rad');
                formContainer.find('textarea').val('');

                reloadRadiologiTable();
            },
            error: function(xhr) {
                console.error('=== RADIOLOGI SAVE ERROR ===');
                btn.prop('disabled', false).html(originalText);
                tampilkanError(xhr.responseJSON?.message || "Gagal menyimpan permintaan radiologi.");
            }
        });
    });

    $(document).on('click', '#btn-lihat-resume', function() {
        $('a[href="#resume"]').tab('show');
    });

    $(document).on('click', '#btn-resume-ke-soap', function() {
        $('a[href="#pemeriksaan-soap"]').tab('show');
    });

    $(document).on('click', '#btn-resume-coba-lagi', function() {
        loadResume(true);
    });

    $(document).on('click', '#btn-resume-perbarui', function() {
        loadResume(true, true);
    });

    $(document).on('click', '.resume-tambah', function() {
        var $daftar = $(this).prevAll('.resume-daftar').first();
        $daftar.append(barisResumeHtml($daftar.data('nama'), ''));
        nomoriBarisResume();
        $daftar.children('.resume-baris').last().find('input').trigger('focus');
    });

    $(document).on('click', '.resume-naik', function() {
        var $baris = $(this).closest('.resume-baris');
        $baris.prev('.resume-baris').before($baris);
        nomoriBarisResume();
        $baris.find('.resume-naik').trigger('focus');
    });

    $(document).on('click', '.resume-turun', function() {
        var $baris = $(this).closest('.resume-baris');
        $baris.next('.resume-baris').after($baris);
        nomoriBarisResume();
        $baris.find('.resume-turun').trigger('focus');
    });

    $(document).on('click', '.resume-hapus', function() {
        $(this).closest('.resume-baris').remove();
        nomoriBarisResume();
    });

    $(document).on('click', '.resume-chip', function() {
        var teks = $(this).data('teks');
        var $daftar = $('#resume-prosedur');
        var $kosong = $daftar.find('input').filter(function() { return !this.value.trim(); }).first();
        if ($kosong.length) {
            $kosong.val(teks);
        } else if ($daftar.children('.resume-baris').length < parseInt($daftar.data('maks'), 10)) {
            $daftar.append(barisResumeHtml('prosedur', teks));
        } else {
            tampilkanError('Prosedur maksimal 4 baris.');
            return;
        }
        $(this).remove();
        nomoriBarisResume();
    });

    $(document).on('change', '#formResumeRalan input[name="tindak_lanjut"]', function() {
        var nilai = $(this).val();
        $('.resume-tl-pilihan').removeClass('aktif');
        $(this).closest('.resume-tl-pilihan').addClass('aktif');
        $('#resume-tl-kontrol').toggleClass('d-none', nilai !== 'kontrol');
        $('#resume-tl-ket').toggleClass('d-none', nilai !== 'dirujuk' && nilai !== 'aps');
        $('#resume-tl-ket-label').text(nilai === 'dirujuk' ? 'Nama RS / faskes tujuan' : 'Alasan (opsional)');
    });

    $(document).on('click', '.resume-ubah', function() {
        var $baris = $(this).closest('.resume-salinan');
        $baris.find('.resume-salinan-teks').addClass('d-none');
        $baris.find('textarea').removeClass('d-none').trigger('focus');
        $(this).addClass('d-none');
    });

    $(document).on('submit', '#formResumeRalan', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        var asli = $btn.html();
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.resume-err').remove();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({ url: window.RALAN.routes.resumeVerifikasi, method: 'POST', data: $form.serialize() + '&_token=' + encodeURIComponent(window.RALAN.csrf) })
            .done(function(res) {
                tampilkanSukses(res.message || 'Resume diverifikasi dan disimpan.');
                loadResume(true);
            })
            .fail(function(xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    tampilkanErrorResume($form, xhr.responseJSON.errors);
                }
                tampilkanError((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan resume.');
            })
            .always(function() {
                $btn.prop('disabled', false).html(asli);
            });
    });

    $(document).on('click', '.staging-remove', function() {
        var tbody = $(this).closest('tbody');
        $(this).closest('tr').remove();
        if (tbody.find('tr[data-kode]').length === 0) {
            var cols = tbody.data('cols') || 3;
            var empty = tbody.data('empty') || 'Kosong';
            tbody.append('<tr class="staging-empty"><td colspan="' + cols + '" class="text-center text-muted small py-2">' + empty + '</td></tr>');
        }
    });

    // Background preloading removed to prevent server bottleneck.
    // Tabs will load instantly via lazy loading when clicked.

    // Hook klik nama pasien BPJS: tandai jam periksa perawat secepat mungkin sebelum redirect
    $(document).on('click', '.pasien-link', function(e) {
        const href = $(this).attr('href');
        const noRawat = $(this).data('no-rawat');
        const kdPj = $(this).data('kd-pj');

        if (kdPj === 'BPJ' && window.RALAN && window.RALAN.routes && window.RALAN.routes.tandaiPerawat) {
            e.preventDefault();
            try {
                fetch(window.RALAN.routes.tandaiPerawat, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': window.RALAN.csrf
                    },
                    body: JSON.stringify({ no_rawat: noRawat, kd_pj: kdPj }),
                    keepalive: true
                }).catch(function() {});
            } catch (err) {}

            window.location.href = href;
        }
    });

});


window.hapusObat = hapusObat;
window.hapusRacikan = hapusRacikan;
window.hapusLab = hapusLab;
window.hapusRadiologi = hapusRadiologi;
window.resetFormUmum = resetFormUmum;
