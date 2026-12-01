{{-- MODAL IMPORT TIM DOSEN (DOSEN KETUA & ANGGOTA TERPISAH) --}}
@php
    $tdTemplateUrl = $templateUrl ?? route('fakultas.courses.tim-dosen.template');
    $tdPreviewUrl = $previewUrl ?? route('fakultas.courses.tim-dosen.preview');
    $tdImportUrl = $importUrl ?? route('fakultas.courses.tim-dosen.import');
    $tdCategoryCode = $categoryCode ?? '';
@endphp
<div class="modal-backdrop" id="modalImportTimDosen">
    <div class="modal-window" id="modalImportTimDosenWindow" style="max-width: 720px; transition: max-width 0.3s ease;">
        <div class="modal-header-blue" style="background: linear-gradient(135deg, #0f766e, #0d9488);">
            <h3>Import Tim Dosen {{ $categoryLabel }} (Ketua &amp; Anggota)</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            {{-- Langkah 1: Unduh Template Dinamis --}}
            <div style="background:#f0fdfa; border:1px solid #99f6e4; border-radius:8px; padding:14px 16px; margin-bottom:18px;">
                <div style="font-size:13px; font-weight:700; color:#115e59; margin-bottom:6px;">
                    1. Unduh Template Tim Dosen {{ $categoryLabel }}
                </div>
                <p style="font-size:12px; color:#134e4a; margin:0 0 12px 0;">
                    Template berisi kolom <strong>nama_mk</strong>, <strong>kelas</strong>, <strong>dosen_ketua</strong>, dan kolom <strong>dosen_anggota</strong> sesuai pilihan di bawah.
                    Data dosen <u>boleh dikosongkan</u> dan cukup diisi <strong>Kode Dosen</strong> yang sudah terdaftar di Data Dosen.
                </p>

                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <label for="timDosenAnggotaCount" style="font-size:12.5px; font-weight:600; color:#115e59;">
                        Jumlah Dosen Anggota:
                    </label>
                    <select id="timDosenAnggotaCount" style="padding:7px 12px; border:1px solid #5eead4; border-radius:6px; font-size:13px; font-weight:600; color:#0f172a; background:#fff;">
                        <option value="0">0 Anggota (Hanya Ketua)</option>
                        <option value="1" selected>1 Dosen Anggota</option>
                        <option value="2">2 Dosen Anggota</option>
                        <option value="3">3 Dosen Anggota</option>
                    </select>

                    <button type="button" onclick="downloadTimDosenTemplate()" style="display:inline-flex; align-items:center; gap:6px; background:#0f766e; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-size:12.5px; font-weight:600; cursor:pointer;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Unduh Template Tim Dosen (.xlsx)</span>
                    </button>
                </div>
            </div>

            {{-- Langkah 2: Upload & Pelacakan Data --}}
            <form action="{{ $tdImportUrl }}" method="POST" enctype="multipart/form-data" class="modal-form" id="formImportTimDosen">
                @csrf
                @if($tdCategoryCode !== '')
                    <input type="hidden" name="category_code" value="{{ $tdCategoryCode }}">
                @endif
                <input type="hidden" name="verified_items" id="verifiedTimDosenInput">

                <div class="modal-form-row" style="align-items:flex-start;">
                    <label for="importTimDosenFile" style="padding-top:8px;">2. Unggah File</label>
                    <div class="modal-input-container" style="flex-direction:column; align-items:flex-start; gap:6px; width:100%;">
                        <input type="file" id="importTimDosenFile" name="file" accept=".xlsx,.xls,.csv,.ods" style="width:100%;">
                        <span style="font-size:12px; color:#64748b;">
                            Sistem akan melacak <strong>Nama MK + Kelas</strong> secara otomatis dan mengisi <strong>Nama Lengkap Dosen</strong> pada tabel {{ $categoryLabel }}.
                        </span>
                    </div>
                </div>

                <div id="timDosenPreviewStatus" style="display:none; padding:12px 14px; background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; font-size:13px; margin-top:12px;"></div>

                <div id="timDosenPreviewContainer" style="display:none; margin-top:16px;">
                    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; margin-bottom:12px;">
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">Total Baris</span>
                            <div id="tdBadgeTotal" style="font-size:18px; font-weight:700; color:#1e293b;">0</div>
                        </div>
                        <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#166534; font-weight:600; text-transform:uppercase;">MK &amp; Kelas Cocok</span>
                            <div id="tdBadgeCocok" style="font-size:18px; font-weight:700; color:#15803d;">0</div>
                        </div>
                        <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px; text-align:center;">
                            <span style="font-size:11px; color:#991b1b; font-weight:600; text-transform:uppercase;">Tidak Ditemukan</span>
                            <div id="tdBadgeNotFound" style="font-size:18px; font-weight:700; color:#dc2626;">0</div>
                        </div>
                    </div>

                    <div style="max-height:280px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:12px;">
                        <table class="data-table" style="font-size:12px; margin:0; width:100%;">
                            <thead>
                                <tr style="background:#f8fafc; position:sticky; top:0; z-index:1;">
                                    <th style="padding:8px;">Nama Mata Kuliah</th>
                                    <th style="padding:8px; width:60px; text-align:center;">Kelas</th>
                                    <th style="padding:8px; width:95px; text-align:center;">Status</th>
                                    <th style="padding:8px;">Dosen Ketua</th>
                                    <th style="padding:8px;">Dosen Anggota</th>
                                </tr>
                            </thead>
                            <tbody id="timDosenPreviewBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer-buttons" style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal-cancel" onclick="closeModal('modalImportTimDosen')">Batal</button>
                    <button type="submit" class="btn-modal-submit" style="background:#0f766e; color:#fff; border:none; padding:10px 20px; border-radius:6px; font-weight:600; cursor:pointer;">Terapkan Tim Dosen</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function downloadTimDosenTemplate() {
    const countEl = document.getElementById('timDosenAnggotaCount');
    const anggotaCount = countEl ? countEl.value : '1';
    const baseUrl = '{{ $tdTemplateUrl }}';
    const sep = baseUrl.includes('?') ? '&' : '?';
    const catParam = '{{ $tdCategoryCode }}' !== '' ? 'category={{ $tdCategoryCode }}&' : '';
    const url = baseUrl + sep + catParam + 'anggota_count=' + encodeURIComponent(anggotaCount);
    window.location.href = url;
}

document.addEventListener('DOMContentLoaded', function () {
    const tdFileInput = document.getElementById('importTimDosenFile');
    const tdModalWindow = document.getElementById('modalImportTimDosenWindow');
    const tdStatus = document.getElementById('timDosenPreviewStatus');
    const tdContainer = document.getElementById('timDosenPreviewContainer');
    const tdVerifiedInput = document.getElementById('verifiedTimDosenInput');

    if (tdFileInput) {
        tdFileInput.addEventListener('change', function () {
            if (!this.files || this.files.length === 0) return;

            const formData = new FormData();
            formData.append('file', this.files[0]);
            if ('{{ $tdCategoryCode }}' !== '') {
                formData.append('category_code', '{{ $tdCategoryCode }}');
            }
            formData.append('_token', '{{ csrf_token() }}');

            if (tdStatus) {
                tdStatus.style.display = 'block';
                tdStatus.innerHTML = '<div style="color:#0369a1;"><strong>Melacak Nama MK, Kelas, dan Kode Dosen...</strong></div>';
            }
            if (tdContainer) tdContainer.style.display = 'none';

            fetch('{{ $tdPreviewUrl }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    const items = res.data.items || [];
                    const summary = res.data.summary || { total: items.length, cocok: 0, tidak_ditemukan: 0 };

                    if (tdModalWindow) tdModalWindow.style.maxWidth = '920px';
                    if (tdStatus) tdStatus.style.display = 'none';
                    if (tdContainer) tdContainer.style.display = 'block';
                    if (tdVerifiedInput) tdVerifiedInput.value = JSON.stringify(items);

                    const bTotal = document.getElementById('tdBadgeTotal');
                    const bCocok = document.getElementById('tdBadgeCocok');
                    const bNotFound = document.getElementById('tdBadgeNotFound');
                    if (bTotal) bTotal.textContent = summary.total;
                    if (bCocok) bCocok.textContent = summary.cocok;
                    if (bNotFound) bNotFound.textContent = summary.tidak_ditemukan;

                    const tbody = document.getElementById('timDosenPreviewBody');
                    if (tbody) {
                        tbody.innerHTML = '';
                        if (items.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:16px; color:#94a3b8;">Tidak ada baris data.</td></tr>';
                        } else {
                            items.forEach(item => {
                                const tr = document.createElement('tr');
                                tr.style.borderBottom = '1px solid #f1f5f9';
                                const isMatch = item.status === 'cocok';
                                const ketuaText = item.dosen_ketua_nama
                                    ? `<span style="color:#0f172a; font-weight:600;">${item.dosen_ketua_nama}</span>`
                                    : (item.dosen_ketua_raw ? `<span style="color:#dc2626;">${item.dosen_ketua_raw} (tidak ada)</span>` : '<span style="color:#94a3b8;">-</span>');

                                const anggotaParts = [1, 2, 3].map(idx => {
                                    const nm = item[`dosen_anggota_${idx}_nama`];
                                    const rw = item[`dosen_anggota_${idx}_raw`];
                                    if (nm) return `<span style="color:#0f172a;">${nm}</span>`;
                                    if (rw) return `<span style="color:#dc2626;">${rw} (tidak ada)</span>`;
                                    return null;
                                }).filter(Boolean);

                                const anggotaText = anggotaParts.length > 0 ? anggotaParts.join(', ') : '<span style="color:#94a3b8;">-</span>';

                                tr.innerHTML = `
                                    <td style="padding:8px; font-weight:600; color:#0f172a;">${item.nama_mk}</td>
                                    <td style="padding:8px; text-align:center;"><span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:#eff6ff; color:#1d4ed8;">${item.kelas}</span></td>
                                    <td style="padding:8px; text-align:center;">
                                        <span style="display:inline-block; padding:2px 8px; border-radius:10px; font-size:10.5px; font-weight:700; background:${isMatch ? '#dcfce7; color:#15803d' : '#fee2e2; color:#b91c1c'};">
                                            ${isMatch ? 'Cocok' : 'Tidak Ada'}
                                        </span>
                                    </td>
                                    <td style="padding:8px;">${ketuaText}</td>
                                    <td style="padding:8px;">${anggotaText}</td>
                                `;
                                tbody.appendChild(tr);
                            });
                        }
                    }
                } else if (tdStatus) {
                    tdStatus.innerHTML = '<div style="color:#b91c1c;">Gagal membaca pratinjau: ' + (res.message || 'Format tidak sesuai') + '</div>';
                }
            })
            .catch(() => {
                if (tdStatus) {
                    tdStatus.innerHTML = '<div style="color:#64748b;">Pratinjau otomatis tidak tersedia. Anda tetap bisa klik Terapkan Tim Dosen.</div>';
                }
            });
        });
    }
});
</script>
