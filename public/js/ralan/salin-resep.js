(function ($) {
    'use strict';

    function pilihanAwal(daftarObat) {
        if (!Array.isArray(daftarObat)) return [];
        var kode = [];
        for (var i = 0; i < daftarObat.length; i++) {
            var item = daftarObat[i];
            if (item && item.bisa_disalin && item.kode_brng) {
                kode.push(String(item.kode_brng));
            }
        }
        return kode;
    }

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

    function masukkanKeResep(daftarDipilih, tanggal) {
        var $form = $('#formResepObat');
        if (!$form.length) return;

        var pillUmum = document.getElementById('pills-umum-tab');
        if (pillUmum && window.bootstrap && window.bootstrap.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(pillUmum).show();
        }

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

        var pesan;
        if (hasil.masuk.length > 0) {
            pesan = 'Disalin dari kunjungan ' + tanggal + ': ' + hasil.masuk.length + ' obat masuk ke daftar tunggu.';
            if (hasil.lewatStaging.length > 0) {
                pesan += ' ' + hasil.lewatStaging.join(', ') + ' sudah ada di daftar tunggu, dilewati.';
            }
            if (hasil.lewatTerbuka.length > 0) {
                pesan += ' ' + hasil.lewatTerbuka.join(', ') + ' sudah ada di resep menunggu apotek, dilewati.';
            }
            if (hasil.tanpaAturan.length > 0) {
                pesan += ' Lengkapi aturan pakai untuk ' + hasil.tanpaAturan.join(', ') + ', lalu tekan Simpan Semua Obat.';
            } else {
                pesan += ' Periksa jumlah dan aturan, lalu tekan Simpan Semua Obat.';
            }
        } else {
            pesan = 'Tidak ada obat baru yang disalin dari kunjungan ' + tanggal + '.';
            if (hasil.lewatStaging.length > 0) {
                pesan += ' ' + hasil.lewatStaging.join(', ') + ' sudah ada di daftar tunggu, dilewati.';
            }
            if (hasil.lewatTerbuka.length > 0) {
                pesan += ' ' + hasil.lewatTerbuka.join(', ') + ' sudah ada di resep menunggu apotek, dilewati.';
            }
        }

        $('#resep-salin-hint').remove();
        $('<div id="resep-salin-hint" class="resume-banner" role="status"></div>')
            .text(pesan)
            .prependTo($form);

        if ($fokusAturanKosong && $fokusAturanKosong.length) {
            $fokusAturanKosong.trigger('focus');
        } else if ($fokusJumlahPertama && $fokusJumlahPertama.length) {
            $fokusJumlahPertama.trigger('focus');
        }
    }

    $(document).on('show.bs.dropdown', '.riwayat-salin-resep-buka', function () {
        var $wadah = $(this).closest('.riwayat-salin-resep');
        $wadah.find('input[name="obat_salin"]').each(function () {
            this.checked = !this.disabled;
        });
        perbaruiTombolSalin($wadah);
    });

    $(document).on('change', '.riwayat-salin-resep input[name="obat_salin"]', function () {
        perbaruiTombolSalin($(this).closest('.riwayat-salin-resep'));
    });

    $(document).on('click', '[data-salin-resep]', function () {
        var $wadah = $(this).closest('.riwayat-salin-resep');
        var kodeDipilih = $wadah.find('input[name="obat_salin"]:checked:not(:disabled)')
            .map(function () { return this.value; })
            .get();

        if (!kodeDipilih.length) return;

        var semuaObat;
        try {
            semuaObat = JSON.parse($wadah.attr('data-resep') || '[]');
        } catch (e) {
            if (typeof tampilkanError === 'function') {
                tampilkanError('Data resep kunjungan tidak bisa dibaca.');
            }
            return;
        }

        var daftarDipilih = [];
        for (var i = 0; i < semuaObat.length; i++) {
            var item = semuaObat[i];
            if (item && kodeDipilih.indexOf(String(item.kode_brng)) !== -1) {
                daftarDipilih.push(item);
            }
        }
        if (!daftarDipilih.length) return;

        var tanggal = $wadah.attr('data-tanggal') || '';
        var pembuka = $wadah.find('.riwayat-salin-resep-buka')[0];
        if (pembuka && window.bootstrap && window.bootstrap.Dropdown) {
            window.bootstrap.Dropdown.getOrCreateInstance(pembuka).hide();
        }

        $('a[href="#resep"]').tab('show');

        if (typeof pastikanResep === 'function') {
            pastikanResep()
                .then(function () {
                    masukkanKeResep(daftarDipilih, tanggal);
                })
                .fail(function () {
                    if (typeof tampilkanError === 'function') {
                        tampilkanError('Form Resep gagal dimuat. Obat belum disalin.');
                    }
                });
        }
    });

    window.SalinResep = {
        pilihanAwal: pilihanAwal,
        saringSalinan: saringSalinan
    };
})(jQuery);
