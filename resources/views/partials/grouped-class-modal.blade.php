<style>
    .schedule-item-card.grouped-card {
        border-left: 3px solid #6366f1;
    }
    .schedule-item-card.grouped-card:hover {
        background: #eef2ff;
        border-color: #a5b4fc;
        border-left-color: #6366f1;
    }
    .class-compare-grid {
        display: grid;
        gap: 14px;
        max-height: 60vh;
        overflow-y: auto;
        padding: 4px 0;
    }
    .class-compare-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        transition: border-color 0.15s ease;
    }
    .class-compare-card:hover {
        border-color: #93c5fd;
    }
    .class-compare-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 6px;
    }
    .class-compare-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        font-size: 12.5px;
    }
    .class-compare-label {
        font-size: 10.5px;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .class-compare-value {
        font-weight: 700;
        color: #0f172a;
        margin-top: 1px;
    }
    .class-compare-actions {
        display: flex;
        gap: 8px;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #e2e8f0;
    }
</style>

{{-- MODAL PERBANDINGAN KELAS (MUNCUL SAAT GROUPED CARD DIKLIK) --}}
<div class="modal-backdrop" id="modalGroupedClass">
    <div class="modal-window" style="max-width:740px;">
        <div class="modal-header-blue" style="background:linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);">
            <h3 id="groupedClassTitle">Perbandingan Kelas</h3>
        </div>
        <div class="modal-body" style="padding:20px;">
            {{-- Header Info MK --}}
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span id="groupedKodeMk" style="background:#e0f2fe; color:#0369a1; font-weight:700; font-size:12px; padding:3px 10px; border-radius:6px;">-</span>
                    <span id="groupedKategori" style="background:#f3e8ff; color:#7e22ce; font-weight:700; font-size:11.5px; padding:3px 10px; border-radius:6px;">-</span>
                    <span id="groupedSksSem" style="background:#f1f5f9; color:#334155; font-weight:600; font-size:11.5px; padding:3px 10px; border-radius:6px;">-</span>
                </div>
                <span id="groupedTotalKelas" style="background:#eef2ff; color:#4f46e5; font-size:12px; font-weight:700; padding:4px 12px; border-radius:12px;">-</span>
            </div>

            {{-- Ringkasan Penjelasan Perbedaan Antar Kelas --}}
            <div id="groupedDiffSummary" style="background:#eef2ff; border:1px solid #c7d2fe; border-radius:10px; padding:12px 14px; margin-bottom:16px; font-size:12.5px; color:#1e1b4b;">
                {{-- Dynamically populated by JS --}}
            </div>

            {{-- Cards per kelas --}}
            <div class="class-compare-grid" id="groupedClassCards">
                {{-- Dynamically populated by JS --}}
            </div>

            {{-- Info kelas di hari lain (jika ada) --}}
            <div id="groupedOtherDaysNote" style="display:none; margin-top:14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px; font-size:12px; color:#475569;">
            </div>

            <div style="margin-top:18px; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                <span style="font-size:12px; color:#64748b;">Klik tombol detail pada salah satu kelas untuk melihat rincian lengkap atau tindakan lanjutan.</span>
                <button type="button" class="btn-modal-cancel" onclick="closeModal('modalGroupedClass')">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function openGroupedClassModalFromEl(el) {
    const raw = el ? el.getAttribute('data-group-payload') : null;
    if (!raw) return;
    try {
        openGroupedClassModal(JSON.parse(raw));
    } catch (e) {
        console.error('Gagal membaca data perbandingan kelas:', e);
    }
}

function openDetailJadwalModalFromEl(el) {
    const raw = el ? el.getAttribute('data-detail-payload') : null;
    if (!raw) return;
    try {
        openDetailJadwalModal(JSON.parse(raw));
    } catch (e) {
        console.error('Gagal membaca data detail jadwal:', e);
    }
}

function openGroupedClassModal(groupData) {
    document.getElementById('groupedClassTitle').textContent = `${groupData.nama_mk || 'Perbandingan Kelas'} — Hari ${groupData.hari || ''}`;
    document.getElementById('groupedKodeMk').textContent = groupData.kode_mk || '-';
    document.getElementById('groupedKategori').textContent = groupData.kategori || '-';
    document.getElementById('groupedTotalKelas').textContent = `${groupData.total_kelas || 0} Kelas Digabung`;
    document.getElementById('groupedSksSem').textContent = `${groupData.sks || '-'} SKS • Semester ${groupData.semester || '-'}`;

    const classes = (groupData.classes || []).slice().sort((a, b) => {
        const wA = String(a.jam_mulai || a.waktu || '99:99');
        const wB = String(b.jam_mulai || b.waktu || '99:99');
        return wA.localeCompare(wB);
    });
    const uniqueWaktu = [...new Set(classes.map(c => c.waktu || '-'))];
    const uniqueRuangan = [...new Set(classes.map(c => c.ruangan || '-'))];
    const uniqueDosen = [...new Set(classes.map(c => c.dosen_ketua || 'Belum diatur'))];
    const uniqueKapasitas = [...new Set(classes.map(c => String(c.kapasitas || 40)))];

    const waktuBerbeda = uniqueWaktu.length > 1;
    const ruanganBerbeda = uniqueRuangan.length > 1;
    const dosenBerbeda = uniqueDosen.length > 1;
    const kapasitasBerbeda = uniqueKapasitas.length > 1;

    const diffSummaryEl = document.getElementById('groupedDiffSummary');
    if (diffSummaryEl) {
        const badges = [];
        if (waktuBerbeda) {
            badges.push(`<li><strong>Jam Kuliah Berbeda:</strong> ${uniqueWaktu.map(w => escapeHtml(w)).join(', ')}</li>`);
        } else {
            badges.push(`<li><strong>Jam Kuliah Sama:</strong> Semua kelas berlangsung pukul ${escapeHtml(uniqueWaktu[0] || '-')}</li>`);
        }

        if (ruanganBerbeda) {
            badges.push(`<li><strong>Ruangan Berbeda:</strong> ${uniqueRuangan.map(r => escapeHtml(r)).join(', ')}</li>`);
        } else {
            badges.push(`<li><strong>Ruangan Sama:</strong> ${escapeHtml(uniqueRuangan[0] || '-')}</li>`);
        }

        if (dosenBerbeda) {
            badges.push(`<li><strong>Dosen Pengampu Berbeda:</strong> ${uniqueDosen.map(d => escapeHtml(d)).join(', ')}</li>`);
        } else {
            badges.push(`<li><strong>Dosen Ketua Sama:</strong> ${escapeHtml(uniqueDosen[0] || 'Belum diatur')}</li>`);
        }

        if (kapasitasBerbeda) {
            badges.push(`<li><strong>Kapasitas Berbeda:</strong> ${uniqueKapasitas.map(k => escapeHtml(k) + ' kursi').join(', ')}</li>`);
        }

        diffSummaryEl.innerHTML = `
            <div style="font-weight:700; color:#312e81; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                <span>Ringkasan Perbedaan Antar Kelas</span>
            </div>
            <ul style="margin:0; padding-left:18px; line-height:1.65;">
                ${badges.join('')}
            </ul>
        `;
    }

    const container = document.getElementById('groupedClassCards');
    container.innerHTML = '';

    const diffTag = (isDiff) => isDiff
        ? '<span style="background:#fef3c7; color:#b45309; font-size:10px; font-weight:700; padding:1px 6px; border-radius:6px; margin-left:4px;">Berbeda</span>'
        : '';

    classes.forEach((cls, idx) => {
        const anggota = [cls.dosen_anggota_1, cls.dosen_anggota_2, cls.dosen_anggota_3].filter(Boolean);
        const anggotaHtml = anggota.length > 0 ? escapeHtml(anggota.join(', ')) : '<span style="color:#94a3b8;">Tidak ada</span>';
        const tipeBadge = cls.is_manual
            ? '<span style="background:#e0f2fe; color:#0369a1; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Manual</span>'
            : '<span style="background:#dcfce7; color:#15803d; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">Otomatis</span>';

        const catatanBadge = (cls.catatan_count && cls.catatan_count > 0)
            ? `<span style="background:#fef3c7; color:#b45309; font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:10px;">${escapeHtml(cls.catatan_count)} Catatan</span>`
            : '';

        let detailBtnLabel = `Lihat Detail / Edit Kelas ${escapeHtml(cls.kelas || 'A')}`;
        if (cls.scope === 'prodi' && cls.prodi_id && !cls.update_url) {
            detailBtnLabel = `Lihat Detail / Evaluasi Kelas ${escapeHtml(cls.kelas || 'A')}`;
        } else if (!cls.update_url) {
            detailBtnLabel = `Lihat Detail Kelas ${escapeHtml(cls.kelas || 'A')}`;
        }

        const cardEl = document.createElement('div');
        cardEl.className = 'class-compare-card';
        cardEl.innerHTML = `
            <div class="class-compare-header">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span style="background:#2563eb; color:#fff; font-size:12px; font-weight:800; padding:3px 10px; border-radius:6px;">Kelas ${escapeHtml(cls.kelas || 'A')}</span>
                    ${tipeBadge}
                    ${catatanBadge}
                </div>
                <span style="font-size:12px; color:#64748b; font-weight:600;">${escapeHtml(cls.kapasitas || 40)} kursi ${diffTag(kapasitasBerbeda)}</span>
            </div>
            <div class="class-compare-info">
                <div>
                    <div class="class-compare-label">Waktu ${diffTag(waktuBerbeda)}</div>
                    <div class="class-compare-value">${escapeHtml(cls.hari || '-')}, ${escapeHtml(cls.waktu || '-')}</div>
                </div>
                <div>
                    <div class="class-compare-label">Ruangan ${diffTag(ruanganBerbeda)}</div>
                    <div class="class-compare-value">${escapeHtml(cls.ruangan || '-')}</div>
                </div>
                <div>
                    <div class="class-compare-label">Dosen Ketua ${diffTag(dosenBerbeda)}</div>
                    <div class="class-compare-value">${escapeHtml(cls.dosen_ketua || 'Belum diatur')}</div>
                </div>
                <div>
                    <div class="class-compare-label">Dosen Anggota</div>
                    <div class="class-compare-value">${anggotaHtml}</div>
                </div>
                ${cls.prodi_quota_summary ? `
                <div style="grid-column:span 2; margin-top:4px; padding-top:6px; border-top:1px dashed #cbd5e1;">
                    <div class="class-compare-label" style="color:#4f46e5;">Prodi Peserta &amp; Kuota</div>
                    <div class="class-compare-value" style="color:#1e1b4b; font-size:12px;">${escapeHtml(cls.prodi_quota_summary)}</div>
                </div>` : ''}
            </div>
            <div class="class-compare-actions">
                <button type="button" class="btn-grouped-class-detail" data-class-idx="${idx}"
                        style="flex:1; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:7px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                    ${detailBtnLabel}
                </button>
            </div>
        `;

        const detailBtn = cardEl.querySelector('.btn-grouped-class-detail');
        if (detailBtn) {
            detailBtn.addEventListener('click', function () {
                closeModal('modalGroupedClass');
                if (typeof openDetailJadwalModal === 'function') {
                    openDetailJadwalModal(cls);
                }
            });
        }
        container.appendChild(cardEl);
    });

    const otherDaysEl = document.getElementById('groupedOtherDaysNote');
    const otherClasses = groupData.other_day_classes || [];
    if (otherDaysEl) {
        if (otherClasses.length > 0) {
            const listStr = otherClasses
                .map(c => `<strong>Kelas ${escapeHtml(c.kelas)}</strong> (${escapeHtml(c.hari)}, ${escapeHtml(c.waktu)}, ${escapeHtml(c.ruangan)})`)
                .join(' &bull; ');
            otherDaysEl.innerHTML = `<strong>Catatan Hari Lain:</strong> Mata kuliah ini juga memiliki kelas pada hari lain di semester ini: ${listStr}`;
            otherDaysEl.style.display = 'block';
        } else {
            otherDaysEl.style.display = 'none';
            otherDaysEl.innerHTML = '';
        }
    }

    openModal('modalGroupedClass');
}
</script>
