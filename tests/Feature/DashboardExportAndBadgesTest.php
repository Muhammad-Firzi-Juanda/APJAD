<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CatatanEvaluasiJadwal;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardExportAndBadgesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_and_super_admin_dashboards_render_analytics_charts(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();
        $superAdmin = User::where('role', UserRole::SUPER_ADMIN)->firstOrFail();

        $adminRes = $this->actingAs($admin)->get(route('dashboard'));
        $adminRes->assertOk();
        $adminRes->assertSee('Distribusi Akun per Role');
        $adminRes->assertSee('Status Keaktifan Akun');
        $adminRes->assertSee('Kepadatan Jadwal Global per Hari');
        $adminRes->assertSee('Sebaran Prodi per Jurusan');
        $adminRes->assertSee('Tampilkan Password');

        $saRes = $this->actingAs($superAdmin)->get(route('dashboard'));
        $saRes->assertOk();
        $saRes->assertSee('Distribusi Akun per Role');
        $saRes->assertSee('Status Keaktifan Akun');
        $saRes->assertSee('Riwayat Generate Akun Excel Terbaru');
        $saRes->assertDontSee('Ringkasan Master Data Organisasi');
    }

    public function test_jurusan_monitoring_can_export_xlsx_and_csv_for_prodi_fakultas_and_combined(): void
    {
        $jurusanUser = User::where('role', UserRole::JURUSAN)->firstOrFail();

        $xlsxProdi = $this->actingAs($jurusanUser)->get(route('jurusan.jadwal.export', [
            'format' => 'xlsx',
            'tab' => 'prodi',
        ]));
        $xlsxProdi->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxProdi->headers->get('content-disposition'));

        $csvFakultas = $this->actingAs($jurusanUser)->get(route('jurusan.jadwal.export', [
            'format' => 'csv',
            'tab' => 'fakultas',
        ]));
        $csvFakultas->assertOk();
        $this->assertStringContainsString('.csv', (string) $csvFakultas->headers->get('content-disposition'));

        $xlsxAll = $this->actingAs($jurusanUser)->get(route('jurusan.jadwal.export', [
            'format' => 'xlsx',
            'tab' => 'semua',
        ]));
        $xlsxAll->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $xlsxAll->headers->get('content-disposition'));
    }

    public function test_sidebar_badges_api_returns_accurate_live_counts_for_prodi_and_jurusan(): void
    {
        $jurusanUser = User::where('role', UserRole::JURUSAN)->firstOrFail();
        $prodiUser = User::where('role', UserRole::PRODI)->firstOrFail();
        $jurusan = Jurusan::findOrFail($jurusanUser->jurusan_id);
        $prodi = Prodi::findOrFail($prodiUser->prodi_id);

        CatatanEvaluasiJadwal::create([
            'jurusan_id' => $jurusan->id,
            'prodi_id' => $prodi->id,
            'jadwal_id' => null,
            'user_id_pengirim' => $jurusanUser->id,
            'kategori' => CatatanEvaluasiJadwal::KATEGORI_LAINNYA,
            'judul' => 'Cek Ruang Praktikum',
            'catatan_rekomendasi' => 'Mohon sesuaikan kapasitas lab.',
            'status' => CatatanEvaluasiJadwal::STATUS_MENUNGGU,
        ]);

        $prodiBadgeRes = $this->actingAs($prodiUser)->getJson(route('api.sidebar-badges'));
        $prodiBadgeRes->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) $prodiBadgeRes->json('prodi_catatan_pending'));

        $jurusanBadgeRes = $this->actingAs($jurusanUser)->getJson(route('api.sidebar-badges'));
        $jurusanBadgeRes->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) $jurusanBadgeRes->json('jurusan_catatan_pending'));
        $this->assertIsInt($jurusanBadgeRes->json('jurusan_conflicts'));
    }
}
