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
        Schema::create('saved_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('scope_type', 20); // 'fakultas' | 'prodi'
            $table->foreignId('faculty_id')->nullable()->constrained('fakultas')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('saved_by_name', 150);
            $table->string('saved_by_role', 50);
            $table->string('title', 180);
            $table->string('tahun_ajaran', 30)->nullable();
            $table->string('semester_mode', 20)->nullable();
            $table->string('periode_label', 80)->nullable();
            $table->string('scope_label', 150)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('total_jadwal')->default(0);
            $table->unsignedInteger('total_manual')->default(0);
            $table->unsignedInteger('total_otomatis')->default(0);
            $table->unsignedInteger('total_sks')->default(0);
            $table->longText('schedule_snapshot');
            $table->timestamps();

            $table->index(['scope_type', 'faculty_id']);
            $table->index(['scope_type', 'prodi_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saved_schedules');
    }
};
