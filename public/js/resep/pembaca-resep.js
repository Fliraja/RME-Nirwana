/*
 * Membaca resep yang diketik bebas menjadi daftar obat dan racikan, seluruhnya di browser.
 * Barang hanya dipilih otomatis bila tidak ada keraguan; selain itu barang = null dan dokter memilih dari pilihan.
 * Aturan lengkap: docs/superpowers/specs/2026-12-28-resep-ketik-bebas-design.md
 */
(function (jendela) {
    'use strict';

    var ANGKA = '\\d+(?:[.,]\\d+)?';
    var KATA_ATURAN = /^(sesudah|setelah|sebelum|saat|malam|pagi|siang|sore|bila|jika|kalau|kalo|prn|selama|selang|seminggu|oles|tetes|sehari|tiap|setiap|ac|pc|bersama|habis)\b/i;
    var AWAL_ATURAN = /\s(?=(?:sesudah|setelah|sebelum|saat|malam|pagi|siang|sore|bila|jika|kalau|kalo|prn|selama|selang|seminggu|oles|sehari|tiap|setiap|bersama|habis)\b)/i;
    // 3x1, 3 x 1/2, 3 dd 1, 2x10 unit, 10-0-10, 10 unit
    var SIGNA = /(\d+\s*-\s*\d+(?:\/\d+)?\s*-\s*\d+(?:\/\d+)?|\d+\s*(?:[x*]|dd\b)\s*(?:c\s?\d+|\d+\/\d+|\d+(?:[.,]\d+)?)?(?:\s*(?:unit|iu|u)\b)?|\b\d+\s*(?:unit|u)\b)/i;
    var DOSIS_BERSATUAN = new RegExp('(^|[^\\d.,\\/])(' + ANGKA + ')(?:\\/' + ANGKA + ')?\\s*(mcg|mg|gr|g|ml|iu|%)(?![a-z])', 'i');
    // Dua huruf sebelum angka: ACARBOSE100 berdosis, VITAMIN B6 tidak.
    var DOSIS_POLOS = new RegExp('(\\s|[a-z]{2})(' + ANGKA + ')(?:\\/' + ANGKA + ')?(?![a-z\\d])', 'i');
    var DOSIS_BAHAN = new RegExp('(\\s|[a-z]{2})(\\d+\\/\\d+|' + ANGKA + ')\\s*(tab\\w*|tav|ta|caps?|kaps?|mg)?\\s*$', 'i');
    var KATA_PADAT = /\b(tab|tablet|caps?|kaps\w*|kaplet)\b/i;
    var SEDIAAN = [
        ['sirup', /\b(syr\w*|sirup|susp\w*|elixir)\b/i],
        ['tetes', /\b(drops?|tetes|ed)\b/i],
        ['injeksi', /\b(inj\w*|vial|amp|ampul)\b/i],
        ['infus', /\b(infus|inf)\b/i],
        ['supositoria', /\b(supp\w*|enema)\b/i],
        ['oles', /\b(cream|krim|salep|salf|gel|oint\w*|eo)\b/i],
        ['nebul', /\b(nebul\w*)\b/i]
    ];
    var KATA_SEDIAAN = /\b(syr\w*|sirup|susp\w*|elixir|drops?|tetes|ed|inj\w*|vial|amp|ampul|infus|inf|supp\w*|enema|cream|krim|salep|salf|gel|oint\w*|eo|nebul\w*|tab|tablet|caps?|kapsul|kaplet|bpjs|fc)\b/ig;
    var BENTUK = [
        ['Kapsul', /\b(kaps\w*|caps\w*|capsiul)\b/i, 'kapsul'],
        ['Puyer', /\b(puyer|pulv\w*|bungkus|bks)\b/i, 'bungkus'],
        ['Salep', /\b(salep|salf|ungt?|cream|krim)\b/i, 'pot'],
        ['Sirup', /\b(sirup|syr\w*)\b/i, 'botol']
    ];
    var EKOR_RACIKAN = /^(m\.?\s?f\b|d\.?\s?t\.?\s?d\b|buat\b|kaps|caps|puyer|pulv|bungkus|bks|salep|salf|ungt?\b|cream|krim|sirup|syr|\d|\()/i;
    // "tiap 6 jam 10" tetap berjumlah 10, lihat TIAP_JAM.
    var BUKAN_JUMLAH = /(?:\b(?:sehari|kali|x|tiap|setiap|selama|pukul|pkl|tgl|tanggal|iter|usia|umur|jam)\.?|[<>=])$/i;
    var TIAP_JAM = /\b(?:tiap|setiap|selang|per)\s*\d+(?:\s*-\s*\d+)?\s*jam$/i;
    var AWAL_RACIKAN = /^\((?=[^)]*[a-z]{3})/i;

    // Harus sama dengan App\Support\NamaObat::kunci; hanya huruf kembar yang dirapatkan, bukan angka.
    function kunci(teks) {
        return String(teks).toLowerCase().replace(/ph/g, 'f').replace(/x/g, 'ks').replace(/c(?=[eiy])/g, 's').replace(/c/g, 'k')
            .replace(/rh/g, 'r').replace(/th/g, 't').replace(/y/g, 'i').replace(/z/g, 's').replace(/[^a-z0-9]/g, '')
            .replace(/([a-z])\1+/g, '$1').replace(/e$/, '');
    }

    function jarak(a, b) {
        var baris = [], i, j, kiriAtas, atas;
        for (j = 0; j <= b.length; j++) baris[j] = j;
        for (i = 1; i <= a.length; i++) {
            kiriAtas = baris[0];
            baris[0] = i;
            for (j = 1; j <= b.length; j++) {
                atas = baris[j];
                baris[j] = Math.min(baris[j] + 1, baris[j - 1] + 1, kiriAtas + (a[i - 1] === b[j - 1] ? 0 : 1));
                kiriAtas = atas;
            }
        }
        return baris[b.length];
    }

    function angka(teks) {
        return parseFloat(String(teks).replace(',', '.'));
    }

    function rapikan(teks) {
        return String(teks).replace(/\s+/g, ' ').trim();
    }

    /** Nama, dosis, satuan, dan sediaan dari nama barang maupun tulisan dokter. */
    function uraikan(teks) {
        var m = teks.match(DOSIS_BERSATUAN) || teks.match(DOSIS_POLOS);
        var posisi = m ? m.index + m[1].length : -1;
        var ada = posisi > 2;
        var satuan = ada && m[3] ? m[3].toLowerCase() : null;
        var sediaan = SEDIAAN.filter(function (x) { return x[1].test(teks); })[0];
        var nama = (ada ? teks.slice(0, posisi) : teks).replace(/[\s,\/]+$/, '');
        return {
            nama: nama,
            inti: nama.replace(KATA_SEDIAAN, ' ').trim(),
            dosis: ada ? angka(m[2]) : null,
            satuan: satuan === 'gr' ? 'g' : satuan,
            sediaan: sediaan ? sediaan[0] : (KATA_PADAT.test(teks) ? 'padat' : '')
        };
    }

    function siapkan(daftar) {
        return daftar.map(function (o) {
            var nama = rapikan(o.nama), u = uraikan(nama), kata = u.inti.split(/[\s\-\/]+/).filter(Boolean);
            return {
                kode: String(o.kode), nama: nama, namaKecil: nama.toLowerCase(), sat: String(o.sat), stok: Number(o.stok),
                dosis: u.dosis, satuanDosis: u.satuan, sediaan: u.sediaan || 'padat',
                kNama: kunci(nama),
                kInti: kunci(u.inti),
                kKata: kunci((nama.match(/^[a-z\-]+/i) || [''])[0]),
                kAwal: kata.map(function (_, i) { return kunci(kata.slice(0, i + 1).join('')); })
            };
        });
    }

    /** Disimpan per nama: saat mengetik hanya baris yang berubah yang perlu dicari lagi. */
    function cariNama(nama, indeks) {
        var k = kunci(nama), simpanan = indeks.hasilCari || (indeks.hasilCari = new Map());
        if (!simpanan.has(k)) simpanan.set(k, cariKunci(k, indeks));
        return simpanan.get(k);
    }

    /** yakin: nama sama atau diawali kata utuh yang sama; selain itu hanya saran. */
    function cariKunci(k, indeks) {
        var hasil;
        if (k.length < 3) return { yakin: false, hasil: [] };

        hasil = indeks.filter(function (o) { return o.kInti === k; });
        if (hasil.length) return { yakin: true, hasil: hasil };

        if (k.length >= 4) {
            hasil = indeks.filter(function (o) { return o.kAwal.indexOf(k) >= 0; });
            if (hasil.length) return { yakin: true, hasil: hasil };
            hasil = indeks.filter(function (o) { return o.kInti.indexOf(k) === 0; });
            if (hasil.length) return { yakin: false, hasil: hasil };
        }

        var batas = k.length >= 8 ? 3 : (k.length >= 5 ? 1 : 0);
        if (!batas) return { yakin: false, hasil: [] };
        // Selisih panjang adalah jarak terkecil yang mungkin; sebagian besar barang gugur tanpa dihitung.
        function dekat(b) { return Math.abs(k.length - b.length) > batas ? batas + 1 : jarak(k, b); }
        hasil = indeks.map(function (o) { return [Math.min(dekat(o.kInti), dekat(o.kKata)), o]; })
            .filter(function (x) { return x[0] <= batas; })
            .sort(function (a, b) { return a[0] - b[0]; })
            .map(function (x) { return x[1]; });
        return { yakin: false, hasil: hasil };
    }

    function satuanBeda(tulis, barang) {
        return !!(tulis && barang.satuanDosis && tulis !== barang.satuanDosis);
    }

    /** u: hasil uraikan(); padat: bahan kapsul/puyer, sirup dan sejenisnya tidak ikut. */
    function cocokkan(u, indeks, padat) {
        var c = cariNama(u.inti, indeks), semua = c.hasil;
        var hasil = { barang: null, pilihan: [], alasan: '', bolehIngat: true };
        function memilih(pilihan, alasan) {
            hasil.pilihan = pilihan.slice().sort(function (a, b) {
                return (a.stok <= 0) - (b.stok <= 0) || (u.dosis !== null ? (b.dosis === u.dosis) - (a.dosis === u.dosis) : 0);
            }).slice(0, 8);
            hasil.alasan = alasan;
            return hasil;
        }

        if (padat) semua = semua.filter(function (o) { return o.sediaan === 'padat'; });
        if (!semua.length) return memilih([], 'Obat belum ditemukan, coba cari di bawah.');
        if (!c.yakin) return memilih(semua, 'Namanya mirip dengan obat ini, klik yang sesuai.');

        var cocok = semua;
        if (u.sediaan) {
            cocok = cocok.filter(function (o) { return o.sediaan === u.sediaan; });
            if (!cocok.length) return memilih(semua, 'Bentuk sediaannya berbeda, klik yang sesuai.');
        }
        if (u.dosis !== null) {
            var sedosis = cocok.filter(function (o) { return o.dosis === u.dosis; });
            if (!sedosis.length) return memilih(semua, 'Dosis ' + String(u.dosis).replace('.', ',') + ' tidak ada di daftar, klik yang sesuai.');
            cocok = sedosis.filter(function (o) { return !satuanBeda(u.satuan, o); });
            if (!cocok.length) {
                hasil.bolehIngat = false;
                return memilih(sedosis, 'Di daftar obat tertulis ' + sedosis[0].satuanDosis + ', klik bila sesuai.');
            }
        }
        var bentukLain = !u.sediaan && cocok[0].sediaan !== 'padat' && semua.some(function (o) { return o.sediaan !== cocok[0].sediaan; });
        if (cocok.length > 1 || bentukLain) return memilih(bentukLain ? semua : cocok, 'Ada beberapa pilihan, klik yang sesuai.');

        hasil.barang = cocok[0];
        hasil.pilihan = cocok;
        return hasil;
    }

    /** Pilihan dokter sebelumnya untuk nama, sediaan, dan dosis yang sama didahulukan. */
    function tentukan(teks, indeks, padanan, padat) {
        var u = uraikan(teks), c = cocokkan(u, indeks, padat);
        var k = (kunci(u.inti) + (u.sediaan ? '-' + u.sediaan : '')).slice(0, 60);
        var dosis = u.dosis === null ? '' : String(u.dosis);
        var ingat = c.bolehIngat && (padanan || []).filter(function (p) { return p.kunci === k && p.dosis === dosis; })[0];
        var barang = ingat && indeks.filter(function (o) { return o.kode === String(ingat.kode_brng); })[0];
        if (barang && !satuanBeda(u.satuan, barang) && !(padat && barang.sediaan !== 'padat')) {
            c.barang = barang;
            c.pilihan = [barang];
            c.alasan = '';
            c.dariIngatan = true;
        }
        c.nama = u.nama;
        c.kunci = k;
        c.dosisTulis = dosis;
        return c;
    }

    function pisahBaris(teks) {
        var potongan = [], buf = '', dalam = 0, i, ch;
        function simpan(pemisah) {
            potongan.push([buf.replace(/^\s*(?:\d+[.)]\s+|r\/\s*|-\s+)/i, '').trim(), pemisah]);
            buf = '';
            dalam = 0;
        }
        for (i = 0; i < teks.length; i++) {
            ch = teks[i];
            if (ch === '(') dalam++;
            if (ch === ')') dalam = Math.max(0, dalam - 1);
            var diRacikan = dalam > 0 && /^\s*(?:\d+[.)]\s+|r\/\s*|-\s+)?\(/i.test(buf);
            if (ch === '\n') {
                var tutup = teks.indexOf(')', i), buka = teks.indexOf('(', i);
                if (!diRacikan || tutup < 0 || (buka >= 0 && buka < tutup)) { simpan('baris'); continue; }
            } else if ((ch === ',' || ch === ';') && !diRacikan && !(/\d/.test(teks[i - 1] || '') && /\d/.test(teks[i + 1] || ''))) {
                simpan('koma');
                continue;
            }
            buf += ch;
        }
        simpan('baris');

        var butir = [], sebelum = 'baris';
        potongan.forEach(function (p) {
            var s = p[0], akhir = butir[butir.length - 1];
            if (s) {
                var ekorRacikan = akhir && AWAL_RACIKAN.test(akhir) && EKOR_RACIKAN.test(s) && (sebelum === 'koma' || /\)$/.test(akhir));
                var lanjutan = akhir && sebelum === 'koma' && (/^[\d(]/.test(s) || KATA_ATURAN.test(s));
                if (!AWAL_RACIKAN.test(s) && (ekorRacikan || lanjutan)) butir[butir.length - 1] += ', ' + s;
                else butir.push(s);
            }
            sebelum = p[1];
        });
        return butir;
    }

    function ambilJumlah(s) {
        var m = s.match(/[,\s]*\(\s*(\d+)\s*(?:tab|caps?|kaps?|btl)?\s*\)?\s*$/i) || s.match(/[,\s]+(?:no\.?|jml|jumlah|#)\s*(\d+)\s*$/i);
        if (!m) {
            m = s.match(/[,\s]+(\d+)\s*(tab|tablet|caps?|kaps\w*|bks|bungkus|btl|botol|pcs)?\s*$/i);
            // "2x sehari 1", "3x1 1 tab", "jam 21", dan "demam 38" adalah takaran atau keterangan, bukan jumlah.
            var sebelum = m ? s.slice(0, m.index).trim() : '';
            if (m && ((BUKAN_JUMLAH.test(sebelum) && !TIAP_JAM.test(sebelum)) || (/\b(demam|panas|suhu)$/i.test(sebelum) && +m[1] >= 36 && +m[1] <= 42)
                || (+m[1] <= 3 && /^(tab|cap|kap)/i.test(m[2] || '')))) m = null;
        }
        return m ? { jumlah: +m[1], sisa: s.slice(0, m.index).trim() } : { jumlah: null, sisa: s.trim() };
    }

    function rapikanAturan(teks) {
        return rapikan(teks).replace(/\s+,/g, ',').replace(/^[\s,]+|[\s,]+$/g, '');
    }

    /** Nama persis dari master di awal baris, misalnya hasil salinan resep terakhir. */
    function namaLengkap(s, indeks) {
        var kecil = s.toLowerCase(), panjang = 0, hasil = [];
        indeks.forEach(function (o) {
            var n = o.nama.length;
            if (!n || n < panjang || kecil.lastIndexOf(o.namaKecil, 0) !== 0) return;
            // "calbes 1x1" belum tentu CALBES bila ada CALBES D; tulisan yang persis sama atau berdosis cukup jelas.
            if (s.slice(0, n) !== o.nama && o.dosis === null) return;
            var sisa = s.slice(n).replace(/^[\s,]+/, ''), g = sisa.match(SIGNA);
            if (sisa && !(/^[\s,(]/.test(s[n]) && (sisa[0] === '(' || (g && g.index === 0) || KATA_ATURAN.test(sisa)))) return;
            if (n > panjang) hasil = [];
            panjang = n;
            hasil.push(o);
        });
        return hasil;
    }

    function bacaObat(s, indeks, padanan) {
        var penuh = namaLengkap(s, indeks), a, c;
        if (penuh.length) {
            var ekor = s.slice(penuh[0].nama.length).replace(/^[\s,]+/, ''), awal = ekor.match(/^\(\s*(\d+)\s*\)[\s,]*(?=\S)/);
            a = ambilJumlah(' ' + (awal ? ekor.slice(awal[0].length) : ekor));
            if (awal && a.jumlah === null) a.jumlah = +awal[1];
            c = tentukan(penuh[0].nama, indeks, []);
            return {
                jenis: 'obat', teks: s, nama: penuh[0].nama, barang: penuh.length === 1 ? penuh[0] : null, pilihan: penuh,
                alasan: penuh.length === 1 ? '' : 'Ada beberapa pilihan, klik yang sesuai.',
                aturan: rapikanAturan(a.sisa), jumlah: a.jumlah, kunci: c.kunci, dosisTulis: c.dosisTulis, bolehIngat: false
            };
        }

        var g = s.match(SIGNA), depan = s, aturan = '', jumlah = null, m;
        if (g) {
            depan = s.slice(0, g.index);
            a = ambilJumlah(s.slice(g.index + g[0].length));
            aturan = g[0].trim() + ' ' + a.sisa;
            jumlah = a.jumlah;
        } else if ((m = s.match(AWAL_ATURAN))) {
            depan = s.slice(0, m.index);
            a = ambilJumlah(s.slice(m.index));
            aturan = a.sisa;
            jumlah = a.jumlah;
        }
        m = depan.match(/\(\s*(\d+)\s*\)?\s*,?\s*$/);
        if (m) {
            if (jumlah === null) jumlah = +m[1];
            depan = depan.slice(0, m.index);
        }
        m = depan.match(/\s(\d+\s*(?:tab|tablet))\s*,?\s*$/i);
        if (m) {
            aturan += ' ' + m[1];
            depan = depan.slice(0, m.index);
        }

        c = tentukan(rapikanAturan(depan), indeks, padanan);
        return {
            jenis: 'obat', teks: s, nama: c.nama, barang: c.barang, pilihan: c.pilihan, alasan: c.alasan,
            aturan: rapikanAturan(aturan), jumlah: jumlah, kunci: c.kunci, dosisTulis: c.dosisTulis, bolehIngat: c.bolehIngat,
            dariIngatan: !!c.dariIngatan
        };
    }

    function bacaBahan(s, indeks, padanan, padat) {
        var m = s.match(DOSIS_BAHAN), ada = m && m.index > 0, satuan = ada ? (m[3] || '').toLowerCase() : '';
        var nama = ada ? s.slice(0, m.index + m[1].length).trim() : s, dosis = ada ? m[2] : null;
        var mode = satuan === 'mg' ? 'mg' : 'sat', c = null;

        // "alprazolam 0,5" atau "artrocox 7,5 mg": angka yang sama dengan dosis barang berarti satu tablet.
        if (ada && dosis.indexOf('/') < 0 && (!satuan || satuan === 'mg')) {
            var sama = tentukan(nama + ' ' + dosis + ' ' + satuan, indeks, [], padat);
            if (sama.barang) c = sama;
            if (!satuan && (sama.barang || angka(dosis) > 4)) mode = 'mg';
        }
        c = c || tentukan(nama, indeks, padanan, padat);
        return {
            teks: s, nama: c.nama, barang: c.barang, pilihan: c.pilihan, alasan: c.alasan, dosis: dosis, mode: mode,
            kunci: c.kunci, dosisTulis: c.dosisTulis, bolehIngat: c.bolehIngat, dariIngatan: !!c.dariIngatan
        };
    }

    function bacaRacikan(s, indeks, padanan, urutan) {
        var tutup = -1, dalam = 0, i;
        for (i = 0; i < s.length && tutup < 0; i++) {
            if (s[i] === '(') dalam++;
            if (s[i] === ')' && --dalam === 0) tutup = i;
        }
        var isi = s.slice(1, tutup < 0 ? undefined : tutup);
        var ekor = tutup < 0 ? '' : s.slice(tutup + 1).replace(/^[\s,\-=>]+/, '');
        var bentuk = BENTUK.filter(function (x) { return x[1].test(ekor); })[0];
        var dtd = /\bd\.?\s?t\.?\s?d\b/i.test(ekor);
        ekor = ekor.replace(/\bm\.?\s?f\b\.?|\bd\.?\s?t\.?\s?d\b\.?|\bbuat\b/ig, ' ');
        if (bentuk) ekor = ekor.replace(bentuk[1], ' ');

        var g = ekor.match(SIGNA), a, aturan;
        if (g) {
            a = ambilJumlah(ekor.slice(g.index + g[0].length));
            aturan = g[0].trim() + ' ' + a.sisa;
            if (a.jumlah === null) a.jumlah = ambilJumlah(' ' + ekor.slice(0, g.index).replace(/[\s,]+$/, '')).jumlah;
        } else {
            a = ambilJumlah(' ' + ekor);
            aturan = a.sisa;
        }
        var padat = !bentuk || bentuk[0] === 'Kapsul' || bentuk[0] === 'Puyer';
        return {
            jenis: 'racikan', teks: s, nama: 'Racikan ' + urutan, bentuk: bentuk ? bentuk[0] : null, satuan: bentuk ? bentuk[2] : 'racikan',
            aturan: rapikanAturan(aturan), jumlah: a.jumlah, dtd: dtd,
            bahan: isi.split(/,(?!\d)|[;+\n]/).map(rapikan).filter(Boolean).map(function (x) { return bacaBahan(x, indeks, padanan, padat); })
        };
    }

    function baca(teks, indeks, padanan) {
        var urutan = 0;
        teks = String(teks).replace(/\r\n?/g, '\n').replace(/[^\S\n]+/g, ' ');
        return pisahBaris(teks).map(function (s) {
            return AWAL_RACIKAN.test(s) ? bacaRacikan(s, indeks, padanan, ++urutan) : bacaObat(s, indeks, padanan);
        });
    }

    /** Bagian satuan barang per kapsul/bungkus; null bila belum bisa dihitung dengan pasti. */
    function bagian(bahan) {
        if (!bahan.barang || !bahan.dosis) return null;
        var p = String(bahan.dosis).split('/'), nilai = angka(p[0]) / (p.length > 1 ? angka(p[1]) : 1);
        if (!(nilai > 0) || !isFinite(nilai)) return null;
        if (bahan.mode !== 'mg') return nilai;
        return bahan.barang.dosis && bahan.barang.satuanDosis === 'mg' ? nilai / bahan.barang.dosis : null;
    }

    jendela.PembacaResep = { siapkan: siapkan, baca: baca, bagian: bagian, kunci: kunci };
})(window);
