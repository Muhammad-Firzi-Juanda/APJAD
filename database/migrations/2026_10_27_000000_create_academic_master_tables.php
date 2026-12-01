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
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('scope', 20)->default('FACULTY'); // UNIVERSITY, FACULTY
            $table->foreignId('faculty_id')->nullable()->constrained('fakultas')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('dosens', function (Blueprint $table) {
            $table->id();
            $table->string('nidn', 20)->unique()->nullable();
            $table->string('nip', 20)->unique()->nullable();
            $table->string('nama', 100);
            $table->string('inisial', 20)->nullable();
            $table->enum('jabatan', ['Ketua', 'Anggota', 'Ketua & Anggota']);
            $table->string('prodi', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('telepon', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->nullable()->constrained('fakultas')->cascadeOnDelete();
            $table->string('kode', 50)->nullable()->index();
            $table->string('nama', 100);
            $table->string('tipe', 50)->default('Ruang Kelas'); // Ruang Kelas, Lab, Aula, Lainnya
            $table->string('prodi', 100)->nullable();
            $table->integer('kapasitas')->default(40);
            $table->string('gedung', 50)->nullable();
            $table->string('lantai', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('laboratories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained('fakultas')->cascadeOnDelete();
            $table->string('code', 50)->nullable();
            $table->string('name', 100);
            $table->unsignedSmallInteger('capacity')->default(35);
            $table->string('lab_type', 100)->nullable();
            $table->string('scope', 20)->default('PRODI'); // FAKULTAS, PRODI
            $table->foreignId('target_prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();
        });

        Schema::create('study_program_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('ruangan')->cascadeOnDelete();
            $table->foreignId('study_program_id')->constrained('prodi')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['room_id', 'study_program_id'], 'sp_room_unique');
        });

        Schema::create('study_program_laboratories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->foreignId('study_program_id')->constrained('prodi')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['laboratory_id', 'study_program_id'], 'uq_lab_study_program');
        });

        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->nullable()->constrained('fakultas')->cascadeOnDelete();
            $table->foreignId('course_category_id')->nullable()->constrained('course_categories')->nullOnDelete();
            $table->string('kode_mk', 50)->index();
            $table->string('nama_mk', 255);
            $table->integer('sks')->default(2);
            $table->integer('semester')->default(1);
            $table->string('kelas', 30)->nullable();
            $table->string('tipe', 30)->default('Wajib'); // Wajib / Pilihan
            $table->string('kategori', 50)->nullable(); // MK Universitas / MK Fakultas / MK Prodi Wajib / MK Prodi Pilihan
            $table->string('prodi', 100)->nullable();
            $table->json('prodi_quotas')->nullable();
            $table->foreignId('dosen_ketua_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_2_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->foreignId('dosen_anggota_3_id')->nullable()->constrained('dosens')->nullOnDelete();
            $table->integer('jumlah_kelas')->default(1);
            $table->integer('kapasitas_per_kelas')->default(40);
            $table->boolean('butuh_lab')->default(false);
            $table->string('jenis_praktikum', 100)->nullable();
            $table->boolean('tanpa_ruangan')->default(false);
            $table->text('catatan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('status_verifikasi', 30)->default('Disetujui');
            $table->boolean('status_tawar')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mata_kuliah');
        Schema::dropIfExists('study_program_laboratories');
        Schema::dropIfExists('study_program_rooms');
        Schema::dropIfExists('laboratories');
        Schema::dropIfExists('ruangan');
        Schema::dropIfExists('dosens');
        Schema::dropIfExists('course_categories');
    }
};
