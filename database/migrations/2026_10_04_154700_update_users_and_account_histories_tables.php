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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nuptk', 50)->nullable()->index()->after('email');
            $table->string('no_hp', 30)->nullable()->after('nuptk');
            $table->string('jabatan', 100)->nullable()->index()->after('role');
            $table->foreignId('fakultas_id')->nullable()->after('jabatan')->constrained('fakultas')->nullOnDelete();
            $table->foreignId('jurusan_id')->nullable()->after('fakultas_id')->constrained('jurusan')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->after('jurusan_id')->constrained('prodi')->nullOnDelete();
            $table->string('status', 20)->default('aktif')->index()->after('prodi_id');
            $table->boolean('must_change_password')->default(false)->after('status');
            $table->unsignedBigInteger('created_by')->nullable()->after('must_change_password');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
        });

        Schema::create('account_generation_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('actor_name', 150)->nullable();
            $table->string('actor_role', 50)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('password_method', 30)->default('auto');
            $table->unsignedInteger('total_processed')->default(0);
            $table->unsignedInteger('total_created')->default(0);
            $table->unsignedInteger('total_failed')->default(0);
            $table->unsignedInteger('count_fakultas')->default(0);
            $table->unsignedInteger('count_jurusan')->default(0);
            $table->unsignedInteger('count_prodi')->default(0);
            $table->json('error_summary')->nullable();
            $table->json('created_accounts_summary')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_generation_histories');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['fakultas_id']);
            $table->dropForeign(['jurusan_id']);
            $table->dropForeign(['prodi_id']);
            $table->dropColumn([
                'nuptk',
                'no_hp',
                'jabatan',
                'fakultas_id',
                'jurusan_id',
                'prodi_id',
                'status',
                'must_change_password',
                'created_by',
                'updated_by',
            ]);
        });
    }
};
