@php
    $currentActive = $active ?? '';
    $isMasterOpen = str_starts_with($currentActive, 'master-');
    $isAkunOpen = str_starts_with($currentActive, 'manajemen-akun');
    $isRoleFakultasOpen = str_starts_with($currentActive, 'fakultas-')
        || in_array($currentActive, ['mk-fakultas-mkwu', 'mk-fakultas-mkwf', 'mk-dosen', 'jadwal-fakultas'], true);
    $isRoleJurusanOpen = str_starts_with($currentActive, 'jurusan-');
    $isRoleProdiOpen = str_starts_with($currentActive, 'prodi-')
        || str_starts_with($currentActive, 'mk-prodi-')
        || str_starts_with($currentActive, 'jadwal-prodi-')
        || $currentActive === 'penjadwalan-prodi';

    $isEmergencyRoleAccessEnabled = false;
    $adminProdiCatatanPendingCount = 0;
    $adminJurusanPendingCount = 0;
    $adminJurusanConflictCount = 0;
    if (Auth::check() && Auth::user()->role === \App\Enums\UserRole::ADMIN) {
        $isEmergencyRoleAccessEnabled = \App\Models\AppSetting::isAdminEmergencyAccessEnabled();

        if ($isEmergencyRoleAccessEnabled) {
            if (isset($catatanPendingCount) && $isRoleProdiOpen) {
                $adminProdiCatatanPendingCount = (int) $catatanPendingCount;
            } else {
                $activeProdiId = (int) (request('prodi_id') ?: session('admin_active_prodi_id') ?: 0);
                if ($activeProdiId <= 0) {
                    $activeProdiId = (int) (\App\Models\Prodi::where('status', 'ACTIVE')->orderBy('id')->value('id')
                        ?? \App\Models\Prodi::orderBy('id')->value('id')
                        ?? 0);
                }
                if ($activeProdiId > 0) {
                    $adminProdiCatatanPendingCount = \App\Models\CatatanEvaluasiJadwal::where('prodi_id', $activeProdiId)
                        ->whereIn('status', [
                            \App\Models\CatatanEvaluasiJadwal::STATUS_MENUNGGU,
                            \App\Models\CatatanEvaluasiJadwal::STATUS_DITINJAU,
                        ])
                        ->count();
                }
            }

            $activeJurusanId = (int) (request('jurusan_id') ?: session('admin_active_jurusan_id') ?: 0);
            $adminJurusanObj = isset($jurusan) && $isRoleJurusanOpen
                ? $jurusan
                : ($activeJurusanId > 0
                    ? \App\Models\Jurusan::with(['prodi', 'fakultas'])->find($activeJurusanId)
                    : \App\Models\Jurusan::with(['prodi', 'fakultas'])->orderBy('id')->first());

            if ($adminJurusanObj) {
                $adminJurusanPendingCount = (isset($stats['total_catatan_pending']) && $isRoleJurusanOpen)
                    ? (int) $stats['total_catatan_pending']
                    : \App\Models\CatatanEvaluasiJadwal::where('jurusan_id', $adminJurusanObj->id)
                        ->whereIn('status', [
                            \App\Models\CatatanEvaluasiJadwal::STATUS_MENUNGGU,
                            \App\Models\CatatanEvaluasiJadwal::STATUS_DITINJAU,
                        ])
                        ->count();

                $adminJurusanConflictCount = isset($conflicts) && is_array($conflicts) && $isRoleJurusanOpen
                    ? count($conflicts)
                    : count(app(\App\Services\JurusanMonitoringService::class)->detectCrossProdiConflicts($adminJurusanObj));
            }
        }
    }
@endphp

<style>
    .sidebar-dropdown-toggle {
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-family: inherit;
    }
    .sidebar-dropdown-toggle .toggle-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .sidebar-dropdown-toggle .sidebar-chevron {
        width: 16px;
        height: 16px;
        transition: transform 0.22s ease;
        opacity: 0.85;
        flex-shrink: 0;
    }
    .sidebar-dropdown-toggle.open .sidebar-chevron {
        transform: rotate(180deg);
    }
    .sidebar-submenu {
        display: none;
        flex-direction: column;
        gap: 4px;
        padding-left: 14px;
        margin-top: 2px;
        margin-bottom: 6px;
        border-left: 2px solid rgba(255, 255, 255, 0.18);
        margin-left: 18px;
    }
    .sidebar-submenu.open {
        display: flex;
    }
    .sidebar-submenu .sidebar-link {
        padding: 9px 12px;
        font-size: 0.88rem;
    }
    .sidebar-section-label {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.9px;
        color: rgba(255, 255, 255, 0.55);
        padding: 12px 16px 4px;
    }

    /* Top-right User Badge Dropdown */
    .admin-header .user-badge {
        position: relative;
        cursor: pointer;
        user-select: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: box-shadow 0.18s ease, background 0.18s ease;
    }
    .admin-header .user-badge:hover {
        background: #e2e8f0;
    }
    .user-badge-chevron {
        width: 15px;
        height: 15px;
        color: #475569;
        transition: transform 0.2s ease;
    }
    .user-badge.dropdown-open .user-badge-chevron {
        transform: rotate(180deg);
    }
    .user-profile-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        min-width: 190px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        padding: 6px;
        display: none;
        flex-direction: column;
        gap: 2px;
        z-index: 999;
    }
    .user-profile-dropdown.show {
        display: flex;
    }
    .user-dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 9px 12px;
        border: none;
        background: transparent;
        color: #1e293b;
        font-size: 0.88rem;
        font-weight: 600;
        font-family: inherit;
        text-decoration: none;
        border-radius: 7px;
        cursor: pointer;
        text-align: left;
        transition: background 0.15s ease, color 0.15s ease;
    }
    .user-dropdown-item:hover {
        background: #f1f5f9;
        color: #0860be;
    }
    .user-dropdown-item.logout-item {
        color: #dc2626;
    }
    .user-dropdown-item.logout-item:hover {
        background: #fef2f2;
        color: #b91c1c;
    }
    .user-dropdown-divider {
        height: 1px;
        background: #f1f5f9;
        margin: 3px 0;
    }
</style>

<aside class="admin-sidebar">
    <div class="sidebar-top">
        <div class="sidebar-brand">
            <h2>APJAD</h2>
            @if(Auth::user()->role === \App\Enums\UserRole::SUPER_ADMIN)
                <span class="sidebar-role-badge" style="font-size:10px; color:#38bdf8; text-transform:uppercase; letter-spacing:1px; margin-top:2px;">Super Admin</span>
            @else
                <span class="sidebar-role-badge" style="font-size:10px; color:#38bdf8; text-transform:uppercase; letter-spacing:1px; margin-top:2px;">Admin</span>
            @endif
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ $currentActive === 'dashboard' ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                <span>Dashboard</span>
            </a>

            @if(Auth::user()->role === \App\Enums\UserRole::ADMIN)
                <!-- Dropdown Group: Master Data Organisasi (Eksklusif Admin Global) -->
                <button type="button" class="sidebar-link sidebar-dropdown-toggle {{ $isMasterOpen ? 'open active' : '' }}" onclick="toggleSidebarSubmenu('submenuMasterData', this)">
                    <span class="toggle-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                            <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                        </svg>
                        <span>Master Data</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <div id="submenuMasterData" class="sidebar-submenu {{ $isMasterOpen ? 'open' : '' }}">
                    <a href="{{ route('master-data.fakultas.index') }}" class="sidebar-link {{ $currentActive === 'master-fakultas' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18M3 7v14M21 7v14M6 11h2M6 15h2M11 11h2M11 15h2M16 11h2M16 15h2M3 7l9-4 9 4"></path>
                        </svg>
                        <span>Fakultas</span>
                    </a>

                    <a href="{{ route('master-data.jurusan.index') }}" class="sidebar-link {{ $currentActive === 'master-jurusan' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                        <span>Jurusan</span>
                    </a>

                    <a href="{{ route('master-data.prodi.index') }}" class="sidebar-link {{ $currentActive === 'master-prodi' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <span>Program Studi</span>
                    </a>
                </div>
            @endif

            <!-- Menu Tunggal: Manajemen Akun (Super Admin & Admin) -->
            <a href="{{ route('manajemen-akun') }}" class="sidebar-link {{ $isAkunOpen ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Manajemen Akun</span>
            </a>

            @if(Auth::user()->role === \App\Enums\UserRole::ADMIN && $isEmergencyRoleAccessEnabled)
                <div class="sidebar-section-label">Akses Role</div>

                <!-- 1. GRUP ROLE FAKULTAS -->
                <button type="button" class="sidebar-link sidebar-dropdown-toggle {{ $isRoleFakultasOpen ? 'open active' : '' }}" onclick="toggleSidebarSubmenu('submenuRoleFakultas', this)">
                    <span class="toggle-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18M3 7v14M21 7v14M6 11h2M6 15h2M11 11h2M11 15h2M16 11h2M16 15h2M3 7l9-4 9 4"></path>
                        </svg>
                        <span>Fakultas</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <div id="submenuRoleFakultas" class="sidebar-submenu {{ $isRoleFakultasOpen ? 'open' : '' }}">
                    <a href="{{ route('fakultas.dashboard') }}" class="sidebar-link {{ $currentActive === 'fakultas-dashboard' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard Fakultas</span>
                    </a>
                    <a href="{{ route('fakultas.mkwu') }}" class="sidebar-link {{ in_array($currentActive, ['fakultas-mkwu', 'mk-fakultas-mkwu'], true) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                        </svg>
                        <span>MKWU (Universitas)</span>
                    </a>
                    <a href="{{ route('fakultas.mkwf') }}" class="sidebar-link {{ in_array($currentActive, ['fakultas-mkwf', 'mk-fakultas-mkwf'], true) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                        <span>MKWF (Fakultas)</span>
                    </a>
                    <a href="{{ route('admin.dosen.index') }}" class="sidebar-link {{ in_array($currentActive, ['fakultas-dosen', 'mk-dosen'], true) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>Data Dosen</span>
                    </a>
                    <a href="{{ route('fakultas.auditoriums.index') }}" class="sidebar-link {{ $currentActive === 'fakultas-auditoriums' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 20h20"></path>
                            <path d="M4 20V8l8-5 8 5v12"></path>
                        </svg>
                        <span>Auditorium &amp; Ruangan</span>
                    </a>
                    <a href="{{ route('fakultas.penjadwalan') }}" class="sidebar-link {{ in_array($currentActive, ['fakultas-penjadwalan', 'jadwal-fakultas'], true) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Penjadwalan Kuliah</span>
                    </a>
                    <a href="{{ route('fakultas.riwayat-jadwal.index') }}" class="sidebar-link {{ $currentActive === 'fakultas-riwayat-jadwal' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        <span>Riwayat Jadwal</span>
                    </a>
                </div>

                <!-- 2. GRUP ROLE JURUSAN -->
                <button type="button" class="sidebar-link sidebar-dropdown-toggle {{ $isRoleJurusanOpen ? 'open active' : '' }}" onclick="toggleSidebarSubmenu('submenuRoleJurusan', this)">
                    <span class="toggle-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                        </svg>
                        <span>Jurusan</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <div id="submenuRoleJurusan" class="sidebar-submenu {{ $isRoleJurusanOpen ? 'open' : '' }}">
                    <a href="{{ route('jurusan.dashboard') }}" class="sidebar-link {{ $currentActive === 'jurusan-dashboard' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard Jurusan</span>
                    </a>
                    <a href="{{ route('jurusan.jadwal') }}" class="sidebar-link {{ $currentActive === 'jurusan-jadwal' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>Monitoring Jadwal</span>
                        <span class="apjad-sidebar-badge apjad-sidebar-badge-danger"
                              data-sidebar-badge="jurusan_conflicts"
                              title="{{ $adminJurusanConflictCount }} potensi jadwal bentrok terdeteksi"
                              style="display:{{ $adminJurusanConflictCount > 0 ? 'inline-flex' : 'none' }};">{{ $adminJurusanConflictCount }}</span>
                    </a>
                    <a href="{{ route('jurusan.evaluasi') }}" class="sidebar-link {{ $currentActive === 'jurusan-evaluasi' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            <line x1="9" y1="10" x2="15" y2="10"></line>
                        </svg>
                        <span>Evaluasi &amp; Catatan</span>
                        <span class="apjad-sidebar-badge apjad-sidebar-badge-warning"
                              data-sidebar-badge="jurusan_catatan_pending"
                              title="{{ $adminJurusanPendingCount }} catatan evaluasi menunggu tanggapan"
                              style="display:{{ $adminJurusanPendingCount > 0 ? 'inline-flex' : 'none' }};">{{ $adminJurusanPendingCount }}</span>
                    </a>
                </div>

                <!-- 3. GRUP ROLE PRODI -->
                <button type="button" class="sidebar-link sidebar-dropdown-toggle {{ $isRoleProdiOpen ? 'open active' : '' }}" onclick="toggleSidebarSubmenu('submenuRoleProdi', this)">
                    <span class="toggle-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <span>Prodi</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <div id="submenuRoleProdi" class="sidebar-submenu {{ $isRoleProdiOpen ? 'open' : '' }}">
                    <a href="{{ route('prodi.dashboard') }}" class="sidebar-link {{ $currentActive === 'prodi-dashboard' ? 'active' : '' }}" onclick="if(typeof showSection === 'function') { showSection(event, 'section-dashboard', this); }">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard Prodi</span>
                    </a>
                    <a href="{{ route('prodi.courses.index') }}" class="sidebar-link {{ $currentActive === 'prodi-courses' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                        <span>Mata Kuliah Prodi</span>
                    </a>
                    <a href="{{ route('admin.dosen.index') }}" class="sidebar-link {{ in_array($currentActive, ['prodi-dosen', 'mk-dosen'], true) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>Data Dosen</span>
                    </a>
                    <a href="{{ route('prodi.resources.index') }}" class="sidebar-link {{ $currentActive === 'prodi-resources' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>Ruangan &amp; Laboratorium</span>
                    </a>
                    <a href="{{ route('prodi.penjadwalan') }}" class="sidebar-link {{ $currentActive === 'prodi-penjadwalan' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <span>Penjadwalan Kuliah</span>
                    </a>
                    <a href="{{ route('prodi.riwayat-jadwal.index') }}" class="sidebar-link {{ $currentActive === 'prodi-riwayat-jadwal' ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        <span>Riwayat Jadwal</span>
                    </a>
                    <a href="{{ route('prodi.dashboard') }}#section-catatan" class="sidebar-link {{ $currentActive === 'prodi-catatan' ? 'active' : '' }}" onclick="if(typeof showSection === 'function') { showSection(event, 'section-catatan', this); }">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            <line x1="9" y1="10" x2="15" y2="10"></line>
                        </svg>
                        <span>Catatan Jurusan</span>
                        <span class="apjad-sidebar-badge apjad-sidebar-badge-warning"
                              data-sidebar-badge="prodi_catatan_pending"
                              title="{{ $adminProdiCatatanPendingCount }} catatan evaluasi jurusan belum ditanggapi"
                              style="display:{{ $adminProdiCatatanPendingCount > 0 ? 'inline-flex' : 'none' }};">{{ $adminProdiCatatanPendingCount }}</span>
                    </a>
                </div>
            @endif
        </nav>
    </div>

    <form id="logoutForm" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
    </form>
</aside>

<script>
function toggleSidebarSubmenu(submenuId, btn) {
    const submenu = document.getElementById(submenuId);
    if (!submenu) return;
    const isOpen = submenu.classList.toggle('open');
    btn.classList.toggle('open', isOpen);
}

document.addEventListener('DOMContentLoaded', function () {
    const badge = document.querySelector('.admin-header .user-badge');
    if (!badge || badge.dataset.dropdownInitialized === 'true') return;
    badge.dataset.dropdownInitialized = 'true';

    const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    chevron.setAttribute('viewBox', '0 0 24 24');
    chevron.setAttribute('fill', 'none');
    chevron.setAttribute('stroke', 'currentColor');
    chevron.setAttribute('stroke-width', '2.2');
    chevron.setAttribute('stroke-linecap', 'round');
    chevron.setAttribute('stroke-linejoin', 'round');
    chevron.setAttribute('class', 'user-badge-chevron');
    chevron.innerHTML = '<polyline points="6 9 12 15 18 9"></polyline>';
    badge.appendChild(chevron);

    const dropdown = document.createElement('div');
    dropdown.className = 'user-profile-dropdown';
    dropdown.innerHTML = `
        <button type="button" class="user-dropdown-item" id="btnTopEditProfile">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>Edit Profile</span>
        </button>
        @if(Auth::user()->role === \App\Enums\UserRole::ADMIN)
        <a href="{{ route('admin.settings.index') }}" class="user-dropdown-item" id="btnTopAdminSettings">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
            <span>Pengaturan</span>
        </a>
        @endif
        <div class="user-dropdown-divider"></div>
        <button type="button" class="user-dropdown-item logout-item" id="btnTopLogout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Logout</span>
        </button>
    `;
    badge.appendChild(dropdown);

    badge.addEventListener('click', function (e) {
        e.stopPropagation();
        const isShown = dropdown.classList.toggle('show');
        badge.classList.toggle('dropdown-open', isShown);
    });

    dropdown.querySelector('#btnTopEditProfile').addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.classList.remove('show');
        badge.classList.remove('dropdown-open');
        if (typeof openModal === 'function') {
            openModal('modalEditProfile');
        }
    });

    dropdown.querySelector('#btnTopLogout').addEventListener('click', function (e) {
        e.stopPropagation();
        const logoutForm = document.getElementById('logoutForm');
        if (logoutForm) {
            logoutForm.submit();
        }
    });

    document.addEventListener('click', function () {
        dropdown.classList.remove('show');
        badge.classList.remove('dropdown-open');
    });
});
</script>
