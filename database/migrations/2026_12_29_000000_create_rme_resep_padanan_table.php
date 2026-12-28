<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rme_resep_padanan', function (Blueprint $table) {
            // Sama dengan tabel Khanza (latin1) supaya kode barang dan dokter dibandingkan dengan aturan yang sama.
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->string('kd_dokter', 20);
            $table->string('kunci', 60);
            $table->string('dosis', 10)->default('');
            $table->string('kode_brng', 15);
            $table->dateTime('diubah_pada');

            $table->primary(['kd_dokter', 'kunci', 'dosis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rme_resep_padanan');
    }
};
