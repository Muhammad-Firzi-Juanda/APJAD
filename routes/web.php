<?php

use App\Enums\UserRole;
use App\Http\Controllers\AdminCourseController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\FakultasAllocationController;
use App\Http\Controllers\FakultasAuditoriumController;
use App\Http\Controllers\FakultasController;
use App\Http\Controllers\FakultasCourseController;
use App\Http\Controllers\FakultasDashboardController;
use App\Http\Controllers\FakultasLaboratoryController;
use App\Http\Controllers\FakultasRoomController;
use App\Http\Controllers\JadwalKuliahController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\JurusanDashboardController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\PenjadwalanController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\ProdiCourseController;
use App\Http\Controllers\ProdiDashboardController;
use App\Http\Controllers\ProdiManagementController;
use App\Http\Controllers\ProdiResourceController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - APJAD
|--------------------------------------------------------------------------
*/

// Root route redirects to dashboard according to role
Route::get('/', function () {
    if (Auth::check()) {
        return match (Auth::user()->role) {
            UserRole::SUPER_ADMIN, UserRole::ADMIN => redirect()->route('dashboard'),
            UserRole::FAKULTAS => redirect()->route('fakultas.dashboard'),
            UserRole::JURUSAN => redirect()->route('jurusan.dashboard'),
            UserRole::PRODI => redirect()->route('prodi.dashboard'),
            default => redirect()->route('login'),
        };
    }

    return redirect()->route('login');
});

// Guest routes (Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');

    // =========================================================================
    // 0. MODUL MASTER DATA ORGANISASI (Eksklusif Admin Global)
    //    Super Admin fokus pada Generate Akun & CRUD Akun Operasional
    // =========================================================================
    Route::middleware('check_role:Admin')->group(function () {
        // Master Fakultas
        Route::get('/master-data/fakultas', [FakultasController::class, 'index'])->name('master-data.fakultas.index');
        Route::post('/master-data/fakultas', [FakultasController::class, 'store'])->name('master-data.fakultas.store');
        Route::put('/master-data/fakultas/{fakultas}', [FakultasController::class, 'update'])->name('master-data.fakultas.update');
        Route::post('/master-data/fakultas/{fakultas}/toggle-status', [FakultasController::class, 'toggleStatus'])->name('master-data.fakultas.toggle-status');
        Route::delete('/master-data/fakultas/{fakultas}', [FakultasController::class, 'destroy'])->name('master-data.fakultas.destroy');

        Route::get('/fakultas', [FakultasController::class, 'index'])->name('fakultas.index');
        Route::post('/fakultas', [FakultasController::class, 'store'])->name('fakultas.store');
        Route::put('/fakultas/{fakultas}', [FakultasController::class, 'update'])->name('fakultas.update');
        Route::post('/fakultas/{fakultas}/toggle-status', [FakultasController::class, 'toggleStatus'])->name('fakultas.toggle-status');
        Route::delete('/fakultas/{fakultas}', [FakultasController::class, 'destroy'])->name('fakultas.destroy');

        // Master Jurusan
        Route::get('/master-data/jurusan', [JurusanController::class, 'index'])->name('master-data.jurusan.index');
        Route::post('/master-data/jurusan', [JurusanController::class, 'store'])->name('master-data.jurusan.store');
        Route::put('/master-data/jurusan/{jurusan}', [JurusanController::class, 'update'])->name('master-data.jurusan.update');
        Route::post('/master-data/jurusan/{jurusan}/toggle-status', [JurusanController::class, 'toggleStatus'])->name('master-data.jurusan.toggle-status');
        Route::delete('/master-data/jurusan/{jurusan}', [JurusanController::class, 'destroy'])->name('master-data.jurusan.destroy');

        Route::get('/jurusan', [JurusanController::class, 'index'])->name('jurusan.index');
        Route::post('/jurusan', [JurusanController::class, 'store'])->name('jurusan.store');
        Route::put('/jurusan/{jurusan}', [JurusanController::class, 'update'])->name('jurusan.update');
        Route::post('/jurusan/{jurusan}/toggle-status', [JurusanController::class, 'toggleStatus'])->name('jurusan.toggle-status');
        Route::delete('/jurusan/{jurusan}', [JurusanController::class, 'destroy'])->name('jurusan.destroy');

        // Master Program Studi
        Route::get('/master-data/prodi', [ProdiController::class, 'index'])->name('master-data.prodi.index');
        Route::post('/master-data/prodi', [ProdiController::class, 'store'])->name('master-data.prodi.store');
        Route::put('/master-data/prodi/{prodi}', [ProdiController::class, 'update'])->name('master-data.prodi.update');
        Route::post('/master-data/prodi/{prodi}/toggle-status', [ProdiController::class, 'toggleStatus'])->name('master-data.prodi.toggle-status');
        Route::delete('/master-data/prodi/{prodi}', [ProdiController::class, 'destroy'])->name('master-data.prodi.destroy');

        Route::get('/prodi', [ProdiController::class, 'index'])->name('prodi.index');
        Route::post('/prodi', [ProdiController::class, 'store'])->name('prodi.store');
        Route::put('/prodi/{prodi}', [ProdiController::class, 'update'])->name('prodi.update');
        Route::post('/prodi/{prodi}/toggle-status', [ProdiController::class, 'toggleStatus'])->name('prodi.toggle-status');
        Route::delete('/prodi/{prodi}', [ProdiController::class, 'destroy'])->name('prodi.destroy');

        // Manajemen Mata Kuliah Prodi (Khusus Admin)
        Route::get('/admin/mata-kuliah/prodi/{prodi}', [AdminCourseController::class, 'prodiIndex'])->name('admin.mata-kuliah.prodi');
        Route::get('/admin/mata-kuliah/prodi/{prodi}/template', [AdminCourseController::class, 'prodiDownloadTemplate'])->name('admin.mata-kuliah.prodi.template');
        Route::post('/admin/mata-kuliah/prodi/{prodi}/preview-import', [AdminCourseController::class, 'prodiPreviewImport'])->name('admin.mata-kuliah.prodi.preview-import');
        Route::post('/admin/mata-kuliah/prodi/{prodi}/import', [AdminCourseController::class, 'prodiImport'])->name('admin.mata-kuliah.prodi.import');
        Route::post('/admin/mata-kuliah/prodi/{prodi}', [AdminCourseController::class, 'prodiStore'])->name('admin.mata-kuliah.prodi.store');
        Route::post('/admin/mata-kuliah/prodi/{prodi}/bulk-delete', [AdminCourseController::class, 'prodiBulkDestroy'])->name('admin.mata-kuliah.prodi.bulk-delete');
        Route::put('/admin/mata-kuliah/prodi/{prodi}/{mataKuliah}', [AdminCourseController::class, 'prodiUpdate'])->name('admin.mata-kuliah.prodi.update');
        Route::delete('/admin/mata-kuliah/prodi/{prodi}/{mataKuliah}', [AdminCourseController::class, 'prodiDestroy'])->name('admin.mata-kuliah.prodi.destroy');

        // Monitoring Jadwal Prodi (Khusus Admin)
        Route::get('/admin/jadwal/prodi/{prodi}', [AdminCourseController::class, 'jadwalProdi'])->name('admin.jadwal.prodi');

        // Pengaturan Admin Besar (Switch ON/OFF Akses Role Darurat)
        Route::get('/admin/pengaturan', [AdminSettingsController::class, 'index'])->name('admin.settings.index');
        Route::post('/admin/pengaturan/akses-role', [AdminSettingsController::class, 'updateRoleAccess'])->name('admin.settings.role-access.update');
    });

    // =========================================================================
    // 1. MODUL MANAJEMEN AKUN & GENERATE AKUN MASSAL (Super Admin & Admin)
    // =========================================================================
    Route::middleware('check_role:Super Admin,Admin')->group(function () {
        Route::get('/dashboard', [UserController::class, 'index'])->name('dashboard');
        Route::get('/manajemen-akun', [UserController::class, 'manajemenAkun'])->name('manajemen-akun');
        Route::get('/manajemen-akun/daftar', [UserController::class, 'akunFakultas'])->name('manajemen-akun.daftar');
        Route::get('/manajemen-akun/tambah-manual', [UserController::class, 'tambahManual'])->name('manajemen-akun.tambah-manual');
        Route::get('/manajemen-akun/generate-excel', [UserController::class, 'generateExcel'])->name('manajemen-akun.generate-excel');
        Route::post('/manajemen-akun/generate-excel/preview', [UserController::class, 'previewExcel'])->name('manajemen-akun.generate-excel.preview');
        Route::post('/manajemen-akun/generate-excel/revalidate', [UserController::class, 'revalidatePreview'])->name('manajemen-akun.generate-excel.revalidate');
        Route::post('/manajemen-akun/generate-excel/commit', [UserController::class, 'commitExcel'])->name('manajemen-akun.generate-excel.commit');
        Route::get('/manajemen-akun/generate-excel/credentials/{token}', [UserController::class, 'downloadTemporaryCredentials'])->name('manajemen-akun.generate-excel.credentials');
        Route::get('/manajemen-akun/riwayat-generate', [UserController::class, 'riwayatGenerate'])->name('manajemen-akun.riwayat-generate');
        Route::get('/manajemen-akun/template-excel', [UserController::class, 'downloadTemplateExcel'])->name('manajemen-akun.template-excel');

        Route::get('/manajemen-akun/super-admin', [UserController::class, 'akunSuperAdmin'])->name('manajemen-akun.super-admin');
        Route::get('/manajemen-akun/admin', [UserController::class, 'akunAdmin'])->name('manajemen-akun.admin');
        Route::get('/manajemen-akun/fakultas', [UserController::class, 'akunFakultas'])->name('manajemen-akun.fakultas');
        Route::get('/manajemen-akun/jurusan', [UserController::class, 'akunJurusan'])->name('manajemen-akun.jurusan');
        Route::get('/manajemen-akun/prodi', [UserController::class, 'akunProdi'])->name('manajemen-akun.prodi');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        // Cascading dropdown helpers
        Route::get('/api/fakultas/{fakultas}/jurusan', [UserController::class, 'getJurusanByFakultas'])->name('api.fakultas.jurusan');
        Route::get('/api/jurusan/{jurusan}/prodi', [UserController::class, 'getProdiByJurusan'])->name('api.jurusan.prodi');
    });

    // =========================================================================
    // 2. MODUL FAKULTAS (Admin Global & Admin Fakultas)
    // =========================================================================
    Route::middleware('check_role:Admin,Fakultas')->group(function () {
        Route::get('/fakultas/dashboard', [FakultasDashboardController::class, 'index'])->name('fakultas.dashboard');

        // Mata Kuliah Fakultas (MKWU & MKWF)
        Route::get('/fakultas/mkwu', [FakultasCourseController::class, 'mkwuIndex'])->name('fakultas.mkwu');
        Route::get('/fakultas/mkwf', [FakultasCourseController::class, 'mkwfIndex'])->name('fakultas.mkwf');
        Route::get('/fakultas/courses/template', [FakultasCourseController::class, 'downloadTemplate'])->name('fakultas.courses.template');
        Route::post('/fakultas/courses/preview-import', [FakultasCourseController::class, 'previewImport'])->name('fakultas.courses.preview-import');
        Route::post('/fakultas/courses/import', [FakultasCourseController::class, 'import'])->name('fakultas.courses.import');
        Route::get('/fakultas/courses/tim-dosen/template', [FakultasCourseController::class, 'downloadTimDosenTemplate'])->name('fakultas.courses.tim-dosen.template');
        Route::post('/fakultas/courses/tim-dosen/preview', [FakultasCourseController::class, 'previewTimDosenImport'])->name('fakultas.courses.tim-dosen.preview');
        Route::post('/fakultas/courses/tim-dosen/import', [FakultasCourseController::class, 'importTimDosen'])->name('fakultas.courses.tim-dosen.import');
        Route::post('/fakultas/courses', [FakultasCourseController::class, 'store'])->name('fakultas.courses.store');
        Route::put('/fakultas/courses/{course}', [FakultasCourseController::class, 'update'])->name('fakultas.courses.update');
        Route::post('/fakultas/courses/{course}/toggle-status', [FakultasCourseController::class, 'toggleStatus'])->name('fakultas.courses.toggle-status');
        Route::delete('/fakultas/courses/{course}', [FakultasCourseController::class, 'destroy'])->name('fakultas.courses.destroy');
        Route::post('/fakultas/courses/bulk-delete', [FakultasCourseController::class, 'bulkDestroy'])->name('fakultas.courses.bulk-delete');
        Route::post('/fakultas/courses/merge', [FakultasCourseController::class, 'mergeCourses'])->name('fakultas.courses.merge');

        // Penjadwalan Kuliah Fakultas (MKWU & MKWF)
        Route::get('/fakultas/penjadwalan', [FakultasCourseController::class, 'penjadwalanIndex'])->name('fakultas.penjadwalan');
        Route::post('/fakultas/penjadwalan/generate', [FakultasCourseController::class, 'generateJadwal'])->name('fakultas.penjadwalan.generate');
        Route::post('/fakultas/penjadwalan/manual', [FakultasCourseController::class, 'storeManualJadwal'])->name('fakultas.penjadwalan.manual.store');
        Route::put('/fakultas/penjadwalan/{jadwal}', [FakultasCourseController::class, 'updateJadwal'])->name('fakultas.penjadwalan.update');
        Route::delete('/fakultas/penjadwalan/hapus-semua', [FakultasCourseController::class, 'destroyJadwalFakultas'])->name('fakultas.penjadwalan.destroy-all');
        Route::delete('/fakultas/penjadwalan/{jadwal}', [FakultasCourseController::class, 'destroySingleJadwal'])->name('fakultas.penjadwalan.destroy-single');

        // Resources - Ruangan & Laboratorium (Terpadu)
        Route::get('/fakultas/ruangan', [FakultasRoomController::class, 'index'])->name('fakultas.rooms.index');
        Route::post('/fakultas/ruangan', [FakultasRoomController::class, 'store'])->name('fakultas.rooms.store');
        Route::put('/fakultas/ruangan/{room}', [FakultasRoomController::class, 'update'])->name('fakultas.rooms.update');
        Route::post('/fakultas/ruangan/{room}/toggle-status', [FakultasRoomController::class, 'toggleStatus'])->name('fakultas.rooms.toggle-status');
        Route::delete('/fakultas/ruangan/{room}', [FakultasRoomController::class, 'destroy'])->name('fakultas.rooms.destroy');
        Route::post('/fakultas/ruangan/bulk-delete', [FakultasRoomController::class, 'bulkDestroy'])->name('fakultas.rooms.bulk-delete');
        Route::post('/fakultas/ruangan/{room}/assign-prodi', [FakultasRoomController::class, 'assignProdi'])->name('fakultas.rooms.assign-prodi');

        // Resources - Laboratorium (Laboratories)
        Route::get('/fakultas/laboratorium', [FakultasLaboratoryController::class, 'index'])->name('fakultas.laboratories.index');
        Route::post('/fakultas/laboratorium', [FakultasLaboratoryController::class, 'store'])->name('fakultas.laboratories.store');
        Route::put('/fakultas/laboratorium/{laboratory}', [FakultasLaboratoryController::class, 'update'])->name('fakultas.laboratories.update');
        Route::post('/fakultas/laboratorium/{laboratory}/toggle-status', [FakultasLaboratoryController::class, 'toggleStatus'])->name('fakultas.laboratories.toggle-status');
        Route::delete('/fakultas/laboratorium/{laboratory}', [FakultasLaboratoryController::class, 'destroy'])->name('fakultas.laboratories.destroy');

        // Resources - Auditorium & Ruangan (Khusus MKWU & MKWF + Ruangan Kelas Opsional)
        Route::get('/fakultas/auditorium', [FakultasAuditoriumController::class, 'index'])->name('fakultas.auditoriums.index');
        Route::post('/fakultas/auditorium', [FakultasAuditoriumController::class, 'store'])->name('fakultas.auditoriums.store');
        Route::put('/fakultas/auditorium/{auditorium}', [FakultasAuditoriumController::class, 'update'])->name('fakultas.auditoriums.update');
        Route::post('/fakultas/auditorium/{auditorium}/toggle-status', [FakultasAuditoriumController::class, 'toggleStatus'])->name('fakultas.auditoriums.toggle-status');
        Route::delete('/fakultas/auditorium/{auditorium}', [FakultasAuditoriumController::class, 'destroy'])->name('fakultas.auditoriums.destroy');
        Route::post('/fakultas/auditorium/rooms', [FakultasAuditoriumController::class, 'storeRoom'])->name('fakultas.auditoriums.rooms.store');
        Route::put('/fakultas/auditorium/rooms/{room}', [FakultasAuditoriumController::class, 'updateRoom'])->name('fakultas.auditoriums.rooms.update');
        Route::delete('/fakultas/auditorium/rooms/{room}', [FakultasAuditoriumController::class, 'destroyRoom'])->name('fakultas.auditoriums.rooms.destroy');
        Route::post('/fakultas/auditorium/rooms/{room}/claim', [FakultasAuditoriumController::class, 'claimRoom'])->name('fakultas.auditoriums.rooms.claim');
        Route::delete('/fakultas/auditorium/rooms/{room}/release', [FakultasAuditoriumController::class, 'releaseRoom'])->name('fakultas.auditoriums.rooms.release');

        // Resources - Alokasi Ruangan ke Prodi
        Route::get('/fakultas/alokasi-ruangan', [FakultasAllocationController::class, 'roomAllocationsIndex'])->name('fakultas.allocations.rooms');
        Route::post('/fakultas/alokasi-ruangan', [FakultasAllocationController::class, 'storeRoomAllocation'])->name('fakultas.allocations.rooms.store');
        Route::delete('/fakultas/alokasi-ruangan/{allocation}', [FakultasAllocationController::class, 'destroyRoomAllocation'])->name('fakultas.allocations.rooms.destroy');

        // Resources - Alokasi Laboratorium ke Prodi
        Route::get('/fakultas/alokasi-laboratorium', [FakultasAllocationController::class, 'labAllocationsIndex'])->name('fakultas.allocations.laboratories');
        Route::post('/fakultas/alokasi-laboratorium', [FakultasAllocationController::class, 'storeLabAllocation'])->name('fakultas.allocations.laboratories.store');
        Route::delete('/fakultas/alokasi-laboratorium/{allocation}', [FakultasAllocationController::class, 'destroyLabAllocation'])->name('fakultas.allocations.laboratories.destroy');
    });

    // =========================================================================
    // 3. MODUL JURUSAN (Admin Global & Admin Jurusan)
    // =========================================================================
    Route::middleware('check_role:Admin,Jurusan')->group(function () {
        Route::get('/jurusan/dashboard', [JurusanDashboardController::class, 'index'])->name('jurusan.dashboard');
        Route::get('/jurusan/jadwal', [JurusanDashboardController::class, 'jadwal'])->name('jurusan.jadwal');
        Route::get('/jurusan/evaluasi', [JurusanDashboardController::class, 'evaluasi'])->name('jurusan.evaluasi');
        Route::post('/jurusan/evaluasi', [JurusanDashboardController::class, 'storeCatatan'])->name('jurusan.evaluasi.store');
    });

    // =========================================================================
    // 4. MODUL PRODI (Admin Global & Admin Prodi)
    // =========================================================================
    Route::middleware('check_role:Admin,Prodi')->group(function () {
        Route::get('/prodi/dashboard', [ProdiDashboardController::class, 'index'])->name('prodi.dashboard');
        Route::post('/prodi/jadwal', [ProdiManagementController::class, 'storeJadwal'])->name('prodi.jadwal.store');
        Route::post('/prodi/catatan-evaluasi/{catatan}/tanggapi', [ProdiManagementController::class, 'tanggapiCatatan'])->name('prodi.evaluasi.tanggapi');
    });

    // Ruangan, Laboratorium, Mata Kuliah & Penjadwalan (Role Prodi & Admin Global)
    Route::middleware('check_role:Admin,Prodi')->group(function () {
        // Mata Kuliah Prodi (tampilan & fitur setara MKWU, khusus data Prodi)
        Route::get('/prodi/mata-kuliah', [ProdiCourseController::class, 'index'])->name('prodi.courses.index');
        Route::get('/prodi/mata-kuliah/template', [ProdiCourseController::class, 'downloadTemplate'])->name('prodi.courses.template');
        Route::post('/prodi/mata-kuliah/preview-import', [ProdiCourseController::class, 'previewImport'])->name('prodi.courses.preview-import');
        Route::post('/prodi/mata-kuliah/import', [ProdiCourseController::class, 'import'])->name('prodi.courses.import');
        Route::get('/prodi/mata-kuliah/tim-dosen/template', [ProdiCourseController::class, 'downloadTimDosenTemplate'])->name('prodi.courses.tim-dosen.template');
        Route::post('/prodi/mata-kuliah/tim-dosen/preview', [ProdiCourseController::class, 'previewTimDosenImport'])->name('prodi.courses.tim-dosen.preview');
        Route::post('/prodi/mata-kuliah/tim-dosen/import', [ProdiCourseController::class, 'importTimDosen'])->name('prodi.courses.tim-dosen.import');
        Route::post('/prodi/mata-kuliah', [ProdiCourseController::class, 'store'])->name('prodi.courses.store');
        Route::post('/prodi/mata-kuliah/bulk-delete', [ProdiCourseController::class, 'bulkDestroy'])->name('prodi.courses.bulk-delete');
        Route::put('/prodi/mata-kuliah/{mataKuliah}', [ProdiCourseController::class, 'update'])->name('prodi.courses.update');
        Route::post('/prodi/mata-kuliah/{mataKuliah}/toggle-status', [ProdiCourseController::class, 'toggleStatus'])->name('prodi.courses.toggle-status');
        Route::delete('/prodi/mata-kuliah/{mataKuliah}', [ProdiCourseController::class, 'destroy'])->name('prodi.courses.destroy');

        // Penjadwalan Kuliah Prodi (setara Penjadwalan Fakultas, khusus data Prodi)
        Route::get('/prodi/penjadwalan', [ProdiCourseController::class, 'penjadwalanIndex'])->name('prodi.penjadwalan');
        Route::post('/prodi/penjadwalan/generate', [ProdiCourseController::class, 'generateJadwal'])->name('prodi.penjadwalan.generate');
        Route::post('/prodi/penjadwalan/manual', [ProdiCourseController::class, 'storeManualJadwal'])->name('prodi.penjadwalan.manual.store');
        Route::put('/prodi/penjadwalan/{jadwal}', [ProdiCourseController::class, 'updateJadwal'])->name('prodi.penjadwalan.update');
        Route::delete('/prodi/penjadwalan/hapus-semua', [ProdiCourseController::class, 'destroyJadwalProdi'])->name('prodi.penjadwalan.destroy-all');
        Route::delete('/prodi/penjadwalan/{jadwal}', [ProdiCourseController::class, 'destroySingleJadwal'])->name('prodi.penjadwalan.destroy-single');

        // Ruangan & Laboratorium khusus Role Prodi (klaim eksklusif per Prodi)
        Route::get('/prodi/ruangan-laboratorium', [ProdiResourceController::class, 'index'])->name('prodi.resources.index');
        Route::post('/prodi/ruangan-laboratorium/rooms', [ProdiResourceController::class, 'storeRoom'])->name('prodi.resources.rooms.store');
        Route::put('/prodi/ruangan-laboratorium/rooms/{room}', [ProdiResourceController::class, 'updateRoom'])->name('prodi.resources.rooms.update');
        Route::delete('/prodi/ruangan-laboratorium/rooms/{room}', [ProdiResourceController::class, 'destroyRoom'])->name('prodi.resources.rooms.destroy');
        Route::post('/prodi/ruangan-laboratorium/rooms/{room}/claim', [ProdiResourceController::class, 'claimRoom'])->name('prodi.resources.rooms.claim');
        Route::delete('/prodi/ruangan-laboratorium/rooms/{room}/release', [ProdiResourceController::class, 'releaseRoom'])->name('prodi.resources.rooms.release');
        Route::post('/prodi/ruangan-laboratorium/labs', [ProdiResourceController::class, 'storeLab'])->name('prodi.resources.labs.store');
        Route::put('/prodi/ruangan-laboratorium/labs/{laboratory}', [ProdiResourceController::class, 'updateLab'])->name('prodi.resources.labs.update');
        Route::delete('/prodi/ruangan-laboratorium/labs/{laboratory}', [ProdiResourceController::class, 'destroyLab'])->name('prodi.resources.labs.destroy');
        Route::post('/prodi/ruangan-laboratorium/labs/{laboratory}/claim', [ProdiResourceController::class, 'claimLab'])->name('prodi.resources.labs.claim');
        Route::delete('/prodi/ruangan-laboratorium/labs/{laboratory}/release', [ProdiResourceController::class, 'releaseLab'])->name('prodi.resources.labs.release');
    });

    // =========================================================================
    // 5. MODUL AKADEMIK BERSAMA: DOSEN, RUANGAN & PENJADWALAN (Admin Global, Fakultas, Prodi)
    //    *Super Admin DILARANG mengakses modul ini (Fix.md Bagian 1A & 3)*
    // =========================================================================
    Route::middleware('check_role:Admin,Fakultas,Prodi')->group(function () {
        // Master Data Dosen (di dalam menu Mata Kuliah untuk Admin, Fakultas & Prodi)
        Route::get('/mata-kuliah/dosen', [DosenController::class, 'index'])->name('admin.dosen.index');
        Route::get('/mata-kuliah/dosen/template', [DosenController::class, 'downloadTemplate'])->name('admin.dosen.template');
        Route::post('/mata-kuliah/dosen/preview-import', [DosenController::class, 'previewImport'])->name('admin.dosen.preview-import');
        Route::post('/mata-kuliah/dosen/import', [DosenController::class, 'import'])->name('admin.dosen.import');
        Route::post('/mata-kuliah/dosen', [DosenController::class, 'store'])->name('admin.dosen.store');
        Route::put('/mata-kuliah/dosen/{dosen}', [DosenController::class, 'update'])->name('admin.dosen.update');
        Route::delete('/mata-kuliah/dosen/{dosen}', [DosenController::class, 'destroy'])->name('admin.dosen.destroy');
        Route::post('/mata-kuliah/dosen/bulk-delete', [DosenController::class, 'bulkDestroy'])->name('admin.dosen.bulk-delete');
        // Master Mata Kuliah
        Route::post('/mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
        Route::put('/mata-kuliah/{mataKuliah}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
        Route::delete('/mata-kuliah/{mataKuliah}', [MataKuliahController::class, 'destroy'])->name('mata-kuliah.destroy');

        // Ruangan & Laboratorium
        Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.index');
        Route::get('/ruangan/create', [RuanganController::class, 'create'])->name('ruangan.create');
        Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
        Route::get('/ruangan/{ruangan}/edit', [RuanganController::class, 'edit'])->name('ruangan.edit');
        Route::put('/ruangan/{ruangan}', [RuanganController::class, 'update'])->name('ruangan.update');
        Route::delete('/ruangan/{ruangan}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');
        Route::post('/ruangan/{ruangan}/toggle-status', [RuanganController::class, 'toggleStatus'])->name('ruangan.toggle-status');

        // Penjadwalan & Jadwal Kuliah
        Route::get('/jadwal-kuliah', [JadwalKuliahController::class, 'index'])->name('jadwal-kuliah.index');
        Route::get('/penjadwalan', [PenjadwalanController::class, 'index'])->name('penjadwalan.index');
        Route::post('/penjadwalan/mata-kuliah', [PenjadwalanController::class, 'store'])->name('penjadwalan.store');
        Route::put('/penjadwalan/mata-kuliah/{mataKuliah}', [PenjadwalanController::class, 'update'])->name('penjadwalan.update');
        Route::delete('/penjadwalan/mata-kuliah/{mataKuliah}', [PenjadwalanController::class, 'destroy'])->name('penjadwalan.destroy');
        Route::post('/penjadwalan/generate', [PenjadwalanController::class, 'generate'])->name('penjadwalan.generate');
        Route::get('/penjadwalan/template', [PenjadwalanController::class, 'downloadTemplate'])->name('penjadwalan.template');
        Route::post('/penjadwalan/import-preview', [PenjadwalanController::class, 'previewImport'])->name('penjadwalan.import.preview');
        Route::post('/penjadwalan/import', [PenjadwalanController::class, 'import'])->name('penjadwalan.import');
        Route::delete('/penjadwalan/hapus-semua', [PenjadwalanController::class, 'destroyAll'])->name('penjadwalan.destroy-all');
        Route::post('/penjadwalan/clear-log', [PenjadwalanController::class, 'clearLog'])->name('penjadwalan.clear-log');

        // API AJAX Ruangan
        Route::get('/api/ruangan/{ruangan}', [RuanganController::class, 'show'])->name('api.ruangan.show');
        Route::post('/api/ruangan', [RuanganController::class, 'store'])->name('api.ruangan.store');
        Route::put('/api/ruangan/{ruangan}', [RuanganController::class, 'update'])->name('api.ruangan.update');
        Route::delete('/api/ruangan/{ruangan}', [RuanganController::class, 'destroy'])->name('api.ruangan.destroy');
        Route::post('/api/ruangan/{ruangan}/toggle-status', [RuanganController::class, 'toggleStatus'])->name('api.ruangan.toggle-status');
    });
});
