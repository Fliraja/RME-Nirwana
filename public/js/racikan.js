/*
 * Form racikan bersama ralan, ranap, dan IGD (partials/racikan_form.blade.php, design.md bagian 14).
 *
 * Dosis bahan ditulis dalam satuan obat ("1/2", "0,5") atau mg ("200"). Untuk mg, kekuatan 1 satuan obat
 * diambil dari nama obat bila memuat "<angka> MG" karena databarang.kapasitas di RS ini hampir selalu 1.
 * Yang dikirim per bahan: p1/p2 (bagian satuan obat per bungkus) dan kandungan (mg per bungkus, kosong
 * bila kekuatan tidak diketahui). Jumlah total dihitung server; angka di layar hanya bantuan.
 */
(function () {
    'use strict';

    var PENYEBUT_MAKS = 12;
    var csrf = function () { return (document.querySelector('meta[name="csrf-token"]') || {}).content; };

    /* "0,5" -> 0.5, "1/3" -> 0.333..., selain angka -> NaN. */
    function angka(teks) {
        var t = String(teks == null ? '' : teks).trim().replace(',', '.');
        var m = t.match(/^(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)$/);
        if (m) {
            var b = parseFloat(m[2]);
            return b > 0 ? parseFloat(m[1]) / b : NaN;
        }
        return /^\d+(\.\d+)?$/.test(t) ? parseFloat(t) : NaN;
    }

    function fpb(a, b) { return b ? fpb(b, a % b) : a; }

    /* Pecahan sederhana dengan penyebut sampai 12; selain itu [desimal 2 angka, 1]. */
    function pecahan(x) {
        for (var p2 = 1; p2 <= PENYEBUT_MAKS; p2++) {
            var p1 = x * p2;
            if (Math.abs(p1 - Math.round(p1)) < 1e-6 && Math.round(p1) > 0) {
                p1 = Math.round(p1);
                var g = fpb(p1, p2);
                return [p1 / g, p2 / g];
            }
        }
        return [Math.round(x * 100) / 100, 1];
    }

    function kekuatanDariNama(nama) {
        var m = String(nama || '').match(/(\d+(?:[.,]\d+)?)\s?MG\b/i);
        return m ? m[1].replace(',', '.') : '';
    }

    function id(n) { return String(Math.round(n * 100) / 100).replace('.', ','); }
    function teksPecahan(p) { return p[1] === 1 ? id(p[0]) : p[0] + '/' + p[1]; }

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function toast(ikon, teks) {
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon: ikon, titleText: teks, showConfirmButton: false, timer: ikon === 'success' ? 2500 : 6000 });
        } else {
            alert(teks);
        }
    }

    function kirimJson(url, data) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(data)
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                if (!res.ok) {
                    var pesan = json.message || 'Racikan gagal dikirim (HTTP ' + res.status + ').';
                    if (json.errors) {
                        pesan = Object.values(json.errors)[0][0];
                    }
                    throw new Error(pesan);
                }
                return json;
            });
        });
    }

    function renderOpsi(data, escape) {
        if (!data.tingkat) {
            return '<div>' + escape(data.text) + '</div>';
        }
        var ikon = { aman: 'fa-circle-check', tipis: 'fa-triangle-exclamation', habis: 'fa-ban' }[data.tingkat] || '';
        return '<div class="opsi-barang"><span class="opsi-barang-nama">' + escape(data.text) + '</span>' +
            '<span class="stok-badge stok-' + escape(data.tingkat) + '"><i class="fas ' + ikon + '" aria-hidden="true"></i> ' + escape(data.label) + '</span></div>';
    }

    function pasang(form, opsi) {
        if (!form || form.dataset.racikanTerpasang) {
            return { adaDraf: false };
        }
        form.dataset.racikanTerpasang = '1';
        opsi = opsi || {};
        var kirim = opsi.kirim || kirimJson;
        var kunciDraf = 'racikan:' + opsi.noRawat;
        var ul = form.querySelector('[data-bahan-list]');
        var inJml = form.querySelector('[name="jml_dr"]');
        var tombolKirim = form.querySelector('[type="submit"]');
        var tsAturan = window.AturanPakai ? AturanPakai.pasang(form.querySelector('[data-racikan-aturan]')) : null;
        var urut = 0;
        var memulihkan = false;

        function satuanBentuk() {
            var r = form.querySelector('[name="kd_racik"]:checked');
            return r ? r.dataset.satuan : 'racikan';
        }

        function nilaiAturan() {
            return tsAturan ? String(tsAturan.getValue() || '').trim() : String(form.querySelector('[data-racikan-aturan]').value || '').trim();
        }

        /* Hitung satu baris; mengisi li.racikan = {p1, p2, kandungan} bila lengkap, null bila belum. */
        function hitung(li) {
            var j = parseInt(inJml.value, 10) || 0;
            var mode = li.querySelector('[data-mode]:checked').value;
            var dosis = angka(li.querySelector('[data-dosis]').value);
            var boxK = li.querySelector('[data-kekuatan-box]');
            var inK = li.querySelector('[data-kekuatan]');
            var hasil = li.querySelector('[data-hasil]');
            var sat = li.satuan || 'tab';
            var per = satuanBentuk();
            boxK.hidden = mode !== 'mg';
            inK.classList.remove('is-invalid');
            li.racikan = null;

            if (!li.kode) {
                hasil.textContent = '';
                return;
            }
            if (!(dosis > 0)) {
                hasil.innerHTML = '<span class="racikan-hasil-sub">Tulis dosis, contoh ' + (mode === 'mg' ? '200' : '1/2') + '.</span>';
                return;
            }
            var k = angka(inK.value);
            var bagian;
            var mg = null;
            if (mode === 'mg') {
                if (!(k > 0)) {
                    inK.classList.add('is-invalid');
                    hasil.innerHTML = '<span class="racikan-hasil-galat">Tulis kekuatan 1 ' + esc(sat) + ' (mg) supaya jumlahnya terhitung.</span>';
                    return;
                }
                bagian = dosis / k;
                mg = dosis;
            } else {
                bagian = dosis;
                if (k > 0) {
                    mg = dosis * k;
                }
            }
            var p = pecahan(bagian);
            var total = bagian * j;
            hasil.innerHTML = '<strong>' + teksPecahan(p) + ' ' + esc(sat) + '</strong> per ' + esc(per) +
                (mode !== 'mg' && mg ? ' (' + id(mg) + ' mg)' : '') +
                '<span class="racikan-hasil-sub">total ' + id(total) + ' ' + esc(sat) + ' untuk ' + j + ' ' + esc(per) + '</span>' +
                // Sama dengan form obat biasa: peringatan, bukan penolakan (stok bisa bertambah sebelum apotek memvalidasi).
                (li.stok !== null && li.stok !== undefined && total > li.stok
                    ? '<span class="racikan-hasil-stok"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> Melebihi stok apotek (' + id(li.stok) + ' ' + esc(sat) + '). Tetap bisa dikirim.</span>'
                    : '');
            li.racikan = { p1: p[0], p2: p[1], kandungan: mg ? String(Math.round(mg * 100) / 100).slice(0, 10) : '' };
        }

        function semua() {
            var per = satuanBentuk();
            form.querySelector('[data-satuan-jumlah]').textContent = per;
            form.querySelector('[data-judul-bahan]').textContent = 'dosis per ' + per;
            Array.prototype.forEach.call(ul.children, function (li, i) {
                li.querySelector('.racikan-bahan-obat > .racikan-label').textContent = 'Bahan ' + (i + 1);
                li.querySelector('[data-buang-bahan]').setAttribute('aria-label', 'Hapus bahan ' + (i + 1));
                hitung(li);
            });
            simpanDraf();
        }

        function pilihObat(li, data) {
            var lama = Array.prototype.find.call(ul.children, function (x) { return x !== li && x.kode === data.id; });
            if (lama) {
                li.kode = null;
                setTimeout(function () { li.ts.clear(true); });
                toast('warning', data.text + ' sudah ada di daftar bahan. Ubah dosisnya di baris itu.');
                lama.querySelector('[data-dosis]').focus();
                semua();
                return;
            }
            li.kode = data.id;
            li.nama = data.text;
            li.satuan = data.satuan || 'tab';
            li.stok = isFinite(parseFloat(data.stok)) ? parseFloat(data.stok) : null;
            li.querySelectorAll('[data-sat-obat]').forEach(function (el) { el.textContent = li.satuan; });
            var k = kekuatanDariNama(data.text);
            var inK = li.querySelector('[data-kekuatan]');
            if (!memulihkan) {
                inK.value = k.replace('.', ',');
                li.querySelector('[data-kekuatan-asal]').hidden = !k;
                li.querySelector('[data-dosis]').focus();
            }
            semua();
        }

        function tambahBahan(draf) {
            urut++;
            var kode = form.id + '-bahan-' + urut;
            var li = document.createElement('li');
            li.className = 'racikan-bahan';
            li.innerHTML =
                '<div class="racikan-bahan-obat"><label class="racikan-label" for="' + kode + '">Bahan ' + urut + '</label>' +
                    '<select id="' + kode + '" placeholder="Ketik nama obat..."></select>' +
                    '<div class="racikan-kekuatan" data-kekuatan-box hidden><label for="' + kode + '-k">1 <span data-sat-obat>tab</span> =</label>' +
                    '<input type="text" id="' + kode + '-k" data-kekuatan class="form-control form-control-sm" inputmode="decimal" maxlength="8"> mg' +
                    ' <span class="racikan-opsi" data-kekuatan-asal hidden>dari nama obat</span></div>' +
                '</div>' +
                '<div class="racikan-bahan-dosis"><label class="racikan-label" for="' + kode + '-d">Dosis</label>' +
                    '<input type="text" id="' + kode + '-d" data-dosis maxlength="10" class="form-control form-control-sm" inputmode="decimal" placeholder="1/2 atau 200"></div>' +
                '<div class="racikan-bahan-satuan"><span class="racikan-label" id="' + kode + '-s">Satuan</span>' +
                    '<div class="racikan-mode" role="radiogroup" aria-labelledby="' + kode + '-s">' +
                    '<label><input type="radio" name="' + kode + '-m" value="obat" data-mode checked><span data-sat-obat>tab</span></label>' +
                    '<label><input type="radio" name="' + kode + '-m" value="mg" data-mode><span>mg</span></label></div></div>' +
                '<div class="racikan-hasil" data-hasil aria-live="polite"></div>' +
                '<button type="button" class="btn btn-sm racikan-btn-hapus" data-buang-bahan aria-label="Hapus bahan ' + urut + '"><i class="fas fa-xmark" aria-hidden="true"></i></button>';
            ul.appendChild(li);

            li.ts = window.TomSelect ? new TomSelect(li.querySelector('select'), {
                valueField: 'id', labelField: 'text', searchField: 'text', maxItems: 1, maxOptions: 50, loadThrottle: 300,
                refreshThrottle: 0,
                sortField: [{ field: 'urut', direction: 'asc' }, { field: '$score' }],
                render: { option: renderOpsi, no_results: window.TeksPilihan ? TeksPilihan.tidakDitemukan('daftar obat') : undefined },
                shouldLoad: function (q) { return q.length >= 3; },
                load: function (q, cb) {
                    fetch(opsi.urlCariObat + '?' + new URLSearchParams({ search: q }).toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); }).then(cb).catch(function () { cb(); });
                },
                onItemAdd: function (nilai) { pilihObat(li, this.options[nilai] || { id: nilai, text: nilai }); },
                onItemRemove: function () { li.kode = null; semua(); }
            }) : null;

            if (draf && draf.obat && li.ts) {
                memulihkan = true;
                li.ts.addOption(draf.obat);
                li.ts.setValue(draf.obat.id);
                memulihkan = false;
                li.querySelector('[data-dosis]').value = draf.dosis || '';
                li.querySelector('[data-kekuatan]').value = draf.kekuatan || '';
                li.querySelector('[data-kekuatan-asal]').hidden = !draf.kekuatanDariNama;
                li.querySelector('[data-mode][value="' + (draf.mode === 'mg' ? 'mg' : 'obat') + '"]').checked = true;
            }
            hitung(li);
            return li;
        }

        function simpanDraf() {
            if (memulihkan) {
                return;
            }
            var data = {
                nama: form.querySelector('[name="nama_racik"]').value,
                kd: (form.querySelector('[name="kd_racik"]:checked') || {}).value,
                aturan: nilaiAturan(),
                jumlah: inJml.value,
                catatan: form.querySelector('[name="keterangan"]').value,
                bahan: Array.prototype.map.call(ul.children, function (li) {
                    var obat = li.kode && li.ts ? li.ts.options[li.kode] : null;
                    return {
                        obat: obat ? { id: obat.id, text: obat.text, satuan: obat.satuan, stok: obat.stok, tingkat: obat.tingkat, label: obat.label, urut: obat.urut } : null,
                        dosis: li.querySelector('[data-dosis]').value,
                        kekuatan: li.querySelector('[data-kekuatan]').value,
                        kekuatanDariNama: !li.querySelector('[data-kekuatan-asal]').hidden,
                        mode: li.querySelector('[data-mode]:checked').value
                    };
                })
            };
            var kosong = !data.nama && !data.aturan && !data.catatan && data.bahan.every(function (b) { return !b.obat && !b.dosis; });
            try {
                kosong ? sessionStorage.removeItem(kunciDraf) : sessionStorage.setItem(kunciDraf, JSON.stringify(data));
            } catch (e) { /* sessionStorage tidak tersedia: draf tidak disimpan */ }
        }

        function bacaDraf() {
            try {
                return JSON.parse(sessionStorage.getItem(kunciDraf) || 'null');
            } catch (e) {
                return null;
            }
        }

        function kosongkan() {
            Array.prototype.slice.call(ul.children).forEach(function (li) { li.ts && li.ts.destroy(); li.remove(); });
            form.querySelector('[name="nama_racik"]').value = '';
            form.querySelector('[name="keterangan"]').value = '';
            tsAturan ? tsAturan.clear(true) : (form.querySelector('[data-racikan-aturan]').value = '');
            inJml.value = 10;
            var pertama = form.querySelector('[name="kd_racik"]');
            pertama && (pertama.checked = true);
            tambahBahan();
            try { sessionStorage.removeItem(kunciDraf); } catch (e) { /* abaikan */ }
            semua();
        }

        function pulihkan() {
            var d = bacaDraf();
            if (!d) {
                tambahBahan();
                return false;
            }
            memulihkan = true;
            form.querySelector('[name="nama_racik"]').value = d.nama || '';
            form.querySelector('[name="keterangan"]').value = d.catatan || '';
            inJml.value = d.jumlah || 10;
            var r = d.kd && form.querySelector('[name="kd_racik"][value="' + CSS.escape(d.kd) + '"]');
            r && (r.checked = true);
            if (d.aturan && tsAturan) {
                tsAturan.addOption({ value: d.aturan, text: d.aturan });
                tsAturan.setValue(d.aturan, true);
            }
            memulihkan = false;
            (d.bahan && d.bahan.length ? d.bahan : [null]).forEach(function (b) { tambahBahan(b); });
            return true;
        }

        /* Bahan pertama yang belum lengkap: fokus ke isiannya dan kembalikan pesannya. */
        function cekBahan() {
            var baris = Array.prototype.slice.call(ul.children);
            if (!baris.length) {
                return 'Tambahkan minimal satu bahan.';
            }
            for (var i = 0; i < baris.length; i++) {
                var li = baris[i];
                if (!li.kode) {
                    li.ts ? li.ts.focus() : null;
                    return 'Pilih obat untuk bahan ' + (i + 1) + ' atau hapus barisnya.';
                }
                if (!li.racikan) {
                    var mg = li.querySelector('[data-mode]:checked').value === 'mg';
                    var dosisAda = angka(li.querySelector('[data-dosis]').value) > 0;
                    (dosisAda && mg ? li.querySelector('[data-kekuatan]') : li.querySelector('[data-dosis]')).focus();
                    return dosisAda && mg
                        ? 'Tulis kekuatan 1 ' + (li.satuan || 'tab') + ' ' + li.nama + ' (mg) supaya jumlahnya terhitung.'
                        : 'Tulis dosis ' + li.nama + ', contoh 1/2 atau 200.';
                }
            }
            return null;
        }

        form.addEventListener('input', semua);
        form.addEventListener('change', semua);
        tsAturan && tsAturan.on('change', simpanDraf);
        form.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.matches('input')) {
                e.preventDefault();
            }
        });
        form.addEventListener('click', function (e) {
            if (e.target.closest('[data-tambah-bahan]')) {
                var li = tambahBahan();
                li.ts ? li.ts.focus() : li.querySelector('select').focus();
                semua();
            }
            var b = e.target.closest('[data-buang-bahan]');
            if (b) {
                var baris = b.closest('.racikan-bahan');
                baris.ts && baris.ts.destroy();
                baris.remove();
                semua();
            }
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var nama = form.querySelector('[name="nama_racik"]').value.trim();
            var aturan = nilaiAturan();
            var jml = parseInt(inJml.value, 10);
            if (!nama) {
                toast('error', 'Tulis nama racikan.');
                form.querySelector('[name="nama_racik"]').focus();
                return;
            }
            if (!aturan) {
                toast('error', 'Isi aturan pakai racikan.');
                tsAturan ? tsAturan.focus() : form.querySelector('[data-racikan-aturan]').focus();
                return;
            }
            if (!(jml >= 1)) {
                toast('error', 'Jumlah racikan minimal 1.');
                inJml.focus();
                return;
            }
            semua();
            var salah = cekBahan();
            if (salah) {
                toast('error', salah);
                return;
            }

            var teksAsli = tombolKirim.textContent;
            tombolKirim.disabled = true;
            tombolKirim.textContent = 'Mengirim…';
            kirim(opsi.urlSimpan, {
                no_rawat: opsi.noRawat,
                nama_racik: nama,
                kd_racik: form.querySelector('[name="kd_racik"]:checked').value,
                jml_dr: jml,
                aturan_pakai: aturan,
                keterangan: form.querySelector('[name="keterangan"]').value.trim(),
                detail: Array.prototype.map.call(ul.children, function (li) {
                    return { kode_brng: li.kode, p1: li.racikan.p1, p2: li.racikan.p2, kandungan: li.racikan.kandungan };
                })
            }).then(function (json) {
                tombolKirim.disabled = false;
                tombolKirim.textContent = teksAsli;
                kosongkan();
                opsi.setelahTersimpan ? opsi.setelahTersimpan(json) : toast('success', json.message || 'Racikan terkirim.');
            }).catch(function (err) {
                tombolKirim.disabled = false;
                tombolKirim.textContent = teksAsli;
                toast('error', err.message);
            });
        });

        var adaDraf = pulihkan();
        semua();

        return { adaDraf: adaDraf };
    }

    window.Racikan = { pasang: pasang, angka: angka, pecahan: pecahan, kekuatanDariNama: kekuatanDariNama };
})();
