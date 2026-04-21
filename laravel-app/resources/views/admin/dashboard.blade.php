<x-app-layout title="Panel de Administración">

    {{-- ── Stats ── --}}
    <div class="grid gap-4 mb-5" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
        @foreach([
            ['group',             'Usuarios totales',  $totalUsers,    'rgba(59,130,246,0.12)',  '#60a5fa'],
            ['workspace_premium', 'Usuarios Pro',      $proUsers,      'rgba(234,179,8,0.10)',   '#fbbf24'],
            ['bolt',              'Usuarios Free',     $totalUsers - $proUsers, 'rgba(86,96,128,0.08)', 'var(--muted)'],
            ['chat_bubble',       'Mensajes totales',  $totalMessages, 'rgba(124,58,237,0.12)',  'var(--accent)'],
            ['today',             'Mensajes hoy',      $todayMessages, 'rgba(20,184,166,0.10)',  '#14b8a6'],
        ] as [$icon, $label, $val, $bg, $col])
            <div class="flex items-center gap-4 p-5 rounded-2xl" style="background:var(--surface);border:1px solid var(--border);">
                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background:{{ $bg }};">
                    <span class="ms" style="color:{{ $col }};font-size:22px;">{{ $icon }}</span>
                </div>
                <div>
                    <p class="text-xs font-medium" style="color:var(--muted);">{{ $label }}</p>
                    <p class="text-2xl font-black">{{ number_format($val) }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Gráfico mensual ── --}}
    <div class="p-5 rounded-2xl mb-5" style="background:var(--surface);border:1px solid var(--border);">
        <div class="flex items-center gap-2 pb-4 mb-5" style="border-bottom:1px solid var(--border);">
            <span class="ms" style="color:var(--accent);">stacked_bar_chart</span>
            <h2 class="font-bold text-sm">Mensajes procesados — últimos 30 días</h2>
        </div>
        @php
            $maxM = max($monthlyActivity->pluck('count')->toArray() ?: [1]);
        @endphp
        <div class="flex items-end gap-1 overflow-x-auto" style="height:110px;">
            @foreach($monthlyActivity as $day)
                @php $h = round(($day->count / $maxM) * 80); @endphp
                <div class="flex flex-col items-center gap-1 flex-shrink-0 justify-end" style="flex:1;min-width:20px;height:100%;">
                    <span class="text-[9px]" style="color:var(--muted);">{{ $day->count }}</span>
                    <div class="w-full rounded-sm min-h-0.5"
                         style="height:{{ $h }}px;background:linear-gradient(180deg,var(--primary),#a855f7);border-radius:3px 3px 1px 1px;min-height:3px;"
                         title="{{ $day->date }}: {{ $day->count }}"></div>
                    <span class="text-[9px]" style="color:var(--muted);">{{ \Carbon\Carbon::parse($day->date)->format('d/m') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ── Quick links ── --}}
    <div class="flex gap-4 flex-wrap">
        <a href="{{ route('admin.users') }}"
           class="flex items-center gap-3 px-5 py-4 rounded-xl font-semibold text-sm transition-all flex-1"
           style="background:var(--surface);border:1px solid var(--border);color:var(--text);text-decoration:none;min-width:200px;"
           onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'">
            <span class="ms" style="color:var(--accent);font-size:22px;">manage_accounts</span>
            Gestionar usuarios
            <span class="ms ml-auto" style="color:var(--muted);font-size:18px;">arrow_forward</span>
        </a>
    </div>

</x-app-layout>
