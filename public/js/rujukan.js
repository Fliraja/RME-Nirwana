/*
 * Kartu Rujukan Internal & Rujukan Eksternal pada Tab Resume Ralan dan Ranap.
 * Seluruh event terdelegasi di document agar tetap berjalan saat tab Resume dimuat via AJAX.
 */
(function () {
    'use strict';

    function csrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : ((window.RALAN && window.RALAN.csrf) || '');
    }

    function notif(ikon, teks) {
        if (ikon === 'success' && typeof window.tampilkanSukses === 'function') {
            window.tampilkanSukses(teks);
            return;
        }
        if (ikon === 'error' && typeof window.tampilkanError === 'function') {
            window.tampilkanError(teks);
            return;
        }
        if (window.Swal) {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: ikon,
                titleText: teks,
                showConfirmButton: false,
                timer: ikon === 'success' ? 2500 : 5000
            });
            return;
        }
        alert(teks);
    }

    function bacaJson(el, attr, bawaan) {
        try {
            return JSON.parse(el.getAttribute(attr) || '') || bawaan;
        } catch (e) {
            return bawaan;
        }
    }

    function isiField(form, nama, nilai) {
        var el = form.querySelector('[name="' + nama + '"]');
        if (!el) return;
        el.value = nilai == null ? '' : String(nilai);
        el.classList.remove('is-invalid');
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function bersihkanGalat(form) {
        form.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });
        form.querySelectorAll('.rujukan-galat').forEach(function (el) {
            el.remove();
        });
    }

    function tampilkanGalatValidasi(form, errors) {
        bersihkanGalat(form);
        var fokusPertama = null;
        Object.keys(errors || {}).forEach(function (nama) {
            var el = form.querySelector('[name="' + nama + '"]');
            var pesan = Array.isArray(errors[nama]) ? errors[nama][0] : String(errors[nama]);
            if (!el) return;
            el.classList.add('is-invalid');
            var p = document.createElement('div');
            p.className = 'invalid-feedback d-block rujukan-galat';
            p.textContent = pesan;
            el.parentNode.appendChild(p);
            if (!fokusPertama) fokusPertama = el;
        });
        if (fokusPertama) fokusPertama.focus();
    }

    function muatUlangPanel(panel) {
        var wadah = panel.closest('[data-rujukan-wadah]');
        var url = panel.getAttribute('data-url-panel');
        if (!wadah || !url) return Promise.resolve();

        return fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal memuat ulang daftar rujukan.');
            return res.text();
        }).then(function (html) {
            wadah.innerHTML = html;
        });
    }

    function aturOpsiPoli(form, kdPoliSedangEdit) {
        var select = form.querySelector('select[name="kd_poli_tujuan"]');
        if (!select) return;
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) return;
            var terpakai = opt.getAttribute('data-terpakai') === '1';
            opt.disabled = terpakai && opt.value !== kdPoliSedangEdit;
        });
    }

    document.addEventListener('click', function (e) {
        var tombolTambahInternal = e.target.closest('[data-rujukan-internal-tambah]');
        if (tombolTambahInternal) {
            var panel = tombolTambahInternal.closest('[data-rujukan-panel]');
            var form = panel && panel.querySelector('[data-form-rujukan-internal]');
            if (!form) return;

            var auto = bacaJson(panel, 'data-autofill', {});
            bersihkanGalat(form);
            aturOpsiPoli(form, '');
            form.querySelector('[data-form-judul]').textContent = 'Buat Rujukan Internal';
            isiField(form, 'id', '');
            isiField(form, 'kd_poli_tujuan', '');
            isiField(form, 'diagnosa', auto.diagnosa || '');
            isiField(form, 'deskripsi', '');
            isiField(form, 'terapi', auto.terapi || '');
            isiField(form, 'penunjang', auto.penunjang || '');
            form.hidden = false;
            var poliEl = form.querySelector('[name="kd_poli_tujuan"]');
            if (poliEl) poliEl.focus();
            return;
        }

        var tombolEditInternal = e.target.closest('[data-rujukan-internal-edit]');
        if (tombolEditInternal) {
            var panelEdit = tombolEditInternal.closest('[data-rujukan-panel]');
            var formEdit = panelEdit && panelEdit.querySelector('[data-form-rujukan-internal]');
            if (!formEdit) return;

            var item = bacaJson(tombolEditInternal, 'data-item', {});
            bersihkanGalat(formEdit);
            aturOpsiPoli(formEdit, item.kd_poli_tujuan || '');
            formEdit.querySelector('[data-form-judul]').textContent = 'Edit Rujukan Internal';
            isiField(formEdit, 'id', item.id || '');
            isiField(formEdit, 'kd_poli_tujuan', item.kd_poli_tujuan || '');
            isiField(formEdit, 'diagnosa', item.diagnosa || '');
            isiField(formEdit, 'deskripsi', item.deskripsi || '');
            isiField(formEdit, 'terapi', item.terapi || '');
            isiField(formEdit, 'penunjang', item.penunjang || '');
            formEdit.hidden = false;
            var deskEl = formEdit.querySelector('[name="deskripsi"]');
            if (deskEl) deskEl.focus();
            return;
        }

        var tombolTambahEks = e.target.closest('[data-rujukan-eksternal-tambah]');
        if (tombolTambahEks) {
            var panelEks = tombolTambahEks.closest('[data-rujukan-panel]');
            var formEks = panelEks && panelEks.querySelector('[data-form-rujukan-eksternal]');
            if (!formEks) return;

            var autoEks = bacaJson(panelEks, 'data-autofill', {});
            var eks = autoEks.eksternal || {};
            bersihkanGalat(formEks);
            formEks.querySelector('[data-form-judul]').textContent = 'Buat Rujukan Eksternal';
            isiField(formEks, 'tanggal_rujukan', eks.tanggal_rujukan || '');
            isiField(formEks, 'nama_rs', eks.nama_rs || '');
            isiField(formEks, 'poli_tujuan', eks.poli_tujuan || '');
            isiField(formEks, 'dokter_tujuan', '');
            isiField(formEks, 'diagnosa', autoEks.diagnosa || '');
            isiField(formEks, 'deskripsi', '');
            isiField(formEks, 'terapi', autoEks.terapi || '');
            isiField(formEks, 'penunjang', autoEks.penunjang || '');
            formEks.hidden = false;
            var fokusEks = formEks.querySelector(eks.nama_rs ? '[name="deskripsi"]' : '[name="nama_rs"]');
            if (fokusEks) fokusEks.focus();
            return;
        }

        var tombolEditEks = e.target.closest('[data-rujukan-eksternal-edit]');
        if (tombolEditEks) {
            var panelEditEks = tombolEditEks.closest('[data-rujukan-panel]');
            var formEditEks = panelEditEks && panelEditEks.querySelector('[data-form-rujukan-eksternal]');
            if (!formEditEks) return;

            var itemEks = bacaJson(tombolEditEks, 'data-item', {});
            bersihkanGalat(formEditEks);
            formEditEks.querySelector('[data-form-judul]').textContent = 'Edit Rujukan Eksternal';
            isiField(formEditEks, 'tanggal_rujukan', itemEks.tanggal_rujukan || '');
            isiField(formEditEks, 'nama_rs', itemEks.nama_rs || '');
            isiField(formEditEks, 'poli_tujuan', itemEks.poli_tujuan || '');
            isiField(formEditEks, 'dokter_tujuan', itemEks.dokter_tujuan || '');
            isiField(formEditEks, 'diagnosa', itemEks.diagnosa || '');
            isiField(formEditEks, 'deskripsi', itemEks.deskripsi || '');
            isiField(formEditEks, 'terapi', itemEks.terapi || '');
            isiField(formEditEks, 'penunjang', itemEks.penunjang || '');
            formEditEks.hidden = false;
            var deskEks = formEditEks.querySelector('[name="deskripsi"]');
            if (deskEks) deskEks.focus();
            return;
        }

        var tombolBatal = e.target.closest('[data-rujukan-batal]');
        if (tombolBatal) {
            var formBatal = tombolBatal.closest('form');
            if (formBatal) {
                bersihkanGalat(formBatal);
                formBatal.hidden = true;
            }
            return;
        }

        var tombolHapus = e.target.closest('[data-rujukan-hapus]');
        if (tombolHapus) {
            var panelHapus = tombolHapus.closest('[data-rujukan-panel]');
            var urlHapus = tombolHapus.getAttribute('data-url');
            var judul = tombolHapus.getAttribute('data-judul') || 'Hapus rujukan ini?';
            if (!panelHapus || !urlHapus) return;

            var jalankanHapus = function () {
                tombolHapus.disabled = true;
                fetch(urlHapus, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf(),
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (json) {
                        if (!res.ok) throw new Error(json.message || 'Gagal menghapus rujukan.');
                        return json;
                    });
                }).then(function (res) {
                    notif('success', res.message || 'Rujukan dihapus.');
                    return muatUlangPanel(panelHapus);
                }).catch(function (err) {
                    tombolHapus.disabled = false;
                    notif('error', err.message || 'Gagal menghapus rujukan.');
                });
            };

            if (window.SwalHapus) {
                window.SwalHapus.fire({
                    title: judul,
                    text: 'Surat rujukan yang dihapus tidak dapat dikembalikan.',
                    confirmButtonText: 'Ya, Hapus'
                }).then(function (r) {
                    if (r.isConfirmed) jalankanHapus();
                });
            } else if (window.confirm(judul)) {
                jalankanHapus();
            }
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('[data-form-rujukan-internal], [data-form-rujukan-eksternal]');
        if (!form) return;
        e.preventDefault();

        var panel = form.closest('[data-rujukan-panel]');
        if (!panel) return;

        var isInternal = form.hasAttribute('data-form-rujukan-internal');
        var url = panel.getAttribute(isInternal ? 'data-url-internal' : 'data-url-eksternal');
        var btn = form.querySelector('button[type="submit"]');
        var teksAwal = btn ? btn.textContent : '';

        bersihkanGalat(form);
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        }

        var fd = new FormData(form);
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: fd
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                if (!res.ok) {
                    var err = new Error(json.message || 'Gagal menyimpan rujukan (HTTP ' + res.status + ').');
                    err.status = res.status;
                    err.errors = json.errors || null;
                    throw err;
                }
                return json;
            });
        }).then(function (res) {
            notif('success', res.message || 'Rujukan disimpan.');
            return muatUlangPanel(panel);
        }).catch(function (err) {
            if (err.status === 422 && err.errors) {
                tampilkanGalatValidasi(form, err.errors);
                notif('error', 'Periksa isian yang ditandai merah.');
            } else {
                notif('error', err.message || 'Gagal menyimpan rujukan.');
            }
        }).finally(function () {
            if (btn) {
                btn.disabled = false;
                btn.textContent = teksAwal;
            }
        });
    });

    document.addEventListener('input', function (e) {
        var field = e.target.closest('.rujukan-form .is-invalid');
        if (field) field.classList.remove('is-invalid');
    });
})();
