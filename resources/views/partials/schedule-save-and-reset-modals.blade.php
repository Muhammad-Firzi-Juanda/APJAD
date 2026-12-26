@php
    $saveActionUrl = $saveAction ?? '#';
    $resetActionUrl = $resetAction ?? '#';
    $defaultArchiveTitle = $defaultTitle ?? ('Jadwal Kuliah ' . ($jadwalMeta['judul'] ?? (date('Y').'/'.(date('Y')+1).' Ganjil')));
    $defaultTahunAjaran = $jadwalMeta['tahun_ajaran'] ?? (date('Y').'/'.(date('Y')+1));
    $defaultSemesterMode = $jadwalMeta['semester_mode'] ?? 'ganjil';
    $countAll = (int) ($totalJadwal ?? 0);
    $countManual = (int) ($totalManual ?? 0);
    $countAuto = (int) ($totalOtomatis ?? 0);
    $countSks = (int) ($totalSks ?? 0);
    $initialResetChoice = $countAuto > 0 ? 'otomatis' : ($countManual > 0 ? 'manual' : 'keduanya');
@endphp

<style>
    .reset-choice-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 13px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        cursor: pointer;
        transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    .reset-choice-card:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .reset-choice-card.selected {
        border-color: #dc2626;
        background: #fef2f2;
        box-shadow: 0 2px 8px rgba(220, 38, 38, 0.1);
    }
    .reset-choice-card input[type="radio"] {
        margin-top: 3px;
        width: 17px;
        height: 17px;
        accent-color: #dc2626;
        cursor: pointer;
        flex-shrink: 0;
    }
</style>

{{-- MODAL SIMPAN JADWAL KE RIWAYAT --}}
<div class="modal-backdrop" id="modalSaveSchedule">
    <div class="modal-window" style="max-width:540px;">
        <div class="modal-header-blue">
            <h3>Simpan Jadwal ke Riwayat</h3>
        </div>
        <div class="modal-body" style="padding:22px;">
            <form action="{{ $saveActionUrl }}" method="POST" class="modal-form">
                @csrf
                @if(!empty($filterProdiId))
                    <input type="hidden" name="filter_prodi_id" value="{{ $filterProdiId }}">
                @endif

                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px 14px; margin-bottom:14px;">
                    <div style="font-size:12px; font-weight:700; color:#166534; margin-bottom:4px;">Ringkasan Jadwal Aktif yang Akan Disimpan</div>
                    <div style="font-size:13px; color:#15803d; display:flex; flex-wrap:wrap; gap:10px; font-weight:600;">
                        <span>Total: <strong>{{ $countAll }}</strong> kelas</span>
                        <span>&bull;</span>
                        <span>Manual: <strong>{{ $countManual }}</strong></span>
                        <span>&bull;</span>
                        <span>Otomatis: <strong>{{ $countAuto }}</strong></span>
                        <span>&bull;</span>
                        <span><strong>{{ $countSks }}</strong> SKS</span>
                    </div>
                </div>

                <div class="modal-form-row" style="margin-bottom:14px; flex-direction:column; align-items:stretch; gap:6px;">
                    <label for="save_schedule_title" style="width:auto; font-size:13px;">Judul Arsip Jadwal <span style="color:#ef4444;">*</span></label>
                    <div class="modal-input-container" style="width:100%;">
                        <input type="text" id="save_schedule_title" name="title" value="{{ $defaultArchiveTitle }}" required maxlength="180" placeholder="Contoh: Jadwal Final Semester Ganjil 2026/2027" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; box-sizing:border-box;">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                    <div>
                        <label for="save_tahun_ajaran" style="display:block; font-size:13px; font-weight:700; color:#0860be; margin-bottom:6px;">Tahun Pelajaran</label>
                        <input type="text" id="save_tahun_ajaran" name="tahun_ajaran" value="{{ $defaultTahunAjaran }}" maxlength="30" placeholder="2026/2027" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; box-sizing:border-box;">
                    </div>
                    <div>
                        <label for="save_semester_mode" style="display:block; font-size:13px; font-weight:700; color:#0860be; margin-bottom:6px;">Periode Semester</label>
                        <select id="save_semester_mode" name="semester_mode" style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; background:#fff;">
                            <option value="ganjil" {{ $defaultSemesterMode === 'ganjil' ? 'selected' : '' }}>Ganjil (1, 3, 5, 7)</option>
                            <option value="genap" {{ $defaultSemesterMode === 'genap' ? 'selected' : '' }}>Genap (2, 4, 6, 8)</option>
                        </select>
                    </div>
                </div>

                <div class="modal-form-row" style="margin-bottom:8px; flex-direction:column; align-items:stretch; gap:6px;">
                    <label for="save_schedule_notes" style="width:auto; font-size:13px;">Catatan (Opsional)</label>
                    <div class="modal-input-container" style="width:100%;">
                        <textarea id="save_schedule_notes" name="notes" rows="3" maxlength="1000" placeholder="Tambahkan catatan versi atau keterangan jadwal ini..." style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; resize:none; overflow-y:auto; font-family:inherit; box-sizing:border-box;"></textarea>
                    </div>
                </div>

                <p style="font-size:12px; color:#64748b; margin:6px 0 0;">
                    Data yang disimpan bersifat snapshot permanen sehingga tetap aman di halaman <strong>Riwayat Jadwal</strong> meskipun jadwal aktif di-reset nanti.
                </p>

                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalSaveSchedule')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#16a34a; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Simpan ke Riwayat</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL RESET JADWAL (PILIHAN MANUAL / OTOMATIS / KEDUANYA + POP-UP VERIFIKASI IYA / TIDAK) --}}
<div class="modal-backdrop" id="modalResetJadwal">
    <div class="modal-window" style="max-width:520px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #dc2626 0%, #991b1b 100%);">
            <h3 style="color:#ffffff;">Reset Jadwal Kuliah</h3>
        </div>
        <div class="modal-body" style="padding:22px;">
            <form id="formResetJadwalModal" action="{{ $resetActionUrl }}" method="POST" style="display:none;">
                @csrf
                @method('DELETE')
                @if(!empty($filterProdiId))
                    <input type="hidden" name="filter_prodi_id" value="{{ $filterProdiId }}">
                @endif
                <input type="hidden" name="reset_scope" id="resetScopeHiddenInput" value="{{ $initialResetChoice }}">
            </form>

            {{-- TAHAP 1: PILIH JENIS JADWAL YANG AKAN DIRESET --}}
            <div id="resetStepChoose">
                <p style="margin:0 0 14px; font-size:13.5px; color:#334155; line-height:1.5;">
                    Pilih jenis jadwal yang ingin direset untuk <strong>{{ $scopeLabel ?? 'halaman ini' }}</strong>:
                </p>

                <div style="display:flex; flex-direction:column; gap:10px;">
                    <label class="reset-choice-card {{ $initialResetChoice === 'otomatis' ? 'selected' : '' }}" data-reset-card="otomatis" onclick="selectResetScope('otomatis')">
                        <input type="radio" name="reset_scope_radio" value="otomatis" {{ $initialResetChoice === 'otomatis' ? 'checked' : '' }}>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <span style="font-weight:700; font-size:13.5px; color:#0f172a;">Jadwal Otomatis Saja</span>
                                <span style="background:#dcfce7; color:#15803d; font-size:11px; font-weight:700; padding:2px 9px; border-radius:12px;">{{ $countAuto }} jadwal</span>
                            </div>
                            <div style="font-size:12px; color:#64748b; margin-top:3px;">
                                Hanya menghapus hasil generate otomatis. Jadwal input manual tetap aman dipertahankan.
                            </div>
                        </div>
                    </label>

                    <label class="reset-choice-card {{ $initialResetChoice === 'manual' ? 'selected' : '' }}" data-reset-card="manual" onclick="selectResetScope('manual')">
                        <input type="radio" name="reset_scope_radio" value="manual" {{ $initialResetChoice === 'manual' ? 'checked' : '' }}>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <span style="font-weight:700; font-size:13.5px; color:#0f172a;">Jadwal Input Manual Saja</span>
                                <span style="background:#e0f2fe; color:#0369a1; font-size:11px; font-weight:700; padding:2px 9px; border-radius:12px;">{{ $countManual }} jadwal</span>
                            </div>
                            <div style="font-size:12px; color:#64748b; margin-top:3px;">
                                Hanya menghapus jadwal yang diinput/diedit manual. Jadwal generate otomatis tetap dipertahankan.
                            </div>
                        </div>
                    </label>

                    <label class="reset-choice-card {{ $initialResetChoice === 'keduanya' ? 'selected' : '' }}" data-reset-card="keduanya" onclick="selectResetScope('keduanya')">
                        <input type="radio" name="reset_scope_radio" value="keduanya" {{ $initialResetChoice === 'keduanya' ? 'checked' : '' }}>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                <span style="font-weight:700; font-size:13.5px; color:#b91c1c;">Keduanya (Manual &amp; Otomatis)</span>
                                <span style="background:#fee2e2; color:#dc2626; font-size:11px; font-weight:700; padding:2px 9px; border-radius:12px;">{{ $countAll }} jadwal</span>
                            </div>
                            <div style="font-size:12px; color:#64748b; margin-top:3px;">
                                Menghapus seluruh jadwal aktif (baik hasil input manual maupun generate otomatis).
                            </div>
                        </div>
                    </label>
                </div>

                <div style="margin-top:14px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 12px; font-size:12px; color:#1e40af;">
                    💡 <strong>Tips:</strong> Arsip yang sudah disimpan di <strong>Riwayat Jadwal</strong> tidak akan terhapus oleh aksi reset ini.
                </div>

                <div class="modal-footer-buttons" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalResetJadwal')">Batal</button>
                    <button type="button" onclick="proceedToResetVerifyStep()" style="background:#dc2626; color:#fff; border:none; padding:9px 18px; border-radius:6px; font-weight:600; cursor:pointer;">Lanjut Verifikasi &rarr;</button>
                </div>
            </div>

            {{-- TAHAP 2: POP-UP VERIFIKASI (IYA / TIDAK) --}}
            <div id="resetStepVerify" style="display:none; text-align:center;">
                <div style="width:54px; height:54px; margin:0 auto 14px; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>

                <h4 style="margin:0 0 8px; font-size:17px; font-weight:700; color:#0f172a;">Verifikasi Reset Jadwal</h4>
                <p id="resetVerifyMessage" style="margin:0 0 18px; font-size:13.5px; color:#475569; line-height:1.55;">
                    Apakah Anda yakin ingin mereset jadwal yang dipilih?
                </p>

                <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                    <button type="button" onclick="backToResetChoiceStep()" style="padding:9px 14px; background:#f8fafc; color:#475569; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">&larr; Ubah Pilihan</button>
                    <button type="button" onclick="closeModal('modalResetJadwal')" style="padding:9px 20px; background:#e2e8f0; color:#1e293b; border:none; border-radius:6px; font-size:13px; font-weight:700; cursor:pointer;">Tidak</button>
                    <button type="button" onclick="submitResetJadwalConfirmed()" style="padding:9px 22px; background:#dc2626; color:#fff; border:none; border-radius:6px; font-size:13px; font-weight:700; cursor:pointer; box-shadow:0 2px 6px rgba(220,38,38,0.25);">Iya, Reset Sekarang</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const RESET_JADWAL_COUNTS = {
    otomatis: {{ $countAuto }},
    manual: {{ $countManual }},
    keduanya: {{ $countAll }}
};
let selectedResetScope = @json($initialResetChoice);

function openResetJadwalModal() {
    backToResetChoiceStep();
    selectResetScope(@json($initialResetChoice));
    openModal('modalResetJadwal');
}

function selectResetScope(scope) {
    selectedResetScope = ['otomatis', 'manual', 'keduanya'].includes(scope) ? scope : 'otomatis';
    const hiddenInput = document.getElementById('resetScopeHiddenInput');
    if (hiddenInput) {
        hiddenInput.value = selectedResetScope;
    }
    document.querySelectorAll('[data-reset-card]').forEach(card => {
        const cardScope = card.getAttribute('data-reset-card');
        const radio = card.querySelector('input[type="radio"]');
        const isMatch = (cardScope === selectedResetScope);
        card.classList.toggle('selected', isMatch);
        if (radio) radio.checked = isMatch;
    });
}

function proceedToResetVerifyStep() {
    const stepChoose = document.getElementById('resetStepChoose');
    const stepVerify = document.getElementById('resetStepVerify');
    const msgEl = document.getElementById('resetVerifyMessage');

    const labels = {
        otomatis: 'Jadwal Otomatis Saja',
        manual: 'Jadwal Input Manual Saja',
        keduanya: 'Keduanya (Input Manual & Otomatis)'
    };
    const count = RESET_JADWAL_COUNTS[selectedResetScope] ?? 0;

    if (msgEl) {
        msgEl.innerHTML = `Apakah Anda yakin ingin mereset <strong>${labels[selectedResetScope]}</strong> (<strong>${count} jadwal</strong>)?<br><span style="font-size:12.5px; color:#dc2626;">Jadwal aktif yang direset tidak dapat dikembalikan kecuali sebelumnya sudah disimpan ke Riwayat Jadwal.</span>`;
    }

    if (stepChoose) stepChoose.style.display = 'none';
    if (stepVerify) stepVerify.style.display = 'block';
}

function backToResetChoiceStep() {
    const stepChoose = document.getElementById('resetStepChoose');
    const stepVerify = document.getElementById('resetStepVerify');
    if (stepChoose) stepChoose.style.display = 'block';
    if (stepVerify) stepVerify.style.display = 'none';
}

function submitResetJadwalConfirmed() {
    const form = document.getElementById('formResetJadwalModal');
    const hiddenInput = document.getElementById('resetScopeHiddenInput');
    if (hiddenInput) hiddenInput.value = selectedResetScope;
    if (form) form.submit();
}
</script>
