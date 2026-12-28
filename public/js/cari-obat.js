/*
 * Pencarian obat untuk Tom Select di ralan, ranap, IGD, dan racikan.
 * Server juga mengirim nama yang ejaannya mirip dengan kolom cocok = kata pencarian; tanpa kolom itu
 * Tom Select menyaring ulang menurut nama dan membuang hasilnya.
 */
(function () {
    'use strict';

    window.CariObat = {
        searchField: ['text', 'cocok'],
        sortField: [{ field: 'urut', direction: 'asc' }, { field: 'cocok', direction: 'asc' }, { field: '$score' }],

        muat: function (ts, url, kata, callback) {
            if (ts.permintaanObat) {
                ts.permintaanObat.abort();
            }
            var ini = ts.permintaanObat = new AbortController();
            fetch(url + '?' + new URLSearchParams({ search: kata }).toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: ini.signal
            })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status)); })
                .then(function (json) {
                    // Opsi yang sudah ada tidak diperbarui Tom Select, jadi cocok dari kata sebelumnya harus dibuang.
                    ts.clearOptions();
                    callback(json);
                })
                .catch(function () {
                    // Tom Select mencatat kata ini sudah dicari; hapus supaya bisa dicoba lagi.
                    delete ts.loadedSearches[kata];
                    callback();
                });
        }
    };
})();
