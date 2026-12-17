(function ($) {
    'use strict';

    var KUNCI_SIMPAN = 'rme.ralan.salinSoap.bagian';
    var BAWAAN = ['A', 'P'];
    var URUTAN = ['S', 'O', 'A', 'P', 'I'];
    var LABEL = {
        S: 'Subjek',
        O: 'Objek',
        A: 'Assesmen',
        P: 'Plan',
        I: 'Instruksi'
    };
    var TARGET = {
        S: '#ralan_soap_keluhan',
        O: '#ralan_soap_objek',
        A: '#ralan_soap_penilaian',
        P: '#ralan_soap_plan',
        I: '#ralan_soap_instruksi'
    };

    function gabung(lama, salinan) {
        var teksLama = String(lama == null ? '' : lama);
        var teksSalinan = String(salinan == null ? '' : salinan);
        var bersih = teksSalinan.trim();

        if (bersih === '') {
            return { nilai: teksLama, cara: 'lewat' };
        }
        if (teksLama.trim() === '') {
            return { nilai: teksSalinan, cara: 'isi' };
        }
        if (teksLama.indexOf(bersih) !== -1) {
            return { nilai: teksLama, cara: 'lewat' };
        }

        return {
            nilai: teksLama.replace(/\s+$/, '') + '\n' + teksSalinan,
            cara: 'tambah'
        };
    }

    function bagianTersimpan() {
        try {
            var mentah = window.localStorage.getItem(KUNCI_SIMPAN);
            if (!mentah) return BAWAAN.slice();
            var parsed = JSON.parse(mentah);
            if (!Array.isArray(parsed)) return BAWAAN.slice();

            var sah = [];
            for (var i = 0; i < parsed.length; i++) {
                var kode = parsed[i];
                if (URUTAN.indexOf(kode) !== -1 && sah.indexOf(kode) === -1) {
                    sah.push(kode);
                }
            }
            return sah.length ? sah : BAWAAN.slice();
        } catch (e) {
            return BAWAAN.slice();
        }
    }

    function simpanBagian(daftar) {
        try {
            window.localStorage.setItem(KUNCI_SIMPAN, JSON.stringify(daftar));
        } catch (e) {
            // Abaikan bila localStorage tidak tersedia.
        }
    }

    function perbaruiTombolSalin($wadah) {
        var ada = $wadah.find('input[name="bagian"]:checked:not(:disabled)').length > 0;
        $wadah.find('[data-salin-soap]').prop('disabled', !ada);
    }

    function isiForm(soapData, tanggal, dipilih) {
        var $form = $('#formSoap');
        if (!$form.length) return;

        var terisi = [];
        var ditambah = [];
        var sama = [];
        var $fokusPertama = null;

        for (var i = 0; i < dipilih.length; i++) {
            var kode = dipilih[i];
            var selector = TARGET[kode];
            if (!selector) continue;

            var $textarea = $form.find(selector);
            if (!$textarea.length) continue;

            var teksSalinan = String(soapData && soapData[kode] != null ? soapData[kode] : '');
            var hasil = gabung($textarea.val(), teksSalinan);

            if (hasil.cara !== 'lewat') {
                $textarea.val(hasil.nilai);
                // Event native: batas-isian.js mendengar lewat addEventListener, yang tidak terpanggil oleh .trigger() jQuery.
                $textarea[0].dispatchEvent(new Event('input', { bubbles: true }));
                terisi.push(LABEL[kode]);
                if (hasil.cara === 'tambah') {
                    ditambah.push(LABEL[kode]);
                }
                if (!$fokusPertama) {
                    $fokusPertama = $textarea;
                }
            } else if (teksSalinan.trim() !== '') {
                sama.push(LABEL[kode]);
            }
        }

        var pesan;
        if (terisi.length > 0) {
            pesan = 'Disalin dari kunjungan ' + tanggal + ': ' + terisi.join(', ') + '.';
            if (ditambah.length > 0) {
                pesan += ' ' + ditambah.join(', ') + ' ditambahkan di bawah isian yang sudah ada.';
            }
            if (sama.length > 0) {
                pesan += ' ' + sama.join(', ') + ' sudah berisi teks yang sama, tidak diubah.';
            }
            pesan += ' Periksa, lalu tekan Simpan.';
        } else {
            pesan = 'Tidak ada isian baru yang disalin dari kunjungan ' + tanggal + '.';
            if (sama.length > 0) {
                pesan += ' ' + sama.join(', ') + ' sudah berisi teks yang sama, tidak diubah.';
            }
        }

        $('#soap-salin-hint').remove();
        $('<div id="soap-salin-hint" class="resume-banner" role="status"></div>')
            .text(pesan)
            .prependTo($form);

        if ($fokusPertama) {
            $fokusPertama.trigger('focus');
        }
    }

    $(document).on('show.bs.dropdown', '.riwayat-salin-buka', function () {
        var $wadah = $(this).closest('.riwayat-salin');
        var tersimpan = bagianTersimpan();

        $wadah.find('input[name="bagian"]').each(function () {
            this.checked = !this.disabled && tersimpan.indexOf(this.value) !== -1;
        });

        perbaruiTombolSalin($wadah);
    });

    $(document).on('change', '.riwayat-salin input[name="bagian"]', function () {
        perbaruiTombolSalin($(this).closest('.riwayat-salin'));
    });

    $(document).on('click', '[data-buka-soap]', function () {
        $('a[href="#pemeriksaan-soap"]').tab('show');
    });

    $(document).on('click', '[data-salin-soap]', function () {
        var $wadah = $(this).closest('.riwayat-salin');
        var dipilih = $wadah.find('input[name="bagian"]:checked:not(:disabled)')
            .map(function () { return this.value; })
            .get();

        if (!dipilih.length) return;

        var soapData;
        try {
            soapData = JSON.parse($wadah.attr('data-soap') || '{}');
        } catch (e) {
            if (typeof tampilkanError === 'function') {
                tampilkanError('Data SOAP kunjungan tidak bisa dibaca.');
            }
            return;
        }

        var tanggal = $wadah.attr('data-tanggal') || '';
        simpanBagian(dipilih);

        var pembuka = $wadah.find('.riwayat-salin-buka')[0];
        if (pembuka && window.bootstrap && window.bootstrap.Dropdown) {
            window.bootstrap.Dropdown.getOrCreateInstance(pembuka).hide();
        }

        $('a[href="#pemeriksaan-soap"]').tab('show');

        if (typeof pastikanSoap === 'function') {
            pastikanSoap()
                .then(function () {
                    isiForm(soapData, tanggal, dipilih);
                })
                .fail(function () {
                    if (typeof tampilkanError === 'function') {
                        tampilkanError('Form SOAP gagal dimuat. Salinan belum dimasukkan.');
                    }
                });
        }
    });

    window.SalinSoap = {
        gabung: gabung,
        bagianTersimpan: bagianTersimpan
    };
})(jQuery);
