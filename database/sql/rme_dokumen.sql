-- Dijalankan manual oleh administrator DB di prod (192.168.10.20).
-- Token QR berkas PDF RME (resume ralan/ranap, asesmen IGD, formulir KFR): satu baris per versi isi
-- yang pernah dicetak. Tanpa FK ke reg_periksa: baris tetap ada walau kunjungan dihapus, supaya
-- pemindaian kertas lama menjawab "berkas tidak ada lagi", bukan "tidak terdaftar".
CREATE TABLE IF NOT EXISTS rme_dokumen (
  token         CHAR(12)    NOT NULL,
  jenis         VARCHAR(20) NOT NULL,
  no_rawat      VARCHAR(17) NOT NULL,
  sidik         CHAR(40)    NOT NULL,
  kd_dokter     VARCHAR(20) NULL,
  ditandai_pada DATETIME    NULL,
  dicetak_pada  DATETIME    NOT NULL,
  dicetak_oleh  VARCHAR(20) NOT NULL,
  PRIMARY KEY (token),
  UNIQUE KEY uq_rme_dokumen_versi (jenis, no_rawat, sidik),
  KEY ix_rme_dokumen_berkas (jenis, no_rawat, dicetak_pada)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
