{{-- Partial: Halaman Tab Log & Diagnosa Generate Jadwal --}}
@php
    $hasReport = is_array($generateReport ?? null) && ! empty($generateReport);
    $gagalList = $generateReport['kegagalan'] ?? [];
    $dilewatiList = $generateReport['dilewati'] ?? [];
    $ringkasanAlasan = $generateReport['ringkasan_alasan'] ?? [];
    $processLogs = $generateReport['logs'] ?? [];
    $peringatanList = $generateReport['peringatan'] ?? [];
    $hasGagal = ! empty($gagalList);
    $hasDilewati = ! empty($dilewatiList);
    $hasProcessLogs = ! empty($processLogs);
    $hasPeringatan = ! empty($peringatanList);
@endphp

@if(! $hasReport)
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:36px 24px; text-align:center; color:#64748b;">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" style="margin-bottom:10px;">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
        </svg>
        <div style="font-size:15px; font-weight:700; color:#334155; margin-bottom:4px;">Belum Ada Log Generate Jadwal</div>
        <div style="font-size:13px;">Jalankan <strong>Mulai Generate Jadwal Sekarang</strong> pada halaman <strong>Penjadwalan Kuliah</strong> untuk melihat ringkasan hasil &amp; diagnosa mata kuliah yang belum ter-generate.</div>
    </div>
@else
    {{-- Ringkasan Log Generate Terakhir --}}
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:18px 20px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; box-shadow:0 2px 6px rgba(15,23,42,0.03);">
        <div>
            <h2 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#0f172a;">
                Log &amp; Diagnosa Generate — {{ $generateReport['judul_periode'] ?? '' }}
            </h2>
            <div style="font-size:12.5px; color:#64748b;">
                Terakhir dijalankan: <strong>{{ $generateReport['generated_at'] ?? '-' }}</strong>
                @if(!empty($generateReport['semesters']))
                    &bull; Semester {{ implode(', ', $generateReport['semesters']) }}
                @endif
            </div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <span style="background:#dcfce7; color:#15803d; font-size:12px; font-weight:700; padding:5px 12px; border-radius:20px;">
                Terjadwal: {{ $generateReport['total_terjadwal'] ?? 0 }}
            </span>
            <span style="background:{{ $hasGagal ? '#fee2e2' : '#f1f5f9' }}; color:{{ $hasGagal ? '#b91c1c' : '#475569' }}; font-size:12px; font-weight:700; padding:5px 12px; border-radius:20px;">
                Belum Ter-generate: {{ count($gagalList) }}
            </span>
            @if($hasDilewati)
                <span style="background:#f1f5f9; color:#475569; font-size:12px; font-weight:700; padding:5px 12px; border-radius:20px;">
                    Dilewati Otomatis: {{ count($dilewatiList) }}
                </span>
            @endif
            @if($hasProcessLogs)
                <span style="background:#eff6ff; color:#1d4ed8; font-size:12px; font-weight:700; padding:5px 12px; border-radius:20px;">
                    Catatan Proses: {{ count($processLogs) }}
                </span>
            @endif
        </div>
    </div>

    @if(! $hasGagal)
        <div id="generateSuccessLogBox" style="background:#f0fdf4; border:1px solid #86efac; border-left:4px solid #16a34a; border-radius:10px; padding:16px 18px; margin-bottom:18px; display:flex; align-items:center; gap:12px;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.4" style="flex-shrink:0;">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <div>
                <div style="font-size:14px; font-weight:700; color:#166534;">Semua Mata Kuliah Aktif Berhasil Ter-generate</div>
                <div style="font-size:12.5px; color:#15803d; margin-top:2px;">Tidak ditemukan kendala ruangan, slot waktu, maupun bentrok dosen pada proses generate terakhir.</div>
            </div>
        </div>
    @else
        <div id="generateFailureReportBox" style="background:#fffbeb; border:1px solid #fcd34d; border-left:4px solid #d97706; border-radius:10px; padding:16px 18px; margin-bottom:18px; box-shadow:0 2px 6px rgba(15,23,42,0.04);">
            <div style="display:flex; align-items:flex-start; gap:10px; margin-bottom:14px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.2" style="flex-shrink:0; margin-top:2px;">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <div>
                    <div style="font-size:14.5px; font-weight:700; color:#92400e;">
                        {{ count($gagalList) }} Mata Kuliah Belum Berhasil Ter-generate
                    </div>
                    @if(!empty($ringkasanAlasan))
                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:8px;">
                            @foreach($ringkasanAlasan as $katLabel => $katJumlah)
                                @php
                                    $katLower = strtolower($katLabel);
                                    $pillBg = '#fee2e2';
                                    $pillText = '#b91c1c';
                                    if (str_contains($katLower, 'dosen ketua') || str_contains($katLower, 'belum diatur')) {
                                        $pillBg = '#fef3c7';
                                        $pillText = '#92400e';
                                    } elseif (str_contains($katLower, 'bentrok')) {
                                        $pillBg = '#f3e8ff';
                                        $pillText = '#7e22ce';
                                    } elseif (str_contains($katLower, 'jam') || str_contains($katLower, 'slot')) {
                                        $pillBg = '#e0f2fe';
                                        $pillText = '#0369a1';
                                    }
                                @endphp
                                <span style="background:{{ $pillBg }}; color:{{ $pillText }}; font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:14px;">
                                    {{ $katLabel }}: {{ $katJumlah }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div style="overflow-x:auto; background:#fff; border:1px solid #fde68a; border-radius:8px;">
                <table style="width:100%; border-collapse:collapse; font-size:12.5px;">
                    <thead>
                        <tr style="background:#fef3c7; color:#78350f; text-align:left;">
                            <th style="padding:9px 12px; font-weight:700; width:72px;">Smt</th>
                            <th style="padding:9px 12px; font-weight:700; min-width:210px;">Mata Kuliah</th>
                            <th style="padding:9px 12px; font-weight:700; width:195px;">Penyebab Utama</th>
                            <th style="padding:9px 12px; font-weight:700;">Detail Alasan &amp; Saran Perbaikan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($gagalList as $item)
                            @php
                                $kat = $item['kategori_alasan'] ?? 'Gagal Terjadwal';
                                $katL = strtolower($kat);
                                $badgeBg = '#fee2e2';
                                $badgeColor = '#b91c1c';
                                if (str_contains($katL, 'dosen ketua') || str_contains($katL, 'belum diatur')) {
                                    $badgeBg = '#ffedd5';
                                    $badgeColor = '#c2410c';
                                } elseif (str_contains($katL, 'bentrok')) {
                                    $badgeBg = '#f3e8ff';
                                    $badgeColor = '#7e22ce';
                                } elseif (str_contains($katL, 'jam') || str_contains($katL, 'slot')) {
                                    $badgeBg = '#e0f2fe';
                                    $badgeColor = '#0369a1';
                                }
                                $kodeClean = preg_replace('/-[A-Za-z0-9]+$/', '', (string) ($item['kode_mk'] ?? '-'));
                            @endphp
                            <tr style="border-top:1px solid #f1f5f9;">
                                <td style="padding:10px 12px; vertical-align:top; font-weight:700; color:#334155;">
                                    Smt {{ $item['semester'] ?? '-' }}
                                </td>
                                <td style="padding:10px 12px; vertical-align:top;">
                                    <div style="font-weight:700; color:#0f172a;">{{ $item['nama_mk'] ?? '-' }}</div>
                                    <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                                        {{ $kodeClean }}
                                        @if(!empty($item['kelas'])) &bull; Kelas {{ $item['kelas'] }} @endif
                                        @if(!empty($item['sks'])) &bull; {{ $item['sks'] }} SKS @endif
                                        @if(!empty($item['tipe'])) &bull; {{ $item['tipe'] }} @endif
                                    </div>
                                </td>
                                <td style="padding:10px 12px; vertical-align:top;">
                                    <span style="display:inline-block; background:{{ $badgeBg }}; color:{{ $badgeColor }}; font-size:11.5px; font-weight:700; padding:3px 9px; border-radius:6px;">
                                        {{ $kat }}
                                    </span>
                                </td>
                                <td style="padding:10px 12px; vertical-align:top; color:#334155; line-height:1.45;">
                                    <div>{{ $item['alasan'] ?? '-' }}</div>
                                    @if(!empty($item['rekomendasi']))
                                        <div style="font-size:11.5px; color:#15803d; margin-top:4px; font-weight:600;">
                                            Saran: {{ $item['rekomendasi'] }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($hasPeringatan)
        <div id="generateWarningLogBox" style="background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #f59e0b; border-radius:10px; padding:14px 16px; margin-bottom:18px;">
            <div style="font-size:13px; font-weight:700; color:#92400e; margin-bottom:8px;">
                Peringatan Penjadwalan ({{ count($peringatanList) }})
            </div>
            <ul style="margin:0; padding-left:18px; font-size:12.5px; color:#78350f; line-height:1.55;">
                @foreach($peringatanList as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($hasProcessLogs)
        <div id="generateProcessLogBox" style="background:#0f172a; border:1px solid #1e293b; border-radius:10px; padding:14px 16px; margin-bottom:18px; box-shadow:0 2px 6px rgba(15,23,42,0.08);">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                <div style="font-size:13px; font-weight:700; color:#f8fafc;">
                    Log Proses Generate ({{ count($processLogs) }} baris)
                </div>
                <span style="font-size:11px; color:#94a3b8;">Urutan eksekusi scheduler</span>
            </div>
            <div style="max-height:360px; overflow-y:auto; font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size:12px; line-height:1.6;">
                @foreach($processLogs as $logLine)
                    @php
                        $logColor = '#cbd5e1';
                        if (str_contains($logLine, 'GAGAL')) {
                            $logColor = '#fca5a5';
                        } elseif (str_contains($logLine, 'OPTIMASI')) {
                            $logColor = '#93c5fd';
                        } elseif (str_contains($logLine, 'OK ')) {
                            $logColor = '#86efac';
                        } elseif (str_contains($logLine, 'INFO')) {
                            $logColor = '#fde68a';
                        }
                    @endphp
                    <div style="color:{{ $logColor }}; padding:2px 0; border-bottom:1px solid rgba(148,163,184,0.12); word-break:break-word;">
                        {{ $logLine }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($hasDilewati)
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px;">
            <div style="font-size:13px; font-weight:700; color:#334155; margin-bottom:10px;">
                {{ count($dilewatiList) }} Mata Kuliah Dilewati Otomatis (Skripsi / KP / KKN / PPS / Kelas Ulang / Belum Ditawarkan)
            </div>
            <div style="display:flex; flex-direction:column; gap:6px; font-size:12px; color:#475569;">
                @foreach($dilewatiList as $skip)
                    <div style="padding:7px 10px; background:#f8fafc; border-radius:6px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                        <span>
                            <strong>Smt {{ $skip['semester'] ?? '-' }}</strong> &middot;
                            <strong>{{ $skip['nama_mk'] ?? '-' }}</strong>
                            ({{ preg_replace('/-[A-Za-z0-9]+$/', '', (string) ($skip['kode_mk'] ?? '-')) }}@if(!empty($skip['kelas'])), Kelas {{ $skip['kelas'] }}@endif)
                        </span>
                        <span style="background:#e2e8f0; color:#334155; padding:2px 8px; border-radius:10px; font-weight:600; font-size:11px;">
                            {{ $skip['alasan'] ?? 'Dikecualikan otomatis' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endif
