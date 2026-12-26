// assets/js/app.js

document.addEventListener('DOMContentLoaded', function() {
    // Escape key closes modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    // Close modal when clicking backdrop
    document.querySelectorAll('.modal-backdrop').forEach(function(backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('show');
                resetEditProfilePasswordVisibility(backdrop);
            }
        });
    });

    // Intercept Login Form submission to show pop-up toasts
    const loginForm = document.querySelector('.login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = loginForm.querySelector('.btn-login');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.75';
            }

            const formData = new FormData(loginForm);

            fetch(loginForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData
            })
            .then(async response => {
                const data = await response.json().catch(() => ({}));
                return { ok: response.ok, status: response.status, data: data };
            })
            .then(result => {
                if (result.ok && result.data.success) {
                    closeErrorPopup();
                    showSuccessPopup(
                        result.data.redirect || '/dashboard',
                        result.data.message || 'Autentikasi akun Anda berhasil.'
                    );
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                    }
                    const validationErrors = result.data && result.data.errors
                        ? Object.values(result.data.errors).flat()
                        : [];
                    const errorMsg = validationErrors[0] || (result.data && result.data.message) || 'Email atau Password Anda Salah.';
                    showErrorPopup(errorMsg);
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.style.opacity = '1';
                }
                showErrorPopup('Terjadi kesalahan koneksi atau kredensial tidak valid.');
            });
        });
    }
});

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
    }
}

function resetEditProfilePasswordVisibility(modal) {
    if (!modal || modal.id !== 'modalEditProfile') return;
    modal.querySelectorAll('input[name="password_lama"], input[name="password_baru"], input[name="password_baru_confirmation"]').forEach(function(input) {
        input.type = 'password';
    });
    const chk = modal.querySelector('.chk-toggle-all-profile-passwords');
    if (chk) {
        chk.checked = false;
    }
}

function toggleEditProfilePasswords(checkboxEl) {
    const modal = checkboxEl ? checkboxEl.closest('#modalEditProfile') : document.getElementById('modalEditProfile');
    if (!modal) return;

    const show = Boolean(checkboxEl ? checkboxEl.checked : false);
    modal.querySelectorAll('input[name="password_lama"], input[name="password_baru"], input[name="password_baru_confirmation"]').forEach(function(input) {
        input.type = show ? 'text' : 'password';
    });
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        resetEditProfilePasswordVisibility(modal);
    }
}

function closeAllModals() {
    document.querySelectorAll('.modal-backdrop').forEach(function(modal) {
        modal.classList.remove('show');
        resetEditProfilePasswordVisibility(modal);
    });
}

let loginRedirectTimer = null;

function replayAuthStatusAnimation(modal, withShake = false) {
    if (!modal) return;
    const card = modal.querySelector('.auth-status-card');
    const iconSvg = modal.querySelector('.auth-status-icon svg');
    if (iconSvg && iconSvg.parentNode) {
        const clone = iconSvg.cloneNode(true);
        iconSvg.parentNode.replaceChild(clone, iconSvg);
    }
    const progressBar = modal.querySelector('.auth-progress-bar');
    if (progressBar) {
        progressBar.style.animation = 'none';
        void progressBar.offsetWidth;
        progressBar.style.animation = '';
    }
    if (card) {
        card.style.animation = 'none';
        void card.offsetWidth;
        card.style.animation = '';
        if (withShake) {
            card.classList.remove('is-shaking');
            void card.offsetWidth;
            card.classList.add('is-shaking');
        }
    }
}

function showSuccessPopup(redirectUrl, message) {
    let modal = document.getElementById('loginSuccessModal');
    if (!modal) {
        window.location.href = redirectUrl || '/dashboard';
        return;
    }

    const msgEl = document.getElementById('loginSuccessMessage');
    if (msgEl) {
        msgEl.innerHTML = 'Autentikasi akun Anda berhasil.<br>Mengarahkan ke dashboard...';
    }

    const targetUrl = redirectUrl || '/dashboard';
    let redirected = false;
    const goToTarget = () => {
        if (redirected) return;
        redirected = true;
        if (loginRedirectTimer) {
            clearTimeout(loginRedirectTimer);
            loginRedirectTimer = null;
        }
        window.location.href = targetUrl;
    };

    const btn = document.getElementById('btnLoginSuccessContinue');
    if (btn) {
        btn.onclick = goToTarget;
    }

    modal.style.display = 'flex';
    replayAuthStatusAnimation(modal, false);

    if (loginRedirectTimer) clearTimeout(loginRedirectTimer);
    loginRedirectTimer = setTimeout(goToTarget, 1500);
}

function showErrorPopup(message) {
    let modal = document.getElementById('loginErrorModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.className = 'auth-status-backdrop error-popup-backdrop';
        modal.id = 'loginErrorModal';
        modal.innerHTML = `
            <div class="auth-status-card auth-status-card--error is-shaking">
                <div class="auth-status-banner">
                    <div class="auth-status-icon">
                        <svg viewBox="0 0 64 64" aria-hidden="true">
                            <circle class="auth-icon-ring" cx="32" cy="32" r="28"></circle>
                            <circle class="auth-icon-circle" cx="32" cy="32" r="28"></circle>
                            <path class="auth-icon-cross-1" d="M23 23 L41 41"></path>
                            <path class="auth-icon-cross-2" d="M41 23 L23 41"></path>
                        </svg>
                    </div>
                </div>
                <div class="auth-status-body">
                    <h3 class="auth-status-title">Login Gagal</h3>
                    <p class="auth-status-message error-message"></p>
                    <button type="button" class="auth-status-btn auth-status-btn--error" onclick="closeErrorPopup()">Coba Lagi</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    const msgEl = modal.querySelector('.error-message');
    if (msgEl) {
        msgEl.textContent = message || 'Email atau Password Anda Salah.';
    }
    modal.style.display = 'flex';
    replayAuthStatusAnimation(modal, true);
}

function closeErrorPopup() {
    const popup = document.getElementById('loginErrorModal');
    if (popup) {
        popup.style.display = 'none';
    }
}

function togglePasswordVisibilityModal(fieldId, button) {
    const passwordInput = document.getElementById(fieldId);
    if (!passwordInput) return;
    const eyeIcon = document.getElementById(fieldId + '_eye') || (button ? button.querySelector('svg') : null);
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        if (eyeIcon) {
            eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
        }
    } else {
        passwordInput.type = 'password';
        if (eyeIcon) {
            eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
        }
    }
}



/* ---------------------------------------------------------------
   Flash Alert — auto-dismiss
   Semua elemen .flash-alert akan otomatis menghilang setelah
   beberapa detik dengan animasi smooth dan progress-bar countdown.
--------------------------------------------------------------- */
(function () {
    var DELAY_SUCCESS = 4000;
    var DELAY_ERROR   = 6000;

    function dismissAlert(el) {
        el.style.maxHeight = el.offsetHeight + 'px';
        el.getBoundingClientRect();
        el.classList.add('flash-alert--hiding');
        el.addEventListener('transitionend', function handler() {
            el.removeEventListener('transitionend', handler);
            if (el.parentNode) { el.parentNode.removeChild(el); }
        });
    }

    function initAlert(el) {
        var isError = el.classList.contains('error');
        var delay   = isError ? DELAY_ERROR : DELAY_SUCCESS;

        // Hapus tombol close manual di Blade agar tidak duplikat dengan .flash-alert__close
        el.querySelectorAll('button[onclick*="parentElement.remove"], .flash-alert__close').forEach(function (existingBtn) {
            existingBtn.remove();
        });

        el.style.maxHeight = el.scrollHeight + 'px';

        var bar = document.createElement('div');
        bar.className = 'flash-alert__progress';
        bar.style.setProperty('--flash-duration', (delay / 1000) + 's');
        el.appendChild(bar);

        var timer;
        var btn = document.createElement('button');
        btn.className = 'flash-alert__close';
        btn.setAttribute('aria-label', 'Tutup notifikasi');
        btn.innerHTML = '&times;';
        btn.addEventListener('click', function () {
            clearTimeout(timer);
            dismissAlert(el);
        });
        el.appendChild(btn);

        timer = setTimeout(function () {
            dismissAlert(el);
        }, delay);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.flash-alert').forEach(function (el) {
            initAlert(el);
        });
    });
})();

