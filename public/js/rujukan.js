/*
 * Panel Rujukan Internal & Rujukan Eksternal di dalam Tab Resume Ralan dan Ranap.
 * Memakai div + data-rujukan-field (tanpa tag <form> bersarang dan tanpa atribut name)
 * agar tidak mengganggu submit atau serialize() form Resume induk.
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

    var MAKS_NAMA_RS = 150;

    function pasangSelectRs(wadahForm) {
        var el = wadahForm && wadahForm.querySelector('select[data-rujukan-rs-select]');
        if (!el || !window.TomSelect) return null;
        if (el.tomselect) return el.tomselect;

        var ts = new window.TomSelect(el, {
            create: true,
            createOnBlur: true,
            createFilter: function (input) {
                var teks = input.trim();
                return teks.length > 0 && teks.length <= MAKS_NAMA_RS;
            },
            maxItems: 1,
            maxOptions: 150,
            persist: false,
            refreshThrottle: 0,
            placeholder: 'Cari atau ketik nama RS tujuan...',
            render: {
                option_create: function (data, escape) {
                    return '<div class="create">Pakai nama RS: <strong>' + escape(data.input) + '</strong></div>';
                },
                no_results: function (data) {
                    var pjg = data.input.trim().length;
                    if (pjg <= MAKS_NAMA_RS) return null;
                    return '<div class="no-results">Nama RS paling banyak ' + MAKS_NAMA_RS + ' karakter, sekarang ' + pjg + '.</div>';
                }
            }
        });
        ts.on('change', function () {
            el.classList.remove('is-invalid');
            if (ts.wrapper) ts.wrapper.classList.remove('is-invalid');
        });
        return ts;
    }

    function isiField(wadahForm, nama, nilai) {
        var el = wadahForm.querySelector('[data-rujukan-field="' + nama + '"]');
        if (!el) return;
        var val = nilai == null ? '' : String(nilai);
        if (el.tomselect) {
            if (val === '') {
                el.tomselect.clear(true);
            } else {
                if (!el.tomselect.options[val]) {
                    el.tomselect.addOption({ value: val, text: val });
                }
                el.tomselect.setValue(val, true);
            }
            el.classList.remove('is-invalid');
            if (el.tomselect.wrapper) el.tomselect.wrapper.classList.remove('is-invalid');
            return;
        }
        el.value = val;
        el.classList.remove('is-invalid');
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function bersihkanGalat(wadahForm) {
        wadahForm.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });
        wadahForm.querySelectorAll('.rujukan-galat').forEach(function (el) {
            el.remove();
        });
    }

    function tampilkanGalatValidasi(wadahForm, errors) {
        bersihkanGalat(wadahForm);
        var fokusPertama = null;
        Object.keys(errors || {}).forEach(function (nama) {
            var el = wadahForm.querySelector('[data-rujukan-field="' + nama + '"]');
            var pesan = Array.isArray(errors[nama]) ? errors[nama][0] : String(errors[nama]);
            if (!el) return;
            el.classList.add('is-invalid');
            if (el.tomselect && el.tomselect.wrapper) {
                el.tomselect.wrapper.classList.add('is-invalid');
            }
            var p = document.createElement('div');
            p.className = 'invalid-feedback d-block rujukan-galat';
            p.textContent = pesan;
            el.parentNode.appendChild(p);
            if (!fokusPertama) fokusPertama = el;
        });
        if (fokusPertama) {
            if (fokusPertama.tomselect) fokusPertama.tomselect.focus();
            else fokusPertama.focus();
        }
    }

    function kumpulkanData(wadahForm) {
        var fd = new FormData();
        wadahForm.querySelectorAll('[data-rujukan-field]').forEach(function (el) {
            var nilai = el.tomselect ? el.tomselect.getValue() : el.value;
            fd.append(el.getAttribute('data-rujukan-field'), nilai == null ? '' : nilai);
        });
        return fd;
    }

    function sinkronKetRalan(panel) {
        var ketBox = document.getElementById('resume-tl-ket');
        if (!ketBox) return;
        var radioTl = document.querySelector('#formResumeRalan input[name="tindak_lanjut"]:checked');
        if (!radioTl || radioTl.value !== 'dirujuk') return;
        var aktif = panel && panel.querySelector('input[data-rujukan-jenis]:checked');
        var jenis = aktif ? aktif.getAttribute('data-rujukan-jenis') : 'internal';
        ketBox.classList.toggle('d-none', jenis !== 'eksternal');
    }

    function pilihJenisRujukan(panel, jenis) {
        if (!panel) return;
        panel.querySelectorAll('input[data-rujukan-jenis]').forEach(function (r) {
            var cocok = r.getAttribute('data-rujukan-jenis') === jenis;
            r.checked = cocok;
            var lbl = r.closest('.rujukan-jenis-pilihan');
            if (lbl) lbl.classList.toggle('aktif', cocok);
        });
        var kartuInt = panel.querySelector('[data-kartu-rujukan-internal]');
        var kartuEks = panel.querySelector('[data-kartu-rujukan-eksternal]');
        if (kartuInt) kartuInt.hidden = jenis !== 'internal';
        if (kartuEks) kartuEks.hidden = jenis !== 'eksternal';
        sinkronKetRalan(panel);
    }

    function muatUlangPanel(panel, jenisDipertahankan) {
        var wadah = panel.closest('[data-rujukan-wadah]');
        var url = panel.getAttribute('data-url-panel');
        if (!wadah || !url) return Promise.resolve();

        var jenisSebelum = jenisDipertahankan || null;
        if (!jenisSebelum) {
            var radioAktif = panel.querySelector('input[data-rujukan-jenis]:checked');
            if (radioAktif) jenisSebelum = radioAktif.getAttribute('data-rujukan-jenis');
        }

        return fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (!res.ok) throw new Error('Gagal memuat ulang daftar rujukan.');
            return res.text();
        }).then(function (html) {
            wadah.innerHTML = html;
            var mode = wadah.getAttribute('data-rujukan-mode');
            var p = wadah.querySelector('[data-rujukan-panel]');
            if (mode === 'ralan') {
                var dirujukRalan = !!document.querySelector('#formResumeRalan input[name="tindak_lanjut"][value="dirujuk"]:checked');
                var adaData = p && (p.getAttribute('data-ada-internal') === '1' || p.getAttribute('data-ada-eksternal') === '1');
                wadah.hidden = !(dirujukRalan || adaData);
                if (p && jenisSebelum) {
                    pilihJenisRujukan(p, jenisSebelum);
                } else {
                    sinkronKetRalan(p);
                }
            } else if (mode === 'ranap-eksternal') {
                var dirujukRanap = !!document.querySelector('input[name="kondisi_pulang_opsi"][value="dirujuk"]:checked');
                var adaEks = p && p.getAttribute('data-ada-eksternal') === '1';
                wadah.hidden = !(dirujukRanap || adaEks);
            }
        });
    }

    function aturOpsiPoli(wadahForm, kdPoliSedangEdit) {
        var select = wadahForm.querySelector('select[data-rujukan-field="kd_poli_tujuan"]');
        if (!select) return;
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) return;
            var terpakai = opt.getAttribute('data-terpakai') === '1';
            opt.disabled = terpakai && opt.value !== kdPoliSedangEdit;
        });
    }

    function bacaNamaRsDariResume() {
        var ralan = document.getElementById('resume-ket-tl');
        if (ralan && ralan.value && ralan.value.trim() !== '') return ralan.value.trim();
        var ranap = document.getElementById('resume_nama_faskes_rujukan');
        if (ranap && ranap.value && ranap.value.trim() !== '') return ranap.value.trim();
        return '';
    }

    function sinkronDirujukKeResume(namaRs) {
        var ketRalan = document.getElementById('resume-ket-tl');
        if (ketRalan && namaRs) ketRalan.value = namaRs;
        var faskesRanap = document.getElementById('resume_nama_faskes_rujukan');
        if (faskesRanap && namaRs) faskesRanap.value = namaRs;
    }

    function bukaFormEksternal(panel, fokuskan) {
        var formEks = panel && panel.querySelector('[data-form-rujukan-eksternal]');
        if (!formEks) return;

        var autoEks = bacaJson(panel, 'data-autofill', {});
        var eks = autoEks.eksternal || {};
        var namaRsAwal = eks.nama_rs || bacaNamaRsDariResume();

        bersihkanGalat(formEks);
        pasangSelectRs(formEks);
        formEks.querySelector('[data-form-judul]').textContent = 'Buat Rujukan Eksternal';
        isiField(formEks, 'tanggal_rujukan', eks.tanggal_rujukan || '');
        isiField(formEks, 'nama_rs', namaRsAwal);
        isiField(formEks, 'poli_tujuan', eks.poli_tujuan || '');
        isiField(formEks, 'dokter_tujuan', '');
        isiField(formEks, 'diagnosa', autoEks.diagnosa || '');
        isiField(formEks, 'deskripsi', '');
        isiField(formEks, 'terapi', autoEks.terapi || '');
        isiField(formEks, 'penunjang', autoEks.penunjang || '');
        formEks.hidden = false;

        if (fokuskan) {
            var fokusEks = formEks.querySelector(namaRsAwal ? '[data-rujukan-field="deskripsi"]' : '[data-rujukan-field="nama_rs"]');
            if (fokusEks) {
                if (fokusEks.tomselect) fokusEks.tomselect.focus();
                else fokusEks.focus();
            }
        }
    }

    document.addEventListener('change', function (e) {
        var radioJenis = e.target.closest('input[data-rujukan-jenis]');
        if (radioJenis) {
            var panelJenis = radioJenis.closest('[data-rujukan-panel]');
            pilihJenisRujukan(panelJenis, radioJenis.getAttribute('data-rujukan-jenis'));
            return;
        }

        var radioRalan = e.target.closest('#formResumeRalan input[name="tindak_lanjut"]');
        if (radioRalan && radioRalan.checked) {
            var wadahRalan = document.querySelector('[data-rujukan-wadah][data-rujukan-mode="ralan"]');
            if (!wadahRalan) return;
            var panelRalan = wadahRalan.querySelector('[data-rujukan-panel]');
            var adaTersimpan = panelRalan && (panelRalan.getAttribute('data-ada-internal') === '1' || panelRalan.getAttribute('data-ada-eksternal') === '1');
            wadahRalan.hidden = !(radioRalan.value === 'dirujuk' || adaTersimpan);
            if (radioRalan.value === 'dirujuk') {
                window.setTimeout(function () { sinkronKetRalan(panelRalan); }, 0);
            }
            return;
        }

        var radioRanap = e.target.closest('input[name="kondisi_pulang_opsi"]');
        if (radioRanap && radioRanap.checked) {
            var wadahRanap = document.querySelector('[data-rujukan-wadah][data-rujukan-mode="ranap-eksternal"]');
            if (!wadahRanap) return;
            var panelRanap = wadahRanap.querySelector('[data-rujukan-panel]');
            var adaEks = panelRanap && panelRanap.getAttribute('data-ada-eksternal') === '1';
            if (radioRanap.value === 'dirujuk') {
                wadahRanap.hidden = false;
                var formEks = panelRanap && panelRanap.querySelector('[data-form-rujukan-eksternal]');
                if (!adaEks && formEks && formEks.hidden) {
                    bukaFormEksternal(panelRanap, false);
                }
            } else if (!adaEks) {
                var formTutup = panelRanap && panelRanap.querySelector('[data-form-rujukan-eksternal]');
                if (formTutup) {
                    bersihkanGalat(formTutup);
                    formTutup.hidden = true;
                }
                wadahRanap.hidden = true;
            }
        }
    });

    document.addEventListener('click', function (e) {
        var tombolTambahInternal = e.target.closest('[data-rujukan-internal-tambah]');
        if (tombolTambahInternal) {
            var panel = tombolTambahInternal.closest('[data-rujukan-panel]');
            var form = panel && panel.querySelector('[data-form-rujukan-internal]');
            if (!form) return;

            var pemicuRanap = panel.querySelector('[data-rujukan-ranap-pemicu]');
            var kartuInt = panel.querySelector('[data-kartu-rujukan-internal]');
            if (pemicuRanap) pemicuRanap.hidden = true;
            if (kartuInt) kartuInt.hidden = false;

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
            var poliEl = form.querySelector('[data-rujukan-field="kd_poli_tujuan"]');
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
            var deskEl = formEdit.querySelector('[data-rujukan-field="deskripsi"]');
            if (deskEl) deskEl.focus();
            return;
        }

        var tombolTambahEks = e.target.closest('[data-rujukan-eksternal-tambah]');
        if (tombolTambahEks) {
            var panelEks = tombolTambahEks.closest('[data-rujukan-panel]');
            bukaFormEksternal(panelEks, true);
            return;
        }

        var tombolEditEks = e.target.closest('[data-rujukan-eksternal-edit]');
        if (tombolEditEks) {
            var panelEditEks = tombolEditEks.closest('[data-rujukan-panel]');
            var formEditEks = panelEditEks && panelEditEks.querySelector('[data-form-rujukan-eksternal]');
            if (!formEditEks) return;

            var itemEks = bacaJson(tombolEditEks, 'data-item', {});
            bersihkanGalat(formEditEks);
            pasangSelectRs(formEditEks);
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
            var deskEks = formEditEks.querySelector('[data-rujukan-field="deskripsi"]');
            if (deskEks) deskEks.focus();
            return;
        }

        var tombolBatal = e.target.closest('[data-rujukan-batal]');
        if (tombolBatal) {
            var formBatal = tombolBatal.closest('.rujukan-form');
            var panelBatal = tombolBatal.closest('[data-rujukan-panel]');
            if (formBatal) {
                bersihkanGalat(formBatal);
                formBatal.hidden = true;
            }
            if (panelBatal && panelBatal.getAttribute('data-bagian') === 'internal' && panelBatal.getAttribute('data-ada-internal') === '0') {
                var kartuIntBatal = panelBatal.querySelector('[data-kartu-rujukan-internal]');
                var pemicuBatal = panelBatal.querySelector('[data-rujukan-ranap-pemicu]');
                if (kartuIntBatal) kartuIntBatal.hidden = true;
                if (pemicuBatal) pemicuBatal.hidden = false;
            }
            return;
        }

        var tombolSimpan = e.target.closest('[data-rujukan-simpan]');
        if (tombolSimpan) {
            var jenis = tombolSimpan.getAttribute('data-rujukan-simpan');
            var wadahForm = tombolSimpan.closest('.rujukan-form');
            var panelSimpan = tombolSimpan.closest('[data-rujukan-panel]');
            if (!wadahForm || !panelSimpan) return;

            var url = panelSimpan.getAttribute(jenis === 'internal' ? 'data-url-internal' : 'data-url-eksternal');
            var teksAwal = tombolSimpan.textContent;
            bersihkanGalat(wadahForm);
            tombolSimpan.disabled = true;
            tombolSimpan.textContent = 'Menyimpan...';

            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: kumpulkanData(wadahForm)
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
                if (jenis === 'eksternal' && res.nama_rs) {
                    sinkronDirujukKeResume(res.nama_rs);
                }
                return muatUlangPanel(panelSimpan, jenis);
            }).catch(function (err) {
                if (err.status === 422 && err.errors) {
                    tampilkanGalatValidasi(wadahForm, err.errors);
                    notif('error', 'Periksa isian yang ditandai merah.');
                } else {
                    notif('error', err.message || 'Gagal menyimpan rujukan.');
                }
            }).finally(function () {
                tombolSimpan.disabled = false;
                tombolSimpan.textContent = teksAwal;
            });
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

    document.addEventListener('input', function (e) {
        var field = e.target.closest('.rujukan-form .is-invalid');
        if (field) field.classList.remove('is-invalid');
    });
})();
