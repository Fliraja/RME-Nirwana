/*
 * Kotak resep ketik bebas (partials/resep_ketik.blade.php, design.md bagian 15).
 * PembacaResep membaca tulisan di browser; perubahan dokter di hasil baca disimpan per teks baris di `keadaan`,
 * sehingga mengubah satu baris tidak menghapus pilihan di baris lain. Server memeriksa ulang semuanya saat dikirim.
 */
(function (jendela) {
    'use strict';

    var Pembaca = jendela.PembacaResep;
    var ATURAN_MAKS = 150;
    var PILIHAN_MAKS = 8;
    var PEMISAH = '\u0001';

    function ambil(keadaan, k) {
        return Object.prototype.hasOwnProperty.call(keadaan.per, k) ? keadaan.per[k] : {};
    }

    /** Perubahan dokter untuk satu baris atau bahan; dibuat bila belum ada. */
    function isi(keadaan, k) {
        if (!Object.prototype.hasOwnProperty.call(keadaan.per, k)) keadaan.per[k] = {};
        return keadaan.per[k];
    }

    function pilih(keadaan, b, kode) {
        isi(keadaan, b.k).kode = kode;
        isi(keadaan, b.k).ganti = false;
        if (!b.bisaDiingat) return;
        keadaan.ingatan = keadaan.ingatan.filter(function (p) { return p.kunci !== b.kunci || p.dosis !== b.dosisTulis; });
        keadaan.ingatan.push({ kunci: b.kunci, dosis: b.dosisTulis, kode_brng: kode });
    }

    function pasangPilihan(b, indeks, keadaan) {
        var u = ambil(keadaan, b.k);
        // Pengganti karena habis, atau pengganti obat yang namanya sudah cocok, hanya berlaku untuk resep ini.
        b.bisaDiingat = b.bolehIngat && (!b.barang || (b.dariIngatan && b.barang.stok > 0));
        if (u.kode) {
            var barang = indeks.filter(function (o) { return o.kode === u.kode; })[0];
            if (barang) {
                b.dariIngatan = b.dariIngatan && b.barang === barang;
                b.barang = barang;
            }
        }
        b.ganti = !!u.ganti;
        b.diingat = !!b.barang && keadaan.ingatan.some(function (p) {
            return p.kunci === b.kunci && p.dosis === b.dosisTulis && p.kode_brng === b.barang.kode;
        });
    }

    function pasangAngka(o, keadaan) {
        var u = ambil(keadaan, o.k);
        o.jumlahTeks = u.jumlah !== undefined ? u.jumlah : (o.jumlah === null ? '' : String(o.jumlah));
        o.jumlah = jendela.Racikan.angka(o.jumlahTeks);
        if (u.aturan !== undefined) o.aturan = u.aturan;
    }

    function pasangDosis(b, keadaan) {
        var u = ambil(keadaan, b.k);
        if (u.dosis !== undefined) b.dosis = u.dosis;
        if (u.mode) b.mode = u.mode;
        b.bagian = jendela.Racikan.angka(b.dosis) > 0 ? Pembaca.bagian(b) : null;
    }

    function masalahBarang(b, sudahAda) {
        if (!b.barang) return b.alasan;
        if (b.barang.stok <= 0) return 'Stok ' + b.barang.nama + ' habis, silakan diganti.';
        if (sudahAda[b.barang.kode]) return b.barang.nama + ' sudah ada di baris lain.';
        sudahAda[b.barang.kode] = true;
        return '';
    }

    /** Mengisi masalah per barang dan daftar salah per baris. */
    function periksa(butir) {
        var sudahAda = Object.create(null);
        butir.forEach(function (o) {
            var racikan = o.jenis === 'racikan';
            o.salah = [];
            if (o.lepas) return;
            (racikan ? o.bahan : [o]).forEach(function (b) {
                b.masalah = masalahBarang(b, sudahAda);
                if (b.masalah) o.salah.push('barang');
                if (racikan && b.barang && !b.bagian) o.salah.push('dosis');
            });
            var sah = racikan ? o.jumlah >= 1 && o.jumlah <= 999 && o.jumlah % 1 === 0 : o.jumlah >= 1;
            if (!sah) o.salah.push('jumlah');
            if (!o.aturan || o.aturan.length > ATURAN_MAKS) o.salah.push('aturan');
            if (racikan && !o.kd_racik) o.salah.push('bentuk');
            if (racikan && !o.dtd && !o.yakin) o.salah.push('yakin');
        });
        return butir;
    }

    function olah(teks, indeks, padanan, keadaan, daftarBentuk) {
        var kemunculan = Object.create(null);
        return periksa(Pembaca.baca(teks, indeks, keadaan.ingatan.concat(padanan)).map(function (o) {
            var ke = kemunculan[o.teks] = (kemunculan[o.teks] || 0) + 1;
            o.k = o.teks + (ke > 1 ? PEMISAH + ke : '');
            var u = ambil(keadaan, o.k);
            o.lepas = !!u.lepas;
            pasangAngka(o, keadaan);
            if (o.jenis === 'obat') {
                pasangPilihan(o, indeks, keadaan);
                return o;
            }
            var bentuk = daftarBentuk.filter(function (x) {
                return u.bentuk ? x.kd_racik === u.bentuk : (o.bentuk && x.nm_racik.toLowerCase() === o.bentuk.toLowerCase());
            })[0];
            o.kd_racik = bentuk ? bentuk.kd_racik : null;
            o.satuan = bentuk ? bentuk.satuan : 'racikan';
            o.yakin = !!u.yakin;
            o.bahan.forEach(function (b, i) {
                b.k = o.k + PEMISAH + 'b' + i;
                pasangPilihan(b, indeks, keadaan);
                pasangDosis(b, keadaan);
            });
            return o;
        }));
    }

    function kirimBahan(b) {
        var mg = b.mode === 'mg', dosisBarang = b.barang.satuanDosis === 'mg' ? b.barang.dosis : null;
        var p = jendela.Racikan.pecahan(b.bagian);
        if (Math.abs(p[0] / p[1] - b.bagian) > 1e-6) p = mg ? [jendela.Racikan.angka(b.dosis), dosisBarang] : [b.bagian, 1];
        var kandungan = mg ? jendela.Racikan.angka(b.dosis) : (dosisBarang ? b.bagian * dosisBarang : null);
        return {
            kode_brng: b.barang.kode, p1: p[0], p2: p[1],
            kandungan: kandungan ? String(Math.round(kandungan * 100) / 100).slice(0, 10) : ''
        };
    }

    /** Isi permintaan simpan dari butir yang sudah diperiksa; baris yang dilewati tidak ikut. */
    function susunKiriman(butir) {
        var kiriman = { obat: [], racikan: [], padanan: [] };
        butir.filter(function (o) { return !o.lepas; }).forEach(function (o) {
            if (o.jenis === 'obat') {
                kiriman.obat.push({ kode_obat: o.barang.kode, jumlah: o.jumlah, aturan_pakai: o.aturan });
            } else {
                kiriman.racikan.push({
                    nama_racik: o.nama, kd_racik: o.kd_racik, jml_dr: o.jumlah, aturan_pakai: o.aturan, detail: o.bahan.map(kirimBahan)
                });
            }
            (o.jenis === 'obat' ? [o] : o.bahan).forEach(function (b) {
                if (b.diingat) kiriman.padanan.push({ kunci: b.kunci, dosis: b.dosisTulis, kode_brng: b.barang.kode });
            });
        });
        return kiriman;
    }

    // Koma di aturan lama akan terbaca sebagai pemisah obat.
    function aturanSebaris(aturan) {
        return String(aturan || '').replace(/\s*(?:[;\n]|,(?!\d))\s*/g, ' ').trim();
    }

    function barisSalinan(item) {
        return [String(item.nama).trim(), aturanSebaris(item.aturan), '(' + String(item.jumlah).replace('.', ',') + ')'].filter(Boolean).join(' ');
    }

    /** Menambah obat dari resep terakhir sebagai baris teks; barangnya ditunjuk lewat kode, bukan dibaca ulang dari nama. */
    function tambahSalinan(teks, daftar, indeks, keadaan) {
        var baris = teks.trim() ? teks.trim().split('\n') : [];
        daftar.forEach(function (item) {
            var baru = barisSalinan(item);
            if (baris.indexOf(baru) >= 0) return;
            baris.push(baru);
            var butir = Pembaca.baca(baru, indeks);
            if (butir.length !== 1) return;
            Object.assign(isi(keadaan, butir[0].teks), {
                kode: String(item.kode_brng), jumlah: String(item.jumlah).replace('.', ','), aturan: aturanSebaris(item.aturan), lepas: false
            });
        });
        return baris.join('\n');
    }

    function angkaId(n) {
        return String(Math.round(n * 100) / 100).replace('.', ',');
    }

    function buat(tag, atribut, anak) {
        var el = document.createElement(tag);
        Object.keys(atribut || {}).forEach(function (n) {
            var v = atribut[n];
            if (n === 'text') el.textContent = v;
            else if (n === 'klik') el.addEventListener('click', v);
            else if (v !== false && v !== null && v !== undefined) el.setAttribute(n, v === true ? '' : v);
        });
        (anak || []).forEach(function (a) { if (a) el.appendChild(a); });
        return el;
    }

    function pasang(el, opsi) {
        if (!el || el.resepKetik) return el ? el.resepKetik : null;

        var kotak = el.querySelector('[data-ketik-teks]');
        var wadah = el.querySelector('[data-ketik-hasil]');
        var status = el.querySelector('[data-ketik-katalog]');
        var ringkas = el.querySelector('[data-ketik-ringkas]');
        var tombolKirim = el.querySelector('[data-ketik-kirim]');
        var daftarBentuk = JSON.parse(el.dataset.bentuk);
        var kunciDraf = 'resep-ketik:' + opsi.noRawat;
        var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
        var indeks = null, padanan = [], butir = [], keadaan = { per: {}, ingatan: [] };
        var memuat = false, mengirim = false, tunda = null;
        // Isian hasil baca tidak dibuat ulang saat diketik; bagian yang ikut berubah mendaftarkan penyegarnya di sini.
        var penyegar = [];

        function simpanDraf() {
            try {
                if (kotak.value.trim()) sessionStorage.setItem(kunciDraf, JSON.stringify({ teks: kotak.value, keadaan: keadaan }));
                else sessionStorage.removeItem(kunciDraf);
            } catch (e) { /* sessionStorage tidak tersedia: draf tidak disimpan */ }
        }

        function pulihkanDraf() {
            try {
                var d = JSON.parse(sessionStorage.getItem(kunciDraf) || 'null');
                if (d && d.keadaan && d.keadaan.per && Array.isArray(d.keadaan.ingatan)) {
                    kotak.value = d.teks;
                    keadaan = d.keadaan;
                }
            } catch (e) { /* draf rusak: mulai dari kosong */ }
        }

        function dinamis(fn) {
            var d = buat('div');
            function segar() { d.replaceChildren.apply(d, [].concat(fn() || []).filter(Boolean)); }
            penyegar.push(segar);
            segar();
            return d;
        }

        function pesan(teks) { return teks ? buat('div', { 'class': 'ketik-masalah', text: teks }) : null; }

        function segarkan() {
            periksa(butir);
            penyegar.forEach(function (f) { f(); });
            simpanDraf();
        }

        function isian(o, nama, kolom, nilai, atribut, terapkan) {
            var i = buat('input', Object.assign({ type: 'text', 'class': 'form-control form-control-sm', 'data-isian': o.k + '|' + nama, autocomplete: 'off' }, atribut));
            i.value = nilai;
            i.addEventListener('input', function () {
                isi(keadaan, o.k)[nama] = i.value.trim();
                terapkan();
                segarkan();
            });
            penyegar.push(function () {
                var salah = kolom();
                i.classList.toggle('is-invalid', salah);
                i.setAttribute('aria-invalid', String(salah));
            });
            return i;
        }

        function tombolPilihan(b, barang) {
            var habis = barang.stok <= 0;
            return buat('button', {
                type: 'button', 'class': 'btn btn-sm ketik-garis', disabled: habis,
                klik: function () { pilih(keadaan, b, barang.kode); gambar(b.k); }
            }, [
                buat('span', { text: barang.nama }),
                buat('small', { text: habis ? 'habis' : 'stok ' + angkaId(barang.stok) + ' ' + barang.sat })
            ]);
        }

        function pilihanBarang(b) {
            var saran = b.pilihan.filter(function (o) { return o !== b.barang; }).slice(0, PILIHAN_MAKS);
            var opsiBarang = buat('div', { 'class': 'ketik-opsi' }, saran.map(function (o) { return tombolPilihan(b, o); }));
            var kosong = buat('div', { 'class': 'ketik-tulis', role: 'status' });
            var cari = buat('input', {
                type: 'text', 'class': 'form-control form-control-sm ketik-cari', placeholder: 'Cari obat lain',
                'aria-label': 'Cari obat untuk ' + b.teks, autocomplete: 'off', 'data-isian': b.k + '|cari'
            });
            cari.addEventListener('input', function () {
                var kata = cari.value.trim().toLowerCase(), k = Pembaca.kunci(kata), hasil = saran;
                if (kata.length >= 2) {
                    hasil = indeks.filter(function (o) { return o.namaKecil.indexOf(kata) >= 0 || (k.length >= 3 && o.kNama.indexOf(k) >= 0); })
                        .sort(function (x, y) { return (x.stok <= 0) - (y.stok <= 0); }).slice(0, PILIHAN_MAKS);
                }
                opsiBarang.replaceChildren.apply(opsiBarang, hasil.map(function (o) { return tombolPilihan(b, o); }));
                kosong.textContent = kata.length >= 2 && !hasil.length ? '"' + cari.value.trim() + '" belum ditemukan.' : '';
            });
            return [opsiBarang, cari, kosong];
        }

        function kolomBarang(b) {
            var anak = [
                buat('div', { 'class': 'ketik-nama', text: b.barang ? b.barang.nama : (b.nama || b.teks) }),
                buat('div', { 'class': 'ketik-tulis', text: 'ditulis: ' + b.teks })
            ];
            if (b.masalah || b.ganti) {
                if (b.masalah) anak.push(pesan(b.masalah));
                anak = anak.concat(pilihanBarang(b));
                if (b.ganti) anak.push(tautan('Batal ganti', 'Batal ganti ' + b.barang.nama, b.k, function () { isi(keadaan, b.k).ganti = false; }));
            } else {
                if (b.diingat) anak.push(buat('div', { 'class': 'ketik-tulis', text: 'akan diingat untuk resep berikutnya' }));
                else if (b.dariIngatan) anak.push(buat('div', { 'class': 'ketik-tulis', text: 'sesuai pilihan Anda sebelumnya' }));
                anak.push(tautan('Ganti obat', 'Ganti ' + b.barang.nama, b.k, function () { isi(keadaan, b.k).ganti = true; }));
            }
            return buat('div', { 'class': 'ketik-barang' }, anak);
        }

        function tautan(teks, label, k, ubah) {
            return buat('button', {
                type: 'button', 'class': 'btn btn-sm ketik-tautan', text: teks, 'aria-label': label, 'data-isian': k + '|ganti',
                klik: function () { ubah(); gambar(k); }
            });
        }

        function kolomJumlah(o) {
            var racikan = o.jenis === 'racikan', salah = function () { return o.salah.indexOf('jumlah') >= 0; };
            var i = isian(o, 'jumlah', salah, o.jumlahTeks, { inputmode: racikan ? 'numeric' : 'decimal', maxlength: 7, 'aria-label': 'Jumlah ' + o.nama }, function () { pasangAngka(o, keadaan); });
            return buat('div', { 'class': 'ketik-jumlah' }, [
                buat('span', { 'class': 'racikan-label', text: 'Jumlah' }),
                buat('div', { 'class': 'ketik-angka' }, [i, buat('span', { text: racikan ? o.satuan : (o.barang ? o.barang.sat : '') })]),
                dinamis(function () {
                    if (!salah()) return null;
                    return pesan(!o.jumlahTeks ? 'Belum ditulis' : (racikan ? 'Isi angka bulat 1 sampai 999' : 'Isi angka, minimal 1'));
                })
            ]);
        }

        function kolomAturan(o) {
            var salah = function () { return o.salah.indexOf('aturan') >= 0; };
            var i = isian(o, 'aturan', salah, o.aturan, { 'aria-label': 'Aturan pakai ' + o.nama }, function () { pasangAngka(o, keadaan); });
            return buat('div', { 'class': 'ketik-aturan' }, [
                buat('span', { 'class': 'racikan-label', text: 'Aturan pakai' }), i,
                dinamis(function () { return salah() ? pesan(o.aturan ? 'Paling banyak ' + ATURAN_MAKS + ' karakter' : 'Belum ditulis') : null; })
            ]);
        }

        function peringatanStok(barang, total) {
            return total > barang.stok
                ? buat('div', { 'class': 'racikan-hasil-stok', text: 'Melebihi stok apotek (' + angkaId(barang.stok) + ' ' + barang.sat + '). Tetap bisa dikirim.' })
                : null;
        }

        function kolomDosis(o, b, nomor) {
            var satuan = b.barang ? b.barang.sat : 'tab';
            var salah = function () { return !!b.barang && !b.bagian; };
            var i = isian(b, 'dosis', salah, b.dosis || '', { maxlength: 10, inputmode: 'decimal', placeholder: '1/2', 'aria-label': 'Dosis ' + b.nama + ' per ' + o.satuan }, function () { pasangDosis(b, keadaan); });
            var pilihanMode = [['sat', satuan], ['mg', 'mg']].map(function (m) {
                var r = buat('input', { type: 'radio', name: el.id + '-m-' + nomor, value: m[0], checked: b.mode === m[0], 'data-isian': b.k + '|mode' + m[0] });
                r.addEventListener('change', function () {
                    isi(keadaan, b.k).mode = m[0];
                    pasangDosis(b, keadaan);
                    segarkan();
                });
                return buat('label', {}, [r, buat('span', { text: m[1] })]);
            });
            return buat('div', { 'class': 'ketik-dosis' }, [
                buat('span', { 'class': 'racikan-label', text: 'Dosis per ' + o.satuan }),
                buat('div', { 'class': 'ketik-angka' }, [i, buat('div', { 'class': 'racikan-mode', role: 'radiogroup', 'aria-label': 'Satuan dosis ' + b.nama }, pilihanMode)]),
                dinamis(function () {
                    if (!b.barang) return buat('div', { 'class': 'ketik-tulis', text: 'Menunggu obat dipilih' });
                    if (!b.bagian) {
                        var tanpaMg = b.mode === 'mg' && jendela.Racikan.angka(b.dosis) > 0;
                        return pesan(tanpaMg ? 'Nama obat ini tidak memuat mg, pilih satuan ' + satuan + '.' : (b.dosis ? 'Isi angka, contoh 1/2 atau 200' : 'Belum ditulis'));
                    }
                    var total = o.salah.indexOf('jumlah') < 0 ? b.bagian * o.jumlah : null;
                    return [
                        buat('div', { 'class': 'ketik-hitung', text: angkaId(b.bagian) + ' ' + satuan + ' per ' + o.satuan }),
                        total ? buat('div', { 'class': 'ketik-tulis', text: 'total ' + angkaId(total) + ' ' + satuan + ' untuk ' + o.jumlah + ' ' + o.satuan }) : null,
                        total ? peringatanStok(b.barang, total) : null
                    ];
                })
            ]);
        }

        function tombolLewati(o) {
            return buat('button', {
                type: 'button', 'class': 'btn btn-sm ketik-lewati', text: 'Lewati', 'aria-label': 'Lewati ' + o.teks, 'data-isian': o.k + '|lewati',
                klik: function () { isi(keadaan, o.k).lepas = true; gambar(o.k); }
            });
        }

        function pilihanBentuk(o) {
            return buat('div', { 'class': 'ketik-opsi', role: 'group', 'aria-label': 'Bentuk ' + o.nama }, daftarBentuk.map(function (x) {
                return buat('button', {
                    type: 'button', 'class': 'btn btn-sm ketik-garis', text: x.nm_racik, 'aria-pressed': String(x.kd_racik === o.kd_racik), 'data-isian': o.k + '|bentuk' + x.kd_racik,
                    klik: function () { isi(keadaan, o.k).bentuk = x.kd_racik; gambar(); }
                });
            }));
        }

        function centangPerSatuan(o) {
            var c = buat('input', { type: 'checkbox', 'class': 'form-check-input', checked: o.yakin, 'data-isian': o.k + '|yakin' });
            c.addEventListener('change', function () {
                isi(keadaan, o.k).yakin = o.yakin = c.checked;
                segarkan();
            });
            return buat('label', { 'class': 'ketik-yakin' }, [c, buat('span', { text: 'Dosis per ' + o.satuan + ', bukan total' })]);
        }

        function barisHasil(o, urut) {
            if (o.lepas) {
                return buat('li', { 'class': 'ketik-butir', 'data-butir': o.k }, [
                    buat('span', { 'class': 'ketik-tulis', text: 'Dilewati, tidak ikut dikirim: ' + o.teks }),
                    buat('button', {
                        type: 'button', 'class': 'btn btn-sm ketik-garis', text: 'Baca lagi', 'aria-label': 'Baca lagi ' + o.teks, 'data-isian': o.k + '|baca',
                        klik: function () { isi(keadaan, o.k).lepas = false; gambar(o.k); }
                    })
                ]);
            }
            var li = buat('li', { 'class': 'ketik-butir', 'data-butir': o.k });
            penyegar.push(function () { li.classList.toggle('ketik-cek', o.salah.length > 0); });
            if (o.jenis === 'obat') {
                li.append(
                    buat('div', { 'class': 'ketik-baris' }, [kolomBarang(o), kolomJumlah(o), kolomAturan(o), tombolLewati(o)]),
                    dinamis(function () { return o.barang && !o.masalah ? peringatanStok(o.barang, o.jumlah) : null; })
                );
                return li;
            }
            li.append(
                buat('div', { 'class': 'ketik-baris' }, [
                    buat('div', { 'class': 'ketik-barang' }, [
                        buat('div', { 'class': 'ketik-nama', text: o.nama }), pilihanBentuk(o), o.kd_racik ? null : pesan('Bentuk belum dipilih')
                    ]),
                    kolomJumlah(o), kolomAturan(o), tombolLewati(o)
                ]),
                buat('ul', { 'class': 'ketik-bahan', 'aria-label': 'Bahan ' + o.nama }, o.bahan.map(function (b, i) {
                    return buat('li', { 'class': 'ketik-baris-bahan', 'data-butir': b.k }, [kolomBarang(b), kolomDosis(o, b, urut + '-' + i)]);
                }))
            );
            if (!o.dtd) li.append(centangPerSatuan(o));
            return li;
        }

        function aktif() { return butir.filter(function (o) { return !o.lepas; }); }

        function tulisRingkasan() {
            var semua = aktif(), cek = semua.filter(function (o) { return o.salah.length; }).length;
            ringkas.textContent = semua.length ? semua.length + ' baris resep' + (cek ? ', ' + cek + ' perlu dicek' : ', siap dikirim') : '';
        }

        function cariIsian(nama) {
            return Array.prototype.filter.call(wadah.querySelectorAll('[data-isian]'), function (e) { return e.dataset.isian === nama; })[0];
        }

        /** Kontrol pertama yang perlu diisi di dalam satu elemen. */
        function isianBermasalah(dalam) {
            var baris = dalam.matches('.ketik-cek') ? dalam : dalam.querySelector('.ketik-cek');
            baris = baris || (dalam.closest && dalam.closest('.ketik-cek'));
            if (!baris) return null;
            return baris.querySelector('.ketik-masalah ~ .ketik-opsi button:not(:disabled), .ketik-masalah ~ .ketik-cari, input.is-invalid')
                || (baris.querySelector('.ketik-opsi[role="group"] [aria-pressed="true"]') ? null : baris.querySelector('.ketik-opsi[role="group"] button'))
                || baris.querySelector('.ketik-yakin input');
        }

        /** Membaca ulang dan menggambar hasil. Dengan k: fokus pindah ke isian berikutnya di baris itu. */
        function gambar(k) {
            clearTimeout(tunda);
            var fokusLama = document.activeElement && wadah.contains(document.activeElement) ? document.activeElement.dataset.isian : null;
            penyegar = [tulisRingkasan];
            butir = indeks ? olah(kotak.value, indeks, padanan, keadaan, daftarBentuk) : [];
            wadah.replaceChildren(butir.length
                ? buat('ol', { 'class': 'ketik-daftar' }, butir.map(barisHasil))
                : buat('p', { 'class': 'ketik-kosong', text: indeks || !kotak.value.trim() ? 'Belum ada resep. Hasilnya muncul di sini saat Anda mengetik.' : 'Tulisan dibaca setelah daftar obat selesai dimuat.' }));
            penyegar.forEach(function (f) { f(); });
            simpanDraf();

            var tujuan = null;
            if (k !== undefined) {
                var li = Array.prototype.filter.call(wadah.querySelectorAll('[data-butir]'), function (e) { return e.dataset.butir === k; })[0];
                tujuan = ambil(keadaan, k).ganti ? cariIsian(k + '|cari')
                    : (li && !ambil(keadaan, k).lepas && isianBermasalah(li)) || cariIsian(k + '|baca') || cariIsian(k + '|ganti') || cariIsian(k + '|lewati');
            }
            tujuan = tujuan || (fokusLama && cariIsian(fokusLama));
            if (tujuan) tujuan.focus();
        }

        function tampilkanStatus(teks, cobaLagi) {
            status.hidden = !teks;
            status.replaceChildren(buat('span', { text: teks || '' }));
            if (cobaLagi) status.appendChild(buat('button', { type: 'button', 'class': 'btn btn-sm ketik-garis', text: 'Coba lagi', klik: function () { muatKatalog(); } }));
        }

        /** diam: menyegarkan stok di belakang layar; kegagalannya tidak mengganggu karena daftar lama masih ada. */
        function muatKatalog(diam) {
            if (memuat) return;
            memuat = true;
            if (!diam) tampilkanStatus('Memuat daftar obat…');
            fetch(opsi.urlKatalog, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status)); })
                .then(function (json) {
                    indeks = Pembaca.siapkan(json.obat);
                    padanan = json.padanan;
                    tampilkanStatus('');
                    gambar();
                })
                .catch(function () {
                    if (!diam) tampilkanStatus('Daftar obat gagal dimuat. Tulisan Anda tidak hilang.', true);
                })
                .then(function () { memuat = false; });
        }

        function pesanGagal(res, json) {
            if (res.status === 401 || res.status === 419) return 'Sesi login habis. Muat ulang halaman lalu masuk lagi, tulisan resep tetap tersimpan di tab ini.';
            if (json.errors) return Object.values(json.errors)[0][0];
            return (res.status < 500 && json.message) || 'Resep gagal dikirim (HTTP ' + res.status + '). Tulisan Anda tidak hilang.';
        }

        function setMengirim(ya) {
            mengirim = ya;
            tombolKirim.disabled = ya;
            tombolKirim.textContent = ya ? 'Mengirim…' : 'Kirim resep';
            kotak.readOnly = ya;
            wadah.inert = ya;
        }

        function kirim() {
            if (mengirim) return;
            if (!indeks) {
                ringkas.textContent = 'Daftar obat belum dimuat.';
                return;
            }
            gambar();
            if (!aktif().length) {
                ringkas.textContent = 'Belum ada obat yang bisa dikirim.';
                kotak.focus();
                return;
            }
            if (aktif().some(function (o) { return o.salah.length; })) {
                var salah = isianBermasalah(wadah);
                if (salah) {
                    salah.focus({ preventScroll: true });
                    salah.scrollIntoView({ block: 'center' });
                }
                return;
            }

            setMengirim(true);
            fetch(opsi.urlSimpan, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(Object.assign({ no_rawat: opsi.noRawat }, susunKiriman(butir)))
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    if (!res.ok) {
                        var galat = new Error(pesanGagal(res, json));
                        galat.stokBerubah = res.status === 409;
                        throw galat;
                    }
                    return json;
                });
            }, function () {
                throw new Error('Tidak tersambung ke server. Tulisan Anda tidak hilang. Lihat dulu Daftar Resep Pasien sebelum mengirim ulang.');
            }).then(function (json) {
                padanan = keadaan.ingatan.concat(padanan);
                keadaan = { per: {}, ingatan: [] };
                kotak.value = '';
                setMengirim(false);
                gambar();
                opsi.setelahTersimpan(json);
            }).catch(function (galat) {
                setMengirim(false);
                if (galat.stokBerubah) muatKatalog(true);
                opsi.setelahGagal(galat.message);
            });
        }

        kotak.addEventListener('input', function () {
            clearTimeout(tunda);
            simpanDraf();
            tunda = setTimeout(function () { gambar(); }, 300);
        });
        tombolKirim.addEventListener('click', kirim);

        pulihkanDraf();
        gambar();

        el.resepKetik = {
            buka: function () { if (!indeks) muatKatalog(); },
            kodeBarang: function () {
                gambar();
                return aktif().reduce(function (kode, o) {
                    return kode.concat((o.jenis === 'obat' ? [o] : o.bahan).filter(function (b) { return b.barang; }).map(function (b) { return b.barang.kode; }));
                }, []);
            },
            salin: function (daftar) {
                kotak.value = tambahSalinan(kotak.value, daftar, indeks || [], keadaan);
                gambar();
                kotak.focus();
            }
        };
        return el.resepKetik;
    }

    jendela.ResepKetik = {
        pasang: pasang, olah: olah, isi: isi, pilih: pilih, susunKiriman: susunKiriman, barisSalinan: barisSalinan, tambahSalinan: tambahSalinan
    };
})(window);
