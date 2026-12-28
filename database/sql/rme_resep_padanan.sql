-- Dijalankan manual oleh administrator DB di prod (192.168.10.20), sebelum kode ketik bebas dipasang.
-- Pilihan obat tiap dokter untuk tulisannya di kotak resep ketik bebas (tanpa data pasien).
-- Boleh dikosongkan kapan saja; dokter hanya perlu memilih lagi.
CREATE TABLE IF NOT EXISTS rme_resep_padanan (
  kd_dokter   VARCHAR(20) NOT NULL,
  kunci       VARCHAR(60) NOT NULL,
  dosis       VARCHAR(10) NOT NULL DEFAULT '',
  kode_brng   VARCHAR(15) NOT NULL,
  diubah_pada DATETIME    NOT NULL,
  PRIMARY KEY (kd_dokter, kunci, dosis)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
