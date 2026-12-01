@if(Auth::check() && Auth::user()->role === \App\Enums\UserRole::ADMIN)
    @php
        $switcherType = $type ?? 'prodi';
        $switcherCurrentId = (int) ($currentId ?? 0);
        $switcherItems = $switcherType === 'jurusan'
            ? \App\Models\Jurusan::where('status', 'ACTIVE')->orderBy('nama')->get()
            : \App\Models\Prodi::where('status', 'ACTIVE')->orderBy('nama')->get();
        $paramName = $switcherType === 'jurusan' ? 'jurusan_id' : 'prodi_id';
        $labelText = $switcherType === 'jurusan'
            ? 'Mode Admin — Jurusan Aktif:'
            : 'Mode Admin — Program Studi Aktif:';
    @endphp

    @if($switcherItems->isNotEmpty())
        <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:10px 16px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <span style="font-size:13px; font-weight:700; color:#1e40af;">{{ $labelText }}</span>
            <form method="GET" action="{{ url()->current() }}" style="display:inline-flex; align-items:center; gap:8px; margin:0;">
                @foreach(request()->except($paramName) as $k => $v)
                    @if(is_scalar($v))
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <select name="{{ $paramName }}" onchange="if (window.location.hash) { this.form.action = this.form.action.split('#')[0] + window.location.hash; } this.form.submit()" style="padding:7px 12px; border:1px solid #93c5fd; border-radius:6px; font-size:13px; font-weight:600; color:#0f172a; background:#ffffff; cursor:pointer;">
                    @foreach($switcherItems as $item)
                        <option value="{{ $item->id }}" {{ $switcherCurrentId === (int) $item->id ? 'selected' : '' }}>
                            {{ $item->nama }} ({{ $item->kode }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif
@endif
