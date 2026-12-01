<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rombels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_detail_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('kode_rombel', 30);
            $table->integer('nomor_rombel');
            $table->string('kelas', 10)->nullable();
            $table->integer('kapasitas')->default(40);
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('laboratory_id')->nullable()->constrained('laboratories')->nullOnDelete();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->foreignId('dosen_pengampu_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_1_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_2_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_3_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->enum('peran_dosen', ['Ketua', 'Anggota'])->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_manual')->default(false);
            $table->timestamps();

            $table->unique(['mata_kuliah_detail_id', 'nomor_rombel']);
        });

        Schema::create('jadwals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rombel_id')->constrained('rombels')->cascadeOnDelete();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('laboratory_id')->nullable()->constrained('laboratories')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_1_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_2_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_3_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->integer('minggu_ke')->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_manual')->default(false);
            $table->timestamps();
        });

        Schema::create('catatan_evaluasi_jadwals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jurusan_id')->constrained('jurusan')->cascadeOnDelete();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwals')->nullOnDelete();
            $table->foreignId('user_id_pengirim')->constrained('users')->cascadeOnDelete();
            $table->string('kategori', 50);
            $table->string('judul', 150);
            $table->text('catatan_rekomendasi');
            $table->string('status', 30)->default('Menunggu tanggapan');
            $table->text('tanggapan_prodi')->nullable();
            $table->foreignId('user_id_penanggap')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditanggapi_pada')->nullable();
            $table->timestamps();

            $table->index(['jurusan_id', 'status']);
            $table->index(['prodi_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catatan_evaluasi_jadwals');
        Schema::dropIfExists('jadwals');
        Schema::dropIfExists('rombels');
    }
};
