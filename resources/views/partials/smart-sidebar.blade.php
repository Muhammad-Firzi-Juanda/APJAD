{{--
    smart-sidebar.blade.php
    Memilih sidebar yang tepat berdasarkan role user yang sedang login.
    Variabel $active, $activeFakultas, dan opsional $activeAdmin dapat di-pass oleh view pemanggil.
    --}}
@php
    $sidebarRole = Auth::user()->role ?? null;
    $sidebarActiveFakultas = $activeFakultas ?? $active ?? 'dashboard';

    $adminActiveMap = [
        'mkwu'                     => 'fakultas-mkwu',
        'mkwf'                     => 'fakultas-mkwf',
        'mk-dosen'                 => 'fakultas-dosen',
        'penjadwalan'              => 'fakultas-penjadwalan',
        'riwayat-jadwal'           => 'fakultas-riwayat-jadwal',
        'riwayat-jadwal-prodi'     => 'prodi-riwayat-jadwal',
        'rooms'                    => 'fakultas-rooms',
        'laboratories'             => 'fakultas-rooms',
        'allocations_rooms'        => 'fakultas-rooms',
        'allocations_laboratories' => 'fakultas-rooms',
        'auditoriums'              => 'fakultas-auditoriums',
        'mk-prodi'                 => 'prodi-courses',
        'resources'                => 'prodi-resources',
        'penjadwalan-prodi'        => 'prodi-penjadwalan',
        'dashboard'                => 'dashboard',
    ];
    $aktiveFakulKey = $activeFakultas ?? $active ?? 'dashboard';
    $sidebarActiveAdmin = $activeAdmin ?? ($adminActiveMap[$aktiveFakulKey] ?? ($active ?? 'dashboard'));
@endphp

@if ($sidebarRole === \App\Enums\UserRole::ADMIN || $sidebarRole === \App\Enums\UserRole::SUPER_ADMIN)
    @include('admin.sidebar', ['active' => $sidebarActiveAdmin])
@elseif ($sidebarRole === \App\Enums\UserRole::FAKULTAS)
    @include('fakultas.sidebar', ['active' => $sidebarActiveFakultas])
@elseif ($sidebarRole === \App\Enums\UserRole::JURUSAN)
    @include('jurusan.sidebar', ['active' => $sidebarActiveFakultas])
@elseif ($sidebarRole === \App\Enums\UserRole::PRODI)
    @include('prodi.sidebar', ['active' => $sidebarActiveFakultas])
@else
    @include('fakultas.sidebar', ['active' => $sidebarActiveFakultas])
@endif
