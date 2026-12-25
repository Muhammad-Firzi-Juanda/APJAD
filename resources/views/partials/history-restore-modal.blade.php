{{-- POP-UP VERIFIKASI RESTORE / AKTIFKAN ARSIP JADWAL --}}
<div class="modal-backdrop" id="modalConfirmRestoreHistory">
    <div class="modal-window" style="max-width:480px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #d97706 0%, #b45309 100%);">
            <h3 style="color:#ffffff;">Konfirmasi Restore Arsip Jadwal</h3>
        </div>
        <div class="modal-body" style="padding:24px; text-align:center;">
            <div style="width:54px; height:54px; margin:0 auto 14px; border-radius:50%; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                </svg>
            </div>

            <p id="restoreHistoryConfirmText" style="margin:0 0 20px; font-size:14px; color:#334155; line-height:1.55;">
                Apakah Anda yakin ingin memulihkan arsip jadwal ini menjadi jadwal aktif?
            </p>

            <form id="formRestoreHistory" method="POST" style="display:none;">
                @csrf
            </form>

            <div style="display:flex; justify-content:center; gap:12px;">
                <button type="button" onclick="closeModal('modalConfirmRestoreHistory')" style="padding:9px 22px; background:#e2e8f0; color:#1e293b; border:none; border-radius:6px; font-size:13.5px; font-weight:700; cursor:pointer;">Batal</button>
                <button type="button" onclick="submitRestoreHistoryConfirmed()" style="padding:9px 22px; background:#d97706; color:#ffffff; border:none; border-radius:6px; font-size:13.5px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(217,119,6,0.28);">Ya, Aktifkan Jadwal Ini</button>
            </div>
        </div>
    </div>
</div>

<script>
function openRestoreHistoryModal(btn) {
    const restoreUrl = btn.getAttribute('data-restore-url');
    const title = btn.getAttribute('data-title') || 'arsip ini';
    const periode = btn.getAttribute('data-periode') || '';
    const scope = btn.getAttribute('data-scope') || '';
    const total = btn.getAttribute('data-total') || '0';

    const form = document.getElementById('formRestoreHistory');
    const msgEl = document.getElementById('restoreHistoryConfirmText');

    if (form && restoreUrl) {
        form.action = restoreUrl;
    }
    if (msgEl) {
        const escapeText = (val) => {
            const d = document.createElement('div');
            d.textContent = val;
            return d.innerHTML;
        };
        const periodeTxt = periode && periode !== '-' ? ` (${periode})` : '';
        const scopeTxt = scope && scope !== '-' ? ` untuk cakupan <strong>${escapeText(scope)}</strong>` : '';
        msgEl.innerHTML = `Aktifkan kembali arsip <strong>"${escapeText(title)}"</strong>${escapeText(periodeTxt)} (${escapeText(total)} kelas)?<br><span style="font-size:12.5px; color:#b45309; display:inline-block; margin-top:6px;">Jadwal aktif saat ini${scopeTxt} akan digantikan oleh versi arsip ini (termasuk penanda manual/otomatis).</span>`;
    }

    openModal('modalConfirmRestoreHistory');
}

function submitRestoreHistoryConfirmed() {
    const form = document.getElementById('formRestoreHistory');
    if (form && form.action) {
        form.submit();
    }
}
</script>
