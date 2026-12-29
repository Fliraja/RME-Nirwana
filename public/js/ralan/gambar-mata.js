(function ($) {
    'use strict';

    var LEBAR = 800;
    var TINGGI = 500;
    var MAKS_RIWAYAT = 50;

    var modalEl = document.getElementById('modalGambarMata');
    var modalLihatEl = document.getElementById('modalLihatGambarMata');
    var canvas = document.getElementById('gm-kanvas');
    if (!modalEl || !modalLihatEl || !canvas) return;

    var ctx = canvas.getContext('2d');
    var userCanvas = document.createElement('canvas');
    userCanvas.width = LEBAR;
    userCanvas.height = TINGGI;
    var userCtx = userCanvas.getContext('2d', { willReadFrequently: true });

    var templateImg = new Image();
    var templateSiap = false;
    templateImg.onload = function () {
        templateSiap = true;
        if (tampilTemplate) gambarUlang();
    };
    templateImg.src = (window.RALAN && window.RALAN.gambarMataTemplate) || '/img/eye_template.jpg';

    var sedangMenggambar = false;
    var pointerAktif = null;
    var tampilTemplate = false;
    var history = [];
    var redoStack = [];
    var sedangSimpan = false;

    var $status = $(modalEl).find('[data-gm-status]');
    var $statusLihat = $(modalLihatEl).find('[data-gm-lihat-status]');
    var $btnUndo = $(modalEl).find('[data-gm-undo]');
    var $btnRedo = $(modalEl).find('[data-gm-redo]');
    var $btnTemplate = $(modalEl).find('[data-gm-template]');
    var $btnSimpan = $(modalEl).find('[data-gm-simpan]');
    var $warna = $('#gm-warna');
    var $tebal = $('#gm-tebal');
    var $keterangan = $('#gm-keterangan');
    var $noRawat = $('#gm-no-rawat');

    function urlGambarMata(noRawat) {
        var base = (window.RALAN && window.RALAN.routes && window.RALAN.routes.gambarMataBase) || '/ralan/gambar-mata';
        return base + '/' + encodeURIComponent(String(noRawat).replace(/\//g, '-'));
    }

    function urlSimpanGambarMata() {
        return (window.RALAN && window.RALAN.routes && window.RALAN.routes.gambarMataStore) || '/ralan/gambar-mata';
    }

    function setStatus($el, teks, galat) {
        if (!teks) {
            $el.attr('hidden', true).text('').removeClass('gm-status-galat');
            return;
        }
        $el.removeAttr('hidden').text(teks).toggleClass('gm-status-galat', !!galat);
    }

    function perbaruiTombolRiwayat() {
        $btnUndo.prop('disabled', history.length === 0);
        $btnRedo.prop('disabled', redoStack.length === 0);
    }

    function perbaruiTombolTemplate() {
        $btnTemplate
            .text(tampilTemplate ? 'Sembunyikan Template' : 'Tampilkan Template')
            .attr('aria-pressed', tampilTemplate ? 'true' : 'false')
            .toggleClass('aktif', tampilTemplate);
    }

    function gambarUlang() {
        ctx.clearRect(0, 0, LEBAR, TINGGI);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, LEBAR, TINGGI);

        if (tampilTemplate && templateSiap) {
            ctx.save();
            ctx.globalAlpha = 0.3;
            ctx.drawImage(templateImg, 0, 0, LEBAR, TINGGI);
            ctx.restore();
        }

        ctx.drawImage(userCanvas, 0, 0);
    }

    function simpanSnapshot() {
        history.push(userCtx.getImageData(0, 0, LEBAR, TINGGI));
        if (history.length > MAKS_RIWAYAT) {
            history.shift();
        }
        redoStack = [];
        perbaruiTombolRiwayat();
    }

    function resetEditor() {
        sedangMenggambar = false;
        pointerAktif = null;
        history = [];
        redoStack = [];
        tampilTemplate = false;
        userCtx.clearRect(0, 0, LEBAR, TINGGI);
        $keterangan.val('');
        setStatus($status, '');
        perbaruiTombolTemplate();
        perbaruiTombolRiwayat();
        gambarUlang();
    }

    function koordinat(e) {
        var r = canvas.getBoundingClientRect();
        return {
            x: (e.clientX - r.left) * canvas.width / r.width,
            y: (e.clientY - r.top) * canvas.height / r.height
        };
    }

    canvas.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 && e.pointerType === 'mouse') return;
        e.preventDefault();
        simpanSnapshot();

        var pt = koordinat(e);
        sedangMenggambar = true;
        pointerAktif = e.pointerId;
        if (canvas.setPointerCapture) {
            try { canvas.setPointerCapture(e.pointerId); } catch (err) {}
        }

        userCtx.beginPath();
        userCtx.lineCap = 'round';
        userCtx.lineJoin = 'round';
        userCtx.strokeStyle = $warna.val() || '#000000';
        userCtx.lineWidth = parseInt($tebal.val(), 10) || 3;
        userCtx.moveTo(pt.x, pt.y);
        userCtx.lineTo(pt.x + 0.01, pt.y + 0.01);
        userCtx.stroke();
        gambarUlang();
    });

    canvas.addEventListener('pointermove', function (e) {
        if (!sedangMenggambar || e.pointerId !== pointerAktif) return;
        e.preventDefault();
        var pt = koordinat(e);
        userCtx.lineTo(pt.x, pt.y);
        userCtx.stroke();
        gambarUlang();
    });

    function selesaiGoresan(e) {
        if (!sedangMenggambar || (pointerAktif !== null && e.pointerId !== pointerAktif)) return;
        sedangMenggambar = false;
        pointerAktif = null;
        userCtx.closePath();
    }

    canvas.addEventListener('pointerup', selesaiGoresan);
    canvas.addEventListener('pointercancel', selesaiGoresan);

    function lakukanUndo() {
        if (history.length === 0) return;
        redoStack.push(userCtx.getImageData(0, 0, LEBAR, TINGGI));
        userCtx.putImageData(history.pop(), 0, 0);
        perbaruiTombolRiwayat();
        gambarUlang();
    }

    function lakukanRedo() {
        if (redoStack.length === 0) return;
        history.push(userCtx.getImageData(0, 0, LEBAR, TINGGI));
        userCtx.putImageData(redoStack.pop(), 0, 0);
        perbaruiTombolRiwayat();
        gambarUlang();
    }

    $btnUndo.on('click', lakukanUndo);
    $btnRedo.on('click', lakukanRedo);

    $btnTemplate.on('click', function () {
        tampilTemplate = !tampilTemplate;
        perbaruiTombolTemplate();
        gambarUlang();
    });

    $(modalEl).find('[data-gm-clear]').on('click', function () {
        simpanSnapshot();
        userCtx.clearRect(0, 0, LEBAR, TINGGI);
        gambarUlang();
    });

    document.addEventListener('keydown', function (e) {
        if (!modalEl.classList.contains('show')) return;
        var tag = document.activeElement ? document.activeElement.tagName : '';
        if (tag === 'TEXTAREA' || tag === 'INPUT' || tag === 'SELECT') return;
        if (!(e.ctrlKey || e.metaKey)) return;

        var kunci = String(e.key || '').toLowerCase();
        if (kunci === 'z' && !e.shiftKey) {
            e.preventDefault();
            lakukanUndo();
        } else if (kunci === 'y' || (kunci === 'z' && e.shiftKey)) {
            e.preventDefault();
            lakukanRedo();
        }
    });

    function perbaruiTombolSoap(noRawat) {
        $('[data-gambar-mata-aksi]').each(function () {
            var $wadah = $(this);
            if ($wadah.attr('data-no-rawat') !== noRawat) return;
            $wadah.empty()
                .append(
                    $('<button type="button" class="btn btn-outline-secondary" data-gm-buka="edit"></button>')
                        .html('<i class="fas fa-pen-to-square me-1" aria-hidden="true"></i> Edit Gambar')
                )
                .append(
                    $('<button type="button" class="btn btn-outline-secondary" data-gm-lihat></button>')
                        .html('<i class="fas fa-eye me-1" aria-hidden="true"></i> Lihat Gambar')
                );
        });
    }

    $(document).on('click', '[data-gm-buka]', function () {
        var mode = $(this).attr('data-gm-buka');
        var noRawat = $(this).closest('[data-gambar-mata-aksi]').attr('data-no-rawat') || '';
        if (!noRawat) return;

        resetEditor();
        $noRawat.val(noRawat);
        $('#modalGambarMataJudul').text(mode === 'edit' ? 'Edit Gambar Mata Pasien' : 'Buat Gambar Mata Pasien');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        if (mode !== 'edit') return;

        setStatus($status, 'Memuat gambar tersimpan...');
        fetch(urlGambarMata(noRawat), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal memuat data gambar (HTTP ' + res.status + ').');
            return res.json();
        }).then(function (data) {
            if (!data.ada || !data.url_coretan) {
                setStatus($status, '');
                return;
            }
            $keterangan.val(data.keterangan || '');
            tampilTemplate = !!data.template;
            perbaruiTombolTemplate();

            var img = new Image();
            img.onload = function () {
                userCtx.clearRect(0, 0, LEBAR, TINGGI);
                userCtx.drawImage(img, 0, 0, LEBAR, TINGGI);
                history = [];
                redoStack = [];
                perbaruiTombolRiwayat();
                gambarUlang();
                setStatus($status, '');
            };
            img.onerror = function () {
                setStatus($status, 'File coretan lama gagal dimuat.', true);
            };
            img.src = data.url_coretan;
        }).catch(function (err) {
            setStatus($status, err.message || 'Gagal memuat gambar.', true);
        });
    });

    $(document).on('click', '[data-gm-lihat]', function () {
        var noRawat = $(this).closest('[data-gambar-mata-aksi]').attr('data-no-rawat') || '';
        if (!noRawat) return;

        var $img = $('#gm-lihat-img');
        var $pdf = $('#gm-cetak-pdf');
        $img.attr('hidden', true).attr('src', '');
        $pdf.attr('hidden', true).attr('href', '#');
        $('#gm-lihat-keterangan, #gm-lihat-nama, #gm-lihat-rm, #gm-lihat-lahir').text('-');
        setStatus($statusLihat, 'Memuat gambar mata...');

        bootstrap.Modal.getOrCreateInstance(modalLihatEl).show();

        fetch(urlGambarMata(noRawat), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal memuat gambar mata (HTTP ' + res.status + ').');
            return res.json();
        }).then(function (data) {
            if (!data.ada || !data.url_gabung) {
                setStatus($statusLihat, 'Gambar mata belum tersedia.', true);
                return;
            }
            $('#gm-lihat-keterangan').text(data.keterangan && data.keterangan.trim() !== '' ? data.keterangan : '-');
            if (data.pasien) {
                $('#gm-lihat-nama').text(data.pasien.nama || '-');
                $('#gm-lihat-rm').text(data.pasien.no_rm || '-');
                $('#gm-lihat-lahir').text(data.pasien.tgl_lahir || '-');
            }
            if (data.url_pdf) {
                $pdf.attr('href', data.url_pdf).removeAttr('hidden');
            }
            $img.off('load error')
                .on('load', function () {
                    $img.removeAttr('hidden');
                    setStatus($statusLihat, '');
                })
                .on('error', function () {
                    setStatus($statusLihat, 'File gambar mata gagal dimuat.', true);
                })
                .attr('src', data.url_gabung);
        }).catch(function (err) {
            setStatus($statusLihat, err.message || 'Gagal memuat gambar mata.', true);
        });
    });

    $btnSimpan.on('click', function () {
        if (sedangSimpan) return;
        var noRawat = $noRawat.val();
        if (!noRawat) return;

        sedangSimpan = true;
        var labelAwal = $btnSimpan.html();
        $btnSimpan.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1" aria-hidden="true"></i> Menyimpan...');
        setStatus($status, '');

        userCanvas.toBlob(function (blob) {
            if (!blob) {
                sedangSimpan = false;
                $btnSimpan.prop('disabled', false).html(labelAwal);
                setStatus($status, 'Gagal menyiapkan file PNG dari kanvas.', true);
                return;
            }

            var fd = new FormData();
            fd.append('_token', (window.RALAN && window.RALAN.csrf) || '');
            fd.append('no_rawat', noRawat);
            fd.append('gambar', blob, 'gambar_mata.png');
            fd.append('keterangan', $keterangan.val() || '');
            fd.append('template', tampilTemplate ? '1' : '0');

            fetch(urlSimpanGambarMata(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    if (!res.ok) {
                        var pesan = json.message || 'Gagal menyimpan gambar mata (HTTP ' + res.status + ').';
                        if (json.errors) {
                            var pertama = Object.values(json.errors)[0];
                            if (Array.isArray(pertama) && pertama[0]) pesan = pertama[0];
                        }
                        throw new Error(pesan);
                    }
                    return json;
                });
            }).then(function (res) {
                perbaruiTombolSoap(noRawat);
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                if (typeof tampilkanSukses === 'function') {
                    tampilkanSukses(res.message || 'Gambar mata berhasil disimpan.');
                }
            }).catch(function (err) {
                var pesan = err.message || 'Gagal menyimpan gambar mata.';
                setStatus($status, pesan, true);
                if (typeof tampilkanError === 'function') {
                    tampilkanError(pesan);
                }
            }).finally(function () {
                sedangSimpan = false;
                $btnSimpan.prop('disabled', false).html(labelAwal);
            });
        }, 'image/png');
    });
})(jQuery);
