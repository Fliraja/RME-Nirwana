(function ($) {
    'use strict';

    function saringSalinan(daftarDipilih, kodeDiStaging, kodeDiResepTerbuka) {
        var setStaging = {};
        var setTerbuka = {};
        var i;

        for (i = 0; i < (kodeDiStaging || []).length; i++) {
            setStaging[String(kodeDiStaging[i])] = true;
        }
        for (i = 0; i < (kodeDiResepTerbuka || []).length; i++) {
            setTerbuka[String(kodeDiResepTerbuka[i])] = true;
        }

        var hasil = {
            masuk: [],
            lewatStaging: [],
            lewatTerbuka: [],
            tanpaAturan: []
        };

        for (i = 0; i < (daftarDipilih || []).length; i++) {
            var item = daftarDipilih[i];
            if (!item || !item.kode_brng) continue;
            var kode = String(item.kode_brng);
            var nama = String(item.nama || kode);

            if (setStaging[kode]) {
                hasil.lewatStaging.push(nama);
                continue;
            }
            if (setTerbuka[kode]) {
                hasil.lewatTerbuka.push(nama);
                continue;
            }

            setStaging[kode] = true;
            hasil.masuk.push(item);
            if (String(item.aturan || '').trim() === '') {
                hasil.tanpaAturan.push(nama);
            }
        }

        return hasil;
    }

    function perbaruiTombolSalin($wadah) {
        var ada = $wadah.find('input[name="obat_salin"]:checked:not(:disabled)').length > 0;
        $wadah.find('[data-salin-resep]').prop('disabled', !ada);
    }

    function bacaKodeTerbuka() {
        var raw = $('#tabel-resep-container [data-kode-terbuka]').attr('data-kode-terbuka');
        if (!raw) return [];
        try {
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    // Fokus baru bisa masuk ke form setelah sub-tab Umum selesai tampil.
    function setelahUmumTampil(jalan) {
        var pill = document.getElementById('pills-umum-tab');
        if (pill.classList.contains('active')) {
            jalan();
            return;
        }
        $(pill).one('shown.bs.tab', jalan);
        window.bootstrap.Tab.getOrCreateInstance(pill).show();
    }

    function pesanSalinan(hasil, tanggal, tempat, tombol) {
        var pesan = hasil.masuk.length > 0
            ? 'Disalin dari kunjungan ' + tanggal + ': ' + hasil.masuk.length + ' obat masuk ke ' + tempat + '.'
            : 'Tidak ada obat baru yang disalin dari kunjungan ' + tanggal + '.';
        if (hasil.lewatStaging.length > 0) {
            pesan += ' ' + hasil.lewatStaging.join(', ') + ' sudah ada di ' + tempat + ', dilewati.';
        }
        if (hasil.lewatTerbuka.length > 0) {
            pesan += ' ' + hasil.lewatTerbuka.join(', ') + ' sudah ada di resep menunggu apotek, dilewati.';
        }
        if (hasil.masuk.length > 0) {
            pesan += hasil.tanpaAturan.length > 0
                ? ' Lengkapi aturan pakai untuk ' + hasil.tanpaAturan.join(', ') + ', lalu tekan ' + tombol + '.'
                : ' Periksa jumlah dan aturan, lalu tekan ' + tombol + '.';
        }
        return pesan;
    }

    function tampilkanPesan($wadah, pesan) {
        $('#resep-salin-hint').remove();
        $('<div id="resep-salin-hint" class="resume-banner" role="status"></div>')
            .text(pesan)
            .prependTo($wadah);
    }

    function masukkanKeKetikan(ketik, daftarDipilih, tanggal) {
        var hasil = saringSalinan(daftarDipilih, ketik.resepKetik.kodeBarang(), bacaKodeTerbuka());
        tampilkanPesan($(ketik), pesanSalinan(hasil, tanggal, 'tulisan', 'Kirim resep'));
        ketik.resepKetik.salin(hasil.masuk);
    }

    function masukkanKeResep(daftarDipilih, tanggal) {
        var $form = $('#formResepObat');

        var kodeDiStaging = $('#staging-obat tr[data-kode]')
            .map(function () { return $(this).attr('data-kode'); })
            .get();
        var kodeDiResepTerbuka = bacaKodeTerbuka();

        var hasil = saringSalinan(daftarDipilih, kodeDiStaging, kodeDiResepTerbuka);
        var $fokusAturanKosong = null;
        var $fokusJumlahPertama = null;

        for (var i = 0; i < hasil.masuk.length; i++) {
            var item = hasil.masuk[i];
            var $tr = tambahBarisStagingObat({
                kode: item.kode_brng,
                nama: item.nama,
                satuan: item.satuan || '',
                jumlah: item.jumlah || 1,
                aturan: item.aturan || ''
            });

            if (!$fokusJumlahPertama) {
                $fokusJumlahPertama = $tr.find('.staging-jumlah');
            }
            if (!$fokusAturanKosong && String(item.aturan || '').trim() === '') {
                $fokusAturanKosong = $tr.find('.staging-aturan');
            }
        }

        tampilkanPesan($form, pesanSalinan(hasil, tanggal, 'daftar tunggu', 'Simpan Semua Obat'));

        if ($fokusAturanKosong && $fokusAturanKosong.length) {
            $fokusAturanKosong.trigger('focus');
        } else if ($fokusJumlahPertama && $fokusJumlahPertama.length) {
            $fokusJumlahPertama.trigger('focus');
        }
    }

    function bukaPanel(buka) {
        $('#salin-resep-panel').prop('hidden', !buka);
        $('[data-buka-salin-resep]').attr('aria-expanded', String(buka));
    }

    $(document).on('click', '[data-buka-salin-resep]', function () {
        bukaPanel($('#salin-resep-panel').prop('hidden'));
    });

    $(document).on('keydown', '.salin-resep', function (e) {
        if (e.key === 'Escape' && !$('#salin-resep-panel').prop('hidden')) {
            bukaPanel(false);
            $('[data-buka-salin-resep]').trigger('focus');
        }
    });

    $(document).on('change', '.salin-resep input[name="obat_salin"]', function () {
        perbaruiTombolSalin($(this).closest('.salin-resep'));
    });

    $(document).on('click', '[data-salin-resep]', function () {
        var $wadah = $(this).closest('.salin-resep');
        var kodeDipilih = $wadah.find('input[name="obat_salin"]:checked:not(:disabled)')
            .map(function () { return this.value; })
            .get();
        var daftarDipilih = JSON.parse($wadah.attr('data-resep') || '[]').filter(function (item) {
            return kodeDipilih.indexOf(String(item.kode_brng)) !== -1;
        });
        if (!daftarDipilih.length) return;

        bukaPanel(false);
        var tanggal = $wadah.attr('data-tanggal') || '';
        var ketik = document.getElementById('ralan-resep-ketik');
        if (ketik && ketik.resepKetik && $('#pills-ketik-tab').hasClass('active')) {
            masukkanKeKetikan(ketik, daftarDipilih, tanggal);
            return;
        }
        setelahUmumTampil(function () {
            masukkanKeResep(daftarDipilih, tanggal);
        });
    });
})(jQuery);
