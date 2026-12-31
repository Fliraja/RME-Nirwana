<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        if (!Schema::hasTable('rme_rujukan_internal')) {
            Schema::create('rme_rujukan_internal', function (Blueprint $table) use ($isMysql) {
                if ($isMysql) {
                    $table->engine = 'InnoDB';
                    $table->charset = 'latin1';
                    $table->collation = 'latin1_swedish_ci';
                }

                $table->id();
                $table->string('no_rawat', 17);
                $table->char('kd_poli_tujuan', 5);
                $table->string('kd_dokter', 20);
                $table->string('diagnosa', 500);
                $table->text('deskripsi');
                $table->text('terapi')->nullable();
                $table->text('penunjang')->nullable();
                $table->dateTime('dibuat_pada');
                $table->dateTime('diubah_pada');

                $table->unique(['no_rawat', 'kd_poli_tujuan'], 'uq_rujukan_internal_rawat_poli');
                $table->index('kd_poli_tujuan', 'idx_rujukan_internal_poli');
                $table->index('kd_dokter', 'idx_rujukan_internal_dokter');

                if ($isMysql) {
                    $table->foreign('no_rawat', 'fk_rme_rujukan_internal_reg')
                        ->references('no_rawat')->on('reg_periksa')
                        ->cascadeOnDelete()->cascadeOnUpdate();
                    $table->foreign('kd_poli_tujuan', 'fk_rme_rujukan_internal_poli')
                        ->references('kd_poli')->on('poliklinik')
                        ->cascadeOnUpdate();
                    $table->foreign('kd_dokter', 'fk_rme_rujukan_internal_dokter')
                        ->references('kd_dokter')->on('dokter')
                        ->cascadeOnUpdate();
                }
            });
        }

        if (!Schema::hasTable('rme_rujukan_eksternal')) {
            Schema::create('rme_rujukan_eksternal', function (Blueprint $table) use ($isMysql) {
                if ($isMysql) {
                    $table->engine = 'InnoDB';
                    $table->charset = 'latin1';
                    $table->collation = 'latin1_swedish_ci';
                }

                $table->id();
                $table->string('no_rawat', 17);
                $table->date('tanggal_rujukan');
                $table->string('nama_rs', 150);
                $table->string('poli_tujuan', 100)->nullable();
                $table->string('dokter_tujuan', 100)->nullable();
                $table->string('kd_dokter', 20);
                $table->string('diagnosa', 500);
                $table->text('deskripsi');
                $table->text('terapi')->nullable();
                $table->text('penunjang')->nullable();
                $table->dateTime('dibuat_pada');
                $table->dateTime('diubah_pada');

                $table->unique('no_rawat', 'uq_rujukan_eksternal_rawat');
                $table->index('kd_dokter', 'idx_rujukan_eksternal_dokter');

                if ($isMysql) {
                    $table->foreign('no_rawat', 'fk_rme_rujukan_eksternal_reg')
                        ->references('no_rawat')->on('reg_periksa')
                        ->cascadeOnDelete()->cascadeOnUpdate();
                    $table->foreign('kd_dokter', 'fk_rme_rujukan_eksternal_dokter')
                        ->references('kd_dokter')->on('dokter')
                        ->cascadeOnUpdate();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rme_rujukan_eksternal');
        Schema::dropIfExists('rme_rujukan_internal');
    }
};
