/* Tab Permintaan IGD: form lab/radiologi, batalkan permintaan, dan angka di label tab. */
(function () {
    'use strict';

    var cfg = window.IGD || {};
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;

    function toast(ikon, teks) {
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon: ikon, titleText: teks, showConfirmButton: false, timer: ikon === 'success' ? 2500 : 6000 });
        } else {
            alert(teks);
        }
    }

    function kirim(url, metode, data) {
        return fetch(url, {
            method: metode,
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(data)
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                if (!res.ok) {
                    var pesan = json.message || 'Permintaan gagal diproses (HTTP ' + res.status + ').';
                    if (json.errors) {
                        pesan = Object.values(json.errors)[0][0];
                    }
                    throw new Error(pesan);
                }
                return json;
            });
        });
    }

    function pilihanJarak(el, url, daftar, denganTemplate) {
        if (!el || !window.TomSelect) {
            return null;
        }
        return new TomSelect(el, {
            valueField: 'id',
            labelField: 'text',
            searchField: 'text',
            sortField: [{ field: 'urut', direction: 'asc' }, { field: '$score' }],
            maxOptions: 50,
            loadThrottle: 300,
            plugins: ['remove_button'],
            render: { no_results: TeksPilihan.tidakDitemukan(daftar) },
            shouldLoad: function (q) { return q.length >= 2; },
            load: function (q, cb) {
                if (denganTemplate) {
                    this.clearOptions(); // opsi butir lama tidak boleh ikut cocok dengan kata baru
                }
                var p = new URLSearchParams({ search: q, no_rawat: cfg.noRawat });
                fetch(url + '?' + p.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); }).then(cb).catch(function () { cb(); });
            },
            onItemAdd: denganTemplate,
            onItemRemove: function (nilai) {
                LabSubItem.hapus(el.closest('form').querySelector('.lab-subitem'), nilai);
            }
        });
    }

    function setelahBerubah(pesan) {
        toast('success', pesan);
        window.IgdTab && window.IgdTab.muatUlang('tab-order');
    }

    function pasangForm(form, ts) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var jenis = form.dataset.jenis;
            var kode = ts ? ts.getValue() : [];
            if (!kode.length) {
                toast('error', 'Pilih minimal satu pemeriksaan ' + (jenis === 'lab' ? 'laboratorium' : 'radiologi') + '.');
                ts && ts.focus();
                return;
            }

            var data = {
                no_rawat: cfg.noRawat,
                kd_jenis_prw: kode,
                diagnosa_klinis: form.querySelector('[name="diagnosa_klinis"]').value,
                informasi_tambahan: form.querySelector('[name="informasi_tambahan"]').value
            };
            if (jenis === 'lab') {
                var wadahSub = form.querySelector('.lab-subitem');
                var kosong = LabSubItem.paketKosong(wadahSub);
                if (kosong) {
                    toast('error', LabSubItem.pesanKosong(kosong));
                    return;
                }
                data.detail_lab = LabSubItem.kumpulkan(wadahSub);
            }

            var tombol = form.querySelector('[type="submit"]');
            var teksAsli = tombol.textContent;
            tombol.disabled = true;
            tombol.textContent = 'Mengirim…';

            kirim(jenis === 'lab' ? cfg.routes.simpanLab : cfg.routes.simpanRadiologi, 'POST', data)
                .then(function (res) { setelahBerubah(res.message || 'Permintaan terkirim.'); })
                .catch(function (err) {
                    tombol.disabled = false;
                    tombol.textContent = teksAsli;
                    toast('error', err.message);
                });
        });
    }

    function hapus(tombol) {
        var jenis = tombol.dataset.hapusOrder;
        var noorder = tombol.dataset.noorder;
        var lanjut = window.Swal
            ? SwalHapus.fire({
                title: 'Batalkan permintaan ' + (jenis === 'lab' ? 'lab' : 'radiologi') + '?',
                text: 'Permintaan ' + noorder + ' akan dihapus dari daftar penunjang.',
                confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak'
            }).then(function (r) { return r.isConfirmed; })
            : Promise.resolve(confirm('Batalkan permintaan ' + noorder + '?'));

        lanjut.then(function (ya) {
            if (!ya) {
                return;
            }
            tombol.disabled = true;
            kirim(cfg.routes.hapus + '/' + jenis + '/' + encodeURIComponent(noorder), 'DELETE', { no_rawat: cfg.noRawat })
                .then(function (res) { setelahBerubah(res.message || 'Permintaan dibatalkan.'); })
                .catch(function (err) {
                    tombol.disabled = false;
                    toast('error', err.message);
                });
        });
    }

    /* ===== Resep: daftar tunggu item lalu kirim sekali; racikan memakai public/js/racikan.js ===== */

    function escapeHtml(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function renderOpsiBarang(data, escape) {
        if (!data.tingkat) {
            return '<div>' + escape(data.text) + '</div>';
        }
        var ikon = { aman: 'fa-circle-check', tipis: 'fa-triangle-exclamation', habis: 'fa-ban' }[data.tingkat] || '';
        return '<div class="opsi-barang"><span class="opsi-barang-nama">' + escape(data.text) + '</span>' +
            '<span class="stok-badge stok-' + escape(data.tingkat) + '"><i class="fas ' + ikon + '" aria-hidden="true"></i> ' + escape(data.label) + '</span></div>';
    }

    /* onKosong: pilihan dihapus (Backspace / ganti obat), supaya obat lama tidak ikut terkirim dari kotak yang kosong. */
    function pilihanObat(el, onPilih, onKosong) {
        if (!el || !window.TomSelect) {
            return null;
        }
        return new TomSelect(el, {
            valueField: 'id', labelField: 'text', searchField: 'text', maxItems: 1, maxOptions: 50, loadThrottle: 300,
            sortField: [{ field: 'urut', direction: 'asc' }, { field: '$score' }],
            render: { option: renderOpsiBarang, no_results: TeksPilihan.tidakDitemukan('daftar obat') },
            shouldLoad: function (q) { return q.length >= 3; },
            load: function (q, cb) {
                fetch(cfg.routes.cariObat + '?' + new URLSearchParams({ search: q }).toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); }).then(cb).catch(function () { cb(); });
            },
            onItemAdd: function (nilai) { onPilih && onPilih(this.options[nilai] || { id: nilai, text: nilai }); },
            onItemRemove: function () { onKosong && onKosong(); }
        });
    }

    function angkaId(n) {
        return String(Math.round(n * 100) / 100).replace('.', ',');
    }

    function pasangResep(form) {
        var ts = pilihanObat(form.querySelector('#igd-select-obat'), function (opsi) {
            dipilih = opsi;
            cekStok();
            form.querySelector('#igd-jumlah-obat').focus();
        }, function () {
            dipilih = null;
            cekStok();
        });
        var dipilih = null;
        var daftar = [];
        var inJumlah = form.querySelector('#igd-jumlah-obat');
        var inAturan = form.querySelector('#igd-aturan-obat');
        var peringatan = form.querySelector('.igd-stok-peringatan');
        var kirimBtn = form.querySelector('[type="submit"]');

        function cekStok() {
            var j = parseFloat(String(inJumlah.value).replace(',', '.')) || 0;
            peringatan.textContent = dipilih && dipilih.stok !== undefined && j > dipilih.stok
                ? 'Jumlah melebihi stok apotek (' + angkaId(dipilih.stok) + ' ' + (dipilih.satuan || '') + '). Tetap bisa dikirim.'
                : '';
        }

        function gambar() {
            var ul = form.querySelector('.igd-tunggu-list');
            ul.innerHTML = daftar.map(function (it, i) {
                return '<li class="igd-item"><span class="igd-item-nama">' + escapeHtml(it.nama) + '</span>' +
                    '<span class="igd-item-jml">' + angkaId(it.jumlah) + ' ' + escapeHtml(it.satuan) + '</span>' +
                    '<span class="igd-item-aturan">' + escapeHtml(it.aturan_pakai) + '</span>' +
                    '<button type="button" class="btn btn-sm igd-btn-hapus" data-buang="' + i + '" aria-label="Keluarkan ' + escapeHtml(it.nama) + ' dari daftar"><i class="fas fa-xmark" aria-hidden="true"></i></button></li>';
            }).join('');
            form.querySelector('[data-tunggu-kosong]').classList.toggle('d-none', daftar.length > 0);
            kirimBtn.disabled = daftar.length === 0;
            kirimBtn.textContent = daftar.length ? 'Kirim resep (' + daftar.length + ' item)' : 'Kirim resep';
        }

        function tambah() {
            var j = parseFloat(String(inJumlah.value).replace(',', '.'));
            if (!dipilih) {
                toast('error', 'Pilih obat dulu.');
                ts && ts.focus();
                return;
            }
            if (!(j > 0)) {
                toast('error', 'Jumlah harus lebih dari 0.');
                inJumlah.focus();
                return;
            }
            var item = { kode_obat: dipilih.id, nama: dipilih.text, satuan: dipilih.satuan || '', jumlah: j, aturan_pakai: inAturan.value.trim() };
            var ada = daftar.findIndex(function (x) { return x.kode_obat === item.kode_obat; });
            ada >= 0 ? (daftar[ada] = item) : daftar.push(item);
            gambar();
            dipilih = null;
            if (ts) {
                ts.clear(true);
                ts.clearOptions();
                ts.close();
            }
            inJumlah.value = 1;
            inAturan.value = '';
            peringatan.textContent = '';
            ts && ts.focus();
        }

        inJumlah.addEventListener('input', cekStok);
        [inJumlah, inAturan].forEach(function (el) {
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    tambah();
                }
            });
        });
        form.addEventListener('click', function (e) {
            var chip = e.target.closest('[data-aturan]');
            if (chip) {
                inAturan.value = chip.dataset.aturan;
                inAturan.focus();
            }
            if (e.target.closest('[data-tambah-item]')) {
                tambah();
            }
            var buang = e.target.closest('[data-buang]');
            if (buang) {
                daftar.splice(parseInt(buang.dataset.buang, 10), 1);
                gambar();
            }
        });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!daftar.length) {
                return;
            }
            kirimBtn.disabled = true;
            kirimBtn.textContent = 'Mengirim…';
            kirim(cfg.routes.simpanObat, 'POST', {
                no_rawat: cfg.noRawat,
                obat: daftar.map(function (x) { return { kode_obat: x.kode_obat, jumlah: x.jumlah, aturan_pakai: x.aturan_pakai }; })
            }).then(function (res) { setelahBerubah(res.message || 'Resep terkirim.'); })
              .catch(function (err) { toast('error', err.message); gambar(); });
        });
    }

    function hapusResep(tombol) {
        var jenis = tombol.dataset.hapusResep;
        var lanjut = window.Swal
            ? SwalHapus.fire({ title: jenis === 'racikan' ? 'Hapus racikan dari resep?' : 'Hapus item dari resep?', confirmButtonText: 'Ya, hapus', cancelButtonText: 'Tidak' })
                .then(function (r) { return r.isConfirmed; })
            : Promise.resolve(confirm('Hapus dari resep?'));
        lanjut.then(function (ya) {
            if (!ya) {
                return;
            }
            tombol.disabled = true;
            kirim(cfg.routes.hapusResep + '/' + encodeURIComponent(tombol.dataset.noResep) + '/' + jenis + '/' + encodeURIComponent(tombol.dataset.kode), 'DELETE', { no_rawat: cfg.noRawat })
                .then(function (res) { setelahBerubah(res.message || 'Dihapus dari resep.'); })
                .catch(function (err) { tombol.disabled = false; toast('error', err.message); });
        });
    }

    document.addEventListener('igd:tab-dimuat', function (e) {
        if (e.detail.panel.id !== 'tab-order') {
            return;
        }
        var akar = e.detail.wadah.querySelector('.igd-permintaan');
        if (!akar) {
            return;
        }

        var label = document.querySelector('[data-jumlah-tab]');
        if (label) {
            var n = parseInt(akar.dataset.jumlah || '0', 10);
            label.textContent = n;
            label.classList.toggle('d-none', n === 0);
        }

        var formLab = akar.querySelector('#igd-form-lab');
        if (formLab) {
            var tsLab = pilihanJarak(formLab.querySelector('select'), cfg.routes.cariLab, 'daftar pemeriksaan lab', function (nilai) {
                var ts = this;
                if (LabSubItem.pilihButir(ts, nilai, formLab.querySelector('.lab-subitem'), cfg.routes.templateLab)) {
                    return;
                }
                var opsi = ts.options[nilai];
                LabSubItem.muat(formLab.querySelector('.lab-subitem'), cfg.routes.templateLab, nilai, opsi ? opsi.text : nilai,
                    function (kd) { return ts.items.indexOf(kd) !== -1; });
            });
            pasangForm(formLab, tsLab);
        }
        var formRad = akar.querySelector('#igd-form-radiologi');
        if (formRad) {
            pasangForm(formRad, pilihanJarak(formRad.querySelector('select'), cfg.routes.cariRadiologi, 'daftar pemeriksaan radiologi'));
        }

        var formResep = akar.querySelector('#igd-form-resep');
        formResep && pasangResep(formResep);
        var formRacik = akar.querySelector('#igd-form-racikan');
        var racik = window.Racikan && Racikan.pasang(formRacik, {
            noRawat: cfg.noRawat,
            urlSimpan: cfg.routes.simpanRacikan,
            urlCariObat: cfg.routes.cariObat,
            kirim: function (url, data) { return kirim(url, 'POST', data); },
            setelahTersimpan: function (res) { setelahBerubah(res.message || 'Racikan terkirim.'); }
        });
        // Draf racikan yang belum dikirim (mis. tab dimuat ulang setelah kirim obat biasa) langsung terlihat.
        if (racik && racik.adaDraf && window.bootstrap) {
            bootstrap.Collapse.getOrCreateInstance(formRacik, { toggle: false }).show();
        }

        akar.addEventListener('click', function (ev) {
            var t = ev.target.closest('[data-hapus-order]');
            t && hapus(t);
            var r = ev.target.closest('[data-hapus-resep]');
            r && hapusResep(r);
        });
    });
})();
