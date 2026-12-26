<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'APJAD - Universitas Maritim Raja Ali Haji')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    @stack('styles')
</head>
<body>
    @yield('content')

    @auth
        {{-- Global Alert Banner / Toast untuk hasil Edit Profile / Ganti Password di semua role --}}
        @if (session('profile_alert'))
            <style>.flash-alert { display: none !important; }</style>
            @php
                $pAlert = session('profile_alert');
                $isSuccess = ($pAlert['type'] ?? 'success') === 'success';
            @endphp
            <div id="globalProfileAlertToast" role="alert" style="position:fixed; top:20px; right:20px; z-index:99999; max-width:400px; width:calc(100% - 32px); background:{{ $isSuccess ? '#f0fdf4' : '#fef2f2' }}; border:1px solid {{ $isSuccess ? '#86efac' : '#fca5a5' }}; border-left:4px solid {{ $isSuccess ? '#16a34a' : '#dc2626' }}; border-radius:10px; box-shadow:0 10px 25px rgba(15,23,42,0.14); padding:14px 16px; display:flex; align-items:flex-start; gap:12px;">
                <div style="flex-shrink:0; margin-top:2px; color:{{ $isSuccess ? '#16a34a' : '#dc2626' }};">
                    @if ($isSuccess)
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    @else
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    @endif
                </div>
                <div style="flex:1; min-width:0;">
                    <div style="font-size:13.5px; font-weight:700; color:{{ $isSuccess ? '#166534' : '#991b1b' }}; margin-bottom:2px;">
                        {{ $pAlert['title'] ?? ($isSuccess ? 'Berhasil' : 'Gagal') }}
                    </div>
                    <div style="font-size:13px; color:{{ $isSuccess ? '#15803d' : '#b91c1c' }}; line-height:1.45;">
                        {{ $pAlert['message'] ?? '' }}
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('globalProfileAlertToast')?.remove()" aria-label="Tutup" style="background:none; border:none; cursor:pointer; color:{{ $isSuccess ? '#15803d' : '#b91c1c' }}; font-size:16px; line-height:1; padding:2px 4px; font-weight:700;">✕</button>
            </div>
            <script>
                setTimeout(function () {
                    const el = document.getElementById('globalProfileAlertToast');
                    if (el) {
                        el.style.transition = 'opacity 0.3s ease';
                        el.style.opacity = '0';
                        setTimeout(function () { el.remove(); }, 300);
                    }
                }, 5000);
            </script>
        @endif

        {{-- Global Reusable Confirmation & Notice Modal (Pengganti confirm() / alert() bawaan browser) --}}
        <div id="modalApjadGlobalConfirm" class="modal-backdrop" style="z-index:100000;">
            <div class="modal-window" style="max-width:440px; border-radius:14px; overflow:hidden;">
                <div id="apjadConfirmHeader" class="modal-header-blue" style="background:linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); display:flex; align-items:center; justify-content:space-between; padding:16px 20px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <h3 id="apjadConfirmTitle" style="margin:0; color:#ffffff; font-size:15.5px;">Konfirmasi Tindakan</h3>
                    </div>
                    <button type="button" onclick="closeApjadGlobalConfirm()" style="background:none; border:none; color:#ffffff; font-size:18px; cursor:pointer; line-height:1; opacity:0.85;">✕</button>
                </div>
                <div class="modal-body" style="padding:20px 22px;">
                    <p id="apjadConfirmMessage" style="margin:0 0 20px; font-size:13.5px; color:#334155; line-height:1.55;">
                        Apakah Anda yakin ingin melanjutkan tindakan ini?
                    </p>
                    <div id="apjadConfirmButtons" style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" id="apjadConfirmCancelBtn" onclick="closeApjadGlobalConfirm()" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; padding:8px 18px; border-radius:8px; font-weight:600; font-size:13px; cursor:pointer;">
                            Tidak
                        </button>
                        <button type="button" id="apjadConfirmOkBtn" style="background:#dc2626; color:#ffffff; border:none; padding:8px 18px; border-radius:8px; font-weight:700; font-size:13px; cursor:pointer;">
                            Iya, Lanjutkan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Fallback Modal Edit Profile jika halaman belum menyediakan #modalEditProfile --}}
        <script>
            (function () {
                let pendingConfirmCallback = null;

                window.closeApjadGlobalConfirm = function () {
                    const modal = document.getElementById('modalApjadGlobalConfirm');
                    if (modal) modal.classList.remove('show');
                    pendingConfirmCallback = null;
                };

                window.apjadConfirmAction = function (options) {
                    const opts = options || {};
                    const modal = document.getElementById('modalApjadGlobalConfirm');
                    if (!modal) return;

                    const header = document.getElementById('apjadConfirmHeader');
                    const titleEl = document.getElementById('apjadConfirmTitle');
                    const msgEl = document.getElementById('apjadConfirmMessage');
                    const cancelBtn = document.getElementById('apjadConfirmCancelBtn');
                    const okBtn = document.getElementById('apjadConfirmOkBtn');

                    const isInfo = opts.mode === 'alert';
                    const isPrimary = opts.variant === 'primary' || isInfo;

                    if (header) {
                        header.style.background = isPrimary
                            ? 'linear-gradient(135deg, #0860be 0%, #094793 100%)'
                            : 'linear-gradient(135deg, #dc2626 0%, #b91c1c 100%)';
                    }
                    if (titleEl) titleEl.textContent = opts.title || (isInfo ? 'Informasi' : 'Konfirmasi Penghapusan');
                    if (msgEl) msgEl.textContent = opts.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                    if (cancelBtn) {
                        cancelBtn.style.display = isInfo ? 'none' : 'inline-flex';
                        cancelBtn.textContent = opts.cancelText || 'Tidak';
                    }
                    if (okBtn) {
                        okBtn.textContent = opts.confirmText || (isInfo ? 'Mengerti' : 'Iya, Hapus');
                        okBtn.style.background = isPrimary ? '#0860be' : '#dc2626';
                    }

                    pendingConfirmCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                    modal.classList.add('show');
                };

                window.apjadConfirmForm = function (event, formEl, options) {
                    if (formEl && formEl.dataset.apjadConfirmed === '1') {
                        formEl.dataset.apjadConfirmed = '0';
                        return true;
                    }
                    if (event && typeof event.preventDefault === 'function') {
                        event.preventDefault();
                    }
                    const opts = Object.assign({}, options || {});
                    opts.onConfirm = function () {
                        if (formEl) {
                            formEl.dataset.apjadConfirmed = '1';
                            formEl.submit();
                        }
                    };
                    window.apjadConfirmAction(opts);
                    return false;
                };

                window.apjadAlert = function (message, title) {
                    window.apjadConfirmAction({
                        mode: 'alert',
                        title: title || 'Perhatian',
                        message: message,
                        confirmText: 'Mengerti',
                    });
                };

                document.addEventListener('DOMContentLoaded', function () {
                    const okBtn = document.getElementById('apjadConfirmOkBtn');
                    if (okBtn) {
                        okBtn.addEventListener('click', function () {
                            const cb = pendingConfirmCallback;
                            window.closeApjadGlobalConfirm();
                            if (typeof cb === 'function') cb();
                        });
                    }
                    const backdrop = document.getElementById('modalApjadGlobalConfirm');
                    if (backdrop) {
                        backdrop.addEventListener('click', function (e) {
                            if (e.target === backdrop) window.closeApjadGlobalConfirm();
                        });
                    }
                });
            })();

            document.addEventListener('DOMContentLoaded', function () {
                if (!document.getElementById('modalEditProfile')) {
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = `
                        <div id="modalEditProfile" class="modal-backdrop">
                            <div class="modal-window" style="max-width:480px;">
                                <div class="modal-header-blue">
                                    <h3>Edit Profile</h3>
                                </div>
                                <div class="modal-body" style="padding:20px;">
                                    <form action="{{ route('profile.update') }}" method="POST" class="modal-form">
                                        @csrf
                                        <div class="modal-form-row">
                                            <label>Nama Lengkap</label>
                                            <div class="modal-input-container">
                                                <input type="text" name="nama" value="{{ Auth::user()->nama ?? '' }}" required>
                                            </div>
                                        </div>
                                        <div class="modal-form-row">
                                            <label>Email</label>
                                            <div class="modal-input-container">
                                                <input type="email" name="email" value="{{ Auth::user()->email ?? '' }}" required>
                                            </div>
                                        </div>
                                        <div class="modal-form-row">
                                            <label>Password Lama</label>
                                            <div class="modal-input-container">
                                                <input type="password" name="password_lama" placeholder="Isi jika ingin ganti password">
                                            </div>
                                        </div>
                                        <div class="modal-form-row">
                                            <label>Password Baru</label>
                                            <div class="modal-input-container">
                                                <input type="password" name="password_baru" placeholder="Minimal 6 karakter (opsional)">
                                            </div>
                                        </div>
                                        <div class="modal-form-row">
                                            <label>Konfirmasi Password</label>
                                            <div class="modal-input-container">
                                                <input type="password" name="password_baru_confirmation" placeholder="Ulangi password baru">
                                            </div>
                                        </div>
                                        <div class="profile-password-toggle-row">
                                            <label class="profile-password-checkbox-label">
                                                <input type="checkbox" class="chk-toggle-all-profile-passwords" onchange="toggleEditProfilePasswords(this)">
                                                <span>Tampilkan Password</span>
                                            </label>
                                        </div>
                                        <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                                            <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditProfile')">Batal</button>
                                            <button type="submit" class="btn-modal-submit" style="background:#0860be; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(wrapper.firstElementChild);
                }

                if (typeof window.openModal !== 'function') {
                    window.openModal = function (id) {
                        const el = document.getElementById(id);
                        if (el) el.classList.add('show');
                    };
                }
                if (typeof window.closeModal !== 'function') {
                    window.closeModal = function (id) {
                        const el = document.getElementById(id);
                        if (el) el.classList.remove('show');
                    };
                }

                // Fitur perkecil / sembunyikan sidebar ke kiri (tombol panah saja tanpa tulisan)
                const sidebar = document.querySelector('.admin-sidebar');
                const header = document.querySelector('.admin-header');
                if (sidebar && header && !document.getElementById('btnSidebarCollapseToggle')) {
                    if (localStorage.getItem('apjad_sidebar_collapsed') === '1') {
                        document.body.classList.add('sidebar-collapsed');
                    }

                    header.style.justifyContent = 'space-between';

                    const toggleBtn = document.createElement('button');
                    toggleBtn.type = 'button';
                    toggleBtn.id = 'btnSidebarCollapseToggle';
                    toggleBtn.className = 'btn-sidebar-collapse';

                    const updateBtnIcon = function () {
                        const collapsed = document.body.classList.contains('sidebar-collapsed');
                        toggleBtn.title = collapsed ? 'Tampilkan Sidebar' : 'Kecilkan Sidebar';
                        toggleBtn.setAttribute('aria-label', toggleBtn.title);
                        toggleBtn.innerHTML = collapsed
                            ? `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>`
                            : `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>`;
                    };

                    updateBtnIcon();
                    toggleBtn.addEventListener('click', function () {
                        const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                        localStorage.setItem('apjad_sidebar_collapsed', isCollapsed ? '1' : '0');
                        updateBtnIcon();
                    });

                    header.insertBefore(toggleBtn, header.firstChild);
                }

                // Live Real-time Notification Badge Polling di Sidebar
                const sidebarBadges = document.querySelectorAll('[data-sidebar-badge]');
                if (sidebarBadges.length > 0) {
                    const badgeEndpoint = @js(route('api.sidebar-badges'));
                    const refreshSidebarBadges = function () {
                        if (document.hidden) return;
                        fetch(badgeEndpoint, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        })
                            .then(function (res) { return res.ok ? res.json() : null; })
                            .then(function (data) {
                                if (!data) return;
                                document.querySelectorAll('[data-sidebar-badge]').forEach(function (el) {
                                    const key = el.getAttribute('data-sidebar-badge');
                                    if (!key || typeof data[key] === 'undefined') return;
                                    const val = parseInt(data[key], 10) || 0;
                                    el.textContent = val > 99 ? '99+' : String(val);
                                    el.style.display = val > 0 ? 'inline-flex' : 'none';
                                });
                            })
                            .catch(function () {});
                    };

                    setInterval(refreshSidebarBadges, 60000);
                    document.addEventListener('visibilitychange', function () {
                        if (!document.hidden) refreshSidebarBadges();
                    });
                }
            });
        </script>
        <style>
            .apjad-sidebar-badge {
                margin-left: auto;
                min-width: 20px;
                height: 20px;
                padding: 0 6px;
                border-radius: 999px;
                font-size: 10.5px;
                font-weight: 800;
                align-items: center;
                justify-content: center;
                line-height: 1;
                flex-shrink: 0;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            }
            .apjad-sidebar-badge-warning {
                background: #f59e0b;
                color: #ffffff;
            }
            .apjad-sidebar-badge-danger {
                background: #ef4444;
                color: #ffffff;
                animation: apjadBadgePulse 2.2s infinite;
            }
            @keyframes apjadBadgePulse {
                0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.55); }
                50% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
            }
        </style>
    @endauth

    <script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>
