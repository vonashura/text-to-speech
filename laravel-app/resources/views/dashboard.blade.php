<x-app-layout title="Panel de control">

    {{-- ── Header action: toggle bot ── --}}
    <x-slot name="headerActions">
        <button id="bot-toggle-btn" onclick="toggleBot()"
            class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition-all" style="{{ ($settings?->is_active)
    ? 'background:rgba(16,185,129,0.1);color:#10b981;border:1px solid rgba(16,185,129,0.25);'
    : 'background:rgba(86,96,128,0.08);color:var(--muted);border:1px solid var(--border);' }}">
            <span class="ms" id="bot-toggle-icon" style="font-size:18px;">
                {{ ($settings?->is_active) ? 'wifi_tethering' : 'wifi_tethering_off' }}
            </span>
            <span id="bot-toggle-label">{{ ($settings?->is_active) ? 'Bot activo' : 'Bot inactivo' }}</span>
        </button>
    </x-slot>

    {{-- ══════════════════════════════════════ STATS GRID ══════════════════════════════════ --}}
    @php
        $isPro = auth()->user()->isPro();
        $dailyLimit = \App\Models\User::FREE_DAILY_LIMIT;
        $dailyPct = $isPro ? 0 : min(100, round(($todayTotal / $dailyLimit) * 100));
        $freeUsers = max(1, $dailyLimit); // avoid div/0
    @endphp

    <div class="grid gap-4 mb-5" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));">

        {{-- Mensajes hoy --}}
        <div class="flex items-center gap-4 p-5 rounded-2xl"
            style="background:var(--surface);border:1px solid var(--border);">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                style="background:rgba(124,58,237,0.12);">
                <span class="ms" style="color:var(--accent);font-size:24px;">chat_bubble</span>
            </div>
            <div class="flex-1">
                <p class="text-xs font-medium" style="color:var(--muted);">Mensajes hoy</p>
                <p class="text-3xl font-black">{{ number_format($todayTotal) }}</p>
            </div>
            @if(!$isPro)
                <div style="position:relative;width:40px;height:40px;">
                    <svg width="40" height="40" viewBox="0 0 40 40">
                        <circle cx="20" cy="20" r="16" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="3" />
                        <circle cx="20" cy="20" r="16" fill="none" stroke="#7c3aed" stroke-width="3" stroke-linecap="round"
                            stroke-dasharray="100.53" stroke-dashoffset="{{ 100.53 - (100.53 * $dailyPct / 100) }}"
                            transform="rotate(-90 20 20)" style="transition:stroke-dashoffset .6s ease" />
                    </svg>
                    <span
                        style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:10px;font-weight:700;color:var(--accent);">{{ $dailyPct }}%</span>
                </div>
            @else
                <span class="ms" style="color:#fbbf24;font-size:28px;">all_inclusive</span>
            @endif
        </div>

        {{-- Procesados hoy --}}
        <div class="flex items-center gap-4 p-5 rounded-2xl"
            style="background:var(--surface);border:1px solid var(--border);">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                style="background:rgba(16,185,129,0.1);">
                <span class="ms" style="color:#10b981;font-size:24px;">done_all</span>
            </div>
            <div>
                <p class="text-xs font-medium" style="color:var(--muted);">Procesados hoy</p>
                <p class="text-3xl font-black">{{ number_format($todayProcessed) }}</p>
            </div>
        </div>

        {{-- Estado del bot --}}
        <div class="flex items-center gap-4 p-5 rounded-2xl"
            style="background:var(--surface);border:1px solid var(--border);">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                style="background:{{ ($settings?->is_active) ? 'rgba(20,184,166,0.12)' : 'rgba(86,96,128,0.08)' }};">
                <span class="ms"
                    style="color:{{ ($settings?->is_active) ? '#14b8a6' : 'var(--muted)' }};font-size:24px;">record_voice_over</span>
            </div>
            <div>
                <p class="text-xs font-medium" style="color:var(--muted);">Estado del bot</p>
                <p class="text-2xl font-black"
                    style="color:{{ ($settings?->is_active) ? '#10b981' : 'var(--muted)' }};">
                    {{ ($settings?->is_active) ? 'Activo' : 'Inactivo' }}
                </p>
            </div>
        </div>

        {{-- Plan --}}
        <div class="flex items-center gap-4 p-5 rounded-2xl"
            style="background:var(--surface);border:1px solid var(--border);">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                style="background:{{ $isPro ? 'rgba(234,179,8,0.12)' : 'rgba(86,96,128,0.08)' }};">
                <span class="ms" style="color:{{ $isPro ? '#fbbf24' : 'var(--muted)' }};font-size:24px;">
                    {{ $isPro ? 'workspace_premium' : 'bolt' }}
                </span>
            </div>
            <div class="flex-1">
                <p class="text-xs font-medium" style="color:var(--muted);">Plan actual</p>
                <p class="text-2xl font-black" style="color:{{ $isPro ? '#fbbf24' : 'var(--text)' }};">
                    {{ $isPro ? 'Pro' : 'Free' }}
                </p>
            </div>
            @if(!$isPro)
                <a href="{{ route('subscription.plans') }}"
                    class="flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold text-white flex-shrink-0"
                    style="background:linear-gradient(135deg,var(--primary),#a855f7);">
                    <span class="ms" style="font-size:14px;">arrow_upward</span> Mejorar
                </a>
            @endif
        </div>
    </div>

    {{-- ── Alerta límite Free ── --}}
    @if(!$isPro && $dailyPct >= 80)
        <div class="flex items-start gap-3 px-4 py-3 rounded-xl mb-5 text-sm" style="{{ $dailyPct >= 100
            ? 'background:rgba(239,68,68,0.08);color:#fca5a5;border:1px solid rgba(239,68,68,0.2);'
            : 'background:rgba(245,158,11,0.08);color:#fcd34d;border:1px solid rgba(245,158,11,0.2);' }}">
            <span class="ms flex-shrink-0"
                style="font-size:22px;margin-top:1px;">{{ $dailyPct >= 100 ? 'block' : 'warning' }}</span>
            <div>
                @if($dailyPct >= 100)
                    <strong>Límite diario alcanzado.</strong> El bot no procesará más mensajes hasta mañana.
                @else
                    Llevas el <strong>{{ $dailyPct }}%</strong> de tu límite diario ({{ $todayTotal }}/{{ $dailyLimit }}
                    mensajes).
                @endif
            </div>
            <a href="{{ route('subscription.plans') }}" class="ml-auto font-bold whitespace-nowrap hover:opacity-80">Ir a
                Pro →</a>
        </div>
    @endif

    <div class="grid gap-5 mb-5" style="grid-template-columns:repeat(auto-fit,minmax(360px,1fr));">

        {{-- ══════════════════════════════════════ INTEGRACIONES ═════════════════════════════ --}}
        <div class="p-5 rounded-2xl" style="background:var(--surface);border:1px solid var(--border);">
            <div class="flex items-center gap-2 mb-5 pb-4" style="border-bottom:1px solid var(--border);">
                <span class="ms" style="color:var(--accent);">extension</span>
                <h2 class="font-bold text-sm">Integraciones</h2>
            </div>

            {{-- Twitch --}}
            <div class="flex items-center justify-between p-3 rounded-xl mb-3" style="background:var(--surface2);">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center"
                        style="background:rgba(145,70,255,0.15);">
                        <span class="ms" style="color:#bf94ff;font-size:18px;">live_tv</span>
                    </div>
                    <div>
                        <p class="text-sm font-semibold">Twitch</p>
                        @if($settings?->twitch_login)
                            <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full"
                                style="background:rgba(16,185,129,0.1);color:#10b981;">
                                <span class="ms" style="font-size:13px;">check_circle</span>
                                @{{ $settings->twitch_login }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full"
                                style="background:rgba(86,96,128,0.1);color:var(--muted);">
                                <span class="ms" style="font-size:13px;">link_off</span>
                                Sin conectar
                            </span>
                        @endif
                    </div>
                </div>
                @if(!$settings?->twitch_login)
                    <a href="{{ route('auth.twitch') }}"
                        class="flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold"
                        style="background:var(--primary);color:white;">
                        <span class="ms" style="font-size:14px;">link</span> Conectar
                    </a>
                @else
                    <form method="POST" action="{{ route('auth.twitch.disconnect') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold"
                            style="background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);cursor:pointer;">
                            <span class="ms" style="font-size:14px;">link_off</span> Desconectar
                        </button>
                    </form>
                @endif
            </div>

            {{-- TikTok --}}
            <div class="flex items-center justify-between p-3 rounded-xl" style="background:var(--surface2);">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center"
                        style="background:rgba(255,0,100,0.1);">
                        <span class="ms" style="color:#ff6b95;font-size:18px;">music_note</span>
                    </div>
                    <div>
                        <p class="text-sm font-semibold">TikTok Live</p>
                        @if($settings?->tiktok_unique_id)
                            <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full"
                                style="background:rgba(16,185,129,0.1);color:#10b981;">
                                <span class="ms" style="font-size:13px;">check_circle</span>
                                @{{ $settings->tiktok_unique_id }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full"
                                style="background:rgba(86,96,128,0.1);color:var(--muted);">
                                <span class="ms" style="font-size:13px;">link_off</span>
                                Sin configurar
                            </span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('settings.tts') }}"
                    class="flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold"
                    style="background:var(--surface);color:var(--muted);border:1px solid var(--border);">
                    <span class="ms" style="font-size:14px;">edit</span> Editar
                </a>
            </div>
        </div>

        {{-- ══════════════════════════════════════ OVERLAY OBS ════════════════════════════════ --}}
        <div class="p-5 rounded-2xl" style="background:var(--surface);border:1px solid var(--border);">
            <div class="flex items-center gap-2 mb-4 pb-4" style="border-bottom:1px solid var(--border);">
                <span class="ms" style="color:var(--accent);">picture_in_picture</span>
                <h2 class="font-bold text-sm">Overlay para OBS</h2>
            </div>
            <p class="text-xs mb-4" style="color:var(--muted);line-height:1.7;">
                Añade esta URL como <strong style="color:var(--text);">Browser Source</strong> en OBS Studio o
                Streamlabs.
                El fondo es transparente (chroma key).
            </p>

            @if($settings)
                <div class="flex items-center rounded-xl overflow-hidden mb-4"
                    style="background:var(--surface2);border:1px solid var(--border);">
                    <code id="overlay-url"
                        class="flex-1 text-xs px-4 py-2.5 overflow-hidden text-ellipsis whitespace-nowrap"
                        style="color:var(--accent);">
                            {{ $settings->overlayUrl() }}
                        </code>
                    <button onclick="copyUrl()" class="px-3 py-2.5 flex-shrink-0 transition-colors" id="copy-btn"
                        style="border:none;border-left:1px solid var(--border);background:none;cursor:pointer;color:var(--muted);"
                        onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--muted)'">
                        <span class="ms" id="copy-icon" style="font-size:18px;">content_copy</span>
                    </button>
                </div>

                <div class="flex items-center gap-2 text-xs mb-4" style="color:var(--muted);">
                    <span class="ms" style="font-size:16px;">monitor</span>
                    Ancho recomendado: <strong style="color:var(--text);">800px — Sin fondo</strong>
                </div>

                <button onclick="regenerateToken()"
                    class="flex items-center gap-1.5 text-xs font-semibold px-3 py-2 rounded-lg transition-colors"
                    style="background:none;border:1px solid rgba(239,68,68,0.2);color:var(--muted);cursor:pointer;"
                    onmouseover="this.style.color='#ef4444';this.style.borderColor='rgba(239,68,68,0.4)'"
                    onmouseout="this.style.color='var(--muted)';this.style.borderColor='rgba(239,68,68,0.2)'">
                    <span class="ms" style="font-size:15px;">refresh</span>
                    Regenerar URL
                </button>
            @else
                <p class="text-sm" style="color:var(--muted);">
                    <a href="{{ route('settings.tts') }}" style="color:var(--accent);">Configura tu bot</a> para obtener la
                    URL del overlay.
                </p>
            @endif
        </div>
    </div>

    {{-- ══════════════════════════════════════ ACTIVIDAD SEMANAL ══════════════════════════════ --}}
    <div class="p-5 rounded-2xl" style="background:var(--surface);border:1px solid var(--border);">
        <div class="flex items-center gap-2 mb-5 pb-4" style="border-bottom:1px solid var(--border);">
            <span class="ms" style="color:var(--accent);">bar_chart</span>
            <h2 class="font-bold text-sm">Actividad — últimos 7 días</h2>
        </div>

        @php
            $days = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
            $activityMap = $weeklyActivity->pluck('count', 'date')->toArray();
            $chartData = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = now()->subDays($i);
                $chartData[] = [
                    'label' => $days[$d->dayOfWeek],
                    'count' => $activityMap[$d->toDateString()] ?? 0,
                ];
            }
            $max = max(array_column($chartData, 'count') ?: [1]);
        @endphp

        <div class="flex items-end gap-2" style="height:130px;">
            @foreach($chartData as $day)
                @php $h = $max > 0 ? round(($day['count'] / $max) * 100) : 0; @endphp
                <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end">
                    <span class="text-xs" style="color:var(--muted);">{{ $day['count'] }}</span>
                    <div class="w-full max-w-9 rounded-t-md min-h-1"
                        style="height:{{ $h }}px;background:linear-gradient(180deg,var(--primary),#a855f7);border-radius:6px 6px 2px 2px;min-height:3px;transition:height .6s cubic-bezier(.34,1.56,.64,1);">
                    </div>
                    <span class="text-xs font-medium" style="color:var(--muted);">{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ── JavaScript del dashboard ── --}}
    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;

        async function toggleBot() {
            const btn = document.getElementById('bot-toggle-btn');
            const icon = document.getElementById('bot-toggle-icon');
            const label = document.getElementById('bot-toggle-label');

            const res = await fetch('{{ route("settings.tts.toggle") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            });
            const data = await res.json();

            if (data.is_active) {
                btn.style.cssText = 'background:rgba(16,185,129,0.1);color:#10b981;border:1px solid rgba(16,185,129,0.25);display:flex;align-items:center;gap:0.5rem;padding:.5rem 1rem;border-radius:.75rem;font-size:.875rem;font-weight:600;';
                icon.textContent = 'wifi_tethering';
                label.textContent = 'Bot activo';
            } else {
                btn.style.cssText = 'background:rgba(86,96,128,0.08);color:var(--muted);border:1px solid var(--border);display:flex;align-items:center;gap:0.5rem;padding:.5rem 1rem;border-radius:.75rem;font-size:.875rem;font-weight:600;';
                icon.textContent = 'wifi_tethering_off';
                label.textContent = 'Bot inactivo';
            }
        }

        async function copyUrl() {
            const url = document.getElementById('overlay-url').textContent.trim();
            const icon = document.getElementById('copy-icon');
            await navigator.clipboard.writeText(url);
            icon.textContent = 'check';
            setTimeout(() => { icon.textContent = 'content_copy'; }, 2000);
        }

        async function regenerateToken() {
            if (!confirm('¿Regenerar la URL del overlay? Deberás actualizarla en OBS Studio.')) return;
            const res = await fetch('{{ route("settings.overlay.regenerate") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data.overlay_url) {
                document.getElementById('overlay-url').textContent = data.overlay_url;
                alert('URL regenerada. Actualiza tu OBS Browser Source.');
            }
        }
    </script>
</x-app-layout>