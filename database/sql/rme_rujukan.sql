-- Dijalankan manual oleh administrator DB di prod sebelum kode rujukan internal & eksternal dipasang.
-- Charset latin1_swedish_ci mengikuti tabel reg_periksa, poliklinik, dan dokter Khanza agar Foreign Key valid.

CREATE TABLE IF NOT EXISTS rme_rujukan_internal (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_rawat       VARCHAR(17)     NOT NULL,
  kd_poli_tujuan CHAR(5)         NOT NULL,
  kd_dokter      VARCHAR(20)     NOT NULL,
  diagnosa       VARCHAR(500)    NOT NULL,
  deskripsi      TEXT            NOT NULL,
  terapi         TEXT            NULL,
  penunjang      TEXT            NULL,
  dibuat_pada    DATETIME        NOT NULL,
  diubah_pada    DATETIME        NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rujukan_internal_rawat_poli (no_rawat, kd_poli_tujuan),
  KEY idx_rujukan_internal_poli (kd_poli_tujuan),
  KEY idx_rujukan_internal_dokter (kd_dokter),
  CONSTRAINT fk_rme_rujukan_internal_reg FOREIGN KEY (no_rawat) REFERENCES reg_periksa (no_rawat) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rme_rujukan_internal_poli FOREIGN KEY (kd_poli_tujuan) REFERENCES poliklinik (kd_poli) ON UPDATE CASCADE,
  CONSTRAINT fk_rme_rujukan_internal_dokter FOREIGN KEY (kd_dokter) REFERENCES dokter (kd_dokter) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS rme_rujukan_eksternal (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_rawat        VARCHAR(17)     NOT NULL,
  tanggal_rujukan DATE            NOT NULL,
  nama_rs         VARCHAR(150)    NOT NULL,
  poli_tujuan     VARCHAR(100)    NULL,
  dokter_tujuan   VARCHAR(100)    NULL,
  kd_dokter       VARCHAR(20)     NOT NULL,
  diagnosa        VARCHAR(500)    NOT NULL,
  deskripsi       TEXT            NOT NULL,
  terapi          TEXT            NULL,
  penunjang       TEXT            NULL,
  dibuat_pada     DATETIME        NOT NULL,
  diubah_pada     DATETIME        NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rujukan_eksternal_rawat (no_rawat),
  KEY idx_rujukan_eksternal_dokter (kd_dokter),
  CONSTRAINT fk_rme_rujukan_eksternal_reg FOREIGN KEY (no_rawat) REFERENCES reg_periksa (no_rawat) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rme_rujukan_eksternal_dokter FOREIGN KEY (kd_dokter) REFERENCES dokter (kd_dokter) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
