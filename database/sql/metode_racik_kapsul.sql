-- Bentuk racikan Kapsul untuk form racikan RME (ralan, ranap, IGD).
-- Prod Oktober 2026: racikan kapsul (kapsul kosong) dipakai di 179 kunjungan poli dan 46 kunjungan lewat IGD,
-- sedangkan metode_racik hanya berisi Puyer, Sirup, Salep. Aman dijalankan ulang.
INSERT IGNORE INTO metode_racik (kd_racik, nm_racik) VALUES ('R04', 'Kapsul');
