<x-app-layout title="Configuración TTS">

<form method="POST" action="{{ route('settings.tts.update') }}">
    @csrf @method('PATCH')

    <div class="grid gap-5 mb-6" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));">

        {{-- ══════════════════════════════════════ VOZ TTS ══════════════════════════════════════ --}}
        <div class="p-6 rounded-2xl" style="background:var(--surface);border:1px solid var(--border);">
            <div class="flex items-center gap-2 pb-4 mb-6" style="border-bottom:1px solid var(--border);">
                <span class="ms" style="color:var(--accent);">record_voice_over</span>
                <h2 class="font-bold text-sm">Configuración de voz</h2>
            </div>

            {{-- Voz --}}
            <div class="mb-5">
                <label class="flex items-center gap-1.5 text-xs font-semibold mb-2" style="color:var(--muted);">
                    <span class="ms" style="font-size:15px;">person_pin</span>
                    Voz — Google Cloud TTS (es-ES)
                </label>
                <select name="tts_voice"
                        class="w-full px-3 py-2.5 rounded-xl text-sm"
                        style="background:var(--surface2);border:1px solid var(--border);color:var(--text);font-family:inherit;cursor:pointer;appearance:none;background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%23566080' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E\");background-repeat:no-repeat;background-position:right 12px center;">
                    @foreach($voices as $key => $label)
                        <option value="{{ $key }}" {{ old('tts_voice', $settings?->tts_voice) === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Velocidad --}}
            <div class="mb-5">
                <label class="flex items-center gap-1.5 text-xs font-semibold mb-3" style="color:var(--muted);">
                    <span class="ms" style="font-size:15px;">speed</span>
                    Velocidad de lectura
                </label>
                <div class="flex gap-2">
                    @foreach(['slow'=>['Lenta','slow_motion_video'],'normal'=>['Normal','play_circle'],'fast'=>['Rápida','fast_forward']] as $val=>[$lbl,$ico])
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="tts_speed" value="{{ $val }}" class="hidden peer"
                                   {{ old('tts_speed', $settings?->tts_speed ?? 'normal') === $val ? 'checked' : '' }}>
                            <span class="flex flex-col items-center gap-1 py-2.5 px-2 rounded-xl text-xs font-semibold border transition-all peer-checked:border-purple-500 peer-checked:bg-purple-500/10 peer-checked:[color:var(--accent)]"
                                  style="border:1px solid var(--border);background:var(--surface2);color:var(--muted);">
                                <span class="ms" style="font-size:20px;">{{ $ico }}</span>
                                {{ $lbl }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Volumen --}}
            <div>
                <label class="flex items-center gap-1.5 text-xs font-semibold mb-3" style="color:var(--muted);">
                    <span class="ms" style="font-size:15px;">volume_up</span>
                    Volumen — <strong id="vol-label" style="color:var(--text);">{{ round(($settings?->tts_volume ?? 1) * 100) }}%</strong>
                </label>
                <div class="flex items-center gap-3">
                    <span class="ms" style="color:var(--muted);font-size:18px;">volume_mute</span>
                    <input type="range" name="tts_volume" id="vol-slider"
                           min="0" max="1" step="0.05"
                           value="{{ old('tts_volume', $settings?->tts_volume ?? 1.0) }}"
                           class="flex-1"
                           style="accent-color:var(--primary);"
                           oninput="document.getElementById('vol-label').textContent=Math.round(this.value*100)+'%'">
                    <span class="ms" style="color:var(--muted);font-size:18px;">volume_up</span>
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════ INTEGRACIONES ════════════════════════════════ --}}
        <div class="p-6 rounded-2xl" style="background:var(--surface);border:1px solid var(--border);">
            <div class="flex items-center gap-2 pb-4 mb-6" style="border-bottom:1px solid var(--border);">
                <span class="ms" style="color:var(--accent);">extension</span>
                <h2 class="font-bold text-sm">Integraciones</h2>
            </div>

            {{-- TikTok --}}
            <div class="mb-5">
                <label class="flex items-center gap-1.5 text-xs font-semibold mb-2" style="color:var(--muted);">
                    <span class="ms" style="font-size:15px;">music_note</span>
                    Usuario de TikTok Live
                </label>
                <div class="flex overflow-hidden rounded-xl" style="background:var(--surface2);border:1px solid var(--border);">
                    <span class="px-3 py-2.5 font-bold text-base flex-shrink-0" style="color:var(--accent);border-right:1px solid var(--border);">@</span>
                    <input type="text" name="tiktok_unique_id"
                           value="{{ old('tiktok_unique_id', $settings?->tiktok_unique_id) }}"
                           placeholder="tu_usuario_tiktok"
                           class="flex-1 px-3 py-2.5 text-sm bg-transparent outline-none"
                           style="color:var(--text);">
                </div>
                <p class="text-xs mt-2" style="color:var(--muted);">
                    Introduce tu nombre de usuario de TikTok (sin @). El bot escuchará tu live automáticamente cuando esté activo.
                </p>
            </div>

            {{-- Info Twitch --}}
            <div class="flex gap-3 p-3 rounded-xl" style="background:rgba(167,139,250,0.05);border:1px solid rgba(167,139,250,0.12);">
                <span class="ms flex-shrink-0 mt-0.5" style="color:var(--accent);font-size:18px;">info</span>
                <p class="text-xs" style="color:var(--muted);line-height:1.7;">
                    <strong style="color:var(--text);">Twitch</strong> — La conexión OAuth se gestiona desde el Panel de control.
                    El bot lee el chat en tiempo real usando el protocolo IRC de Twitch.
                </p>
            </div>
        </div>

        {{-- ══════════════════════════════════════ ESTADO DEL BOT ═══════════════════════════════ --}}
           <div class="p-6 rounded-2xl" id="bot-card"
               style="background:var(--surface);border:1px solid var(--border);">
            <div class="flex items-center gap-2 pb-4 mb-6" style="border-bottom:1px solid var(--border);">
                <span class="ms" style="color:var(--accent);">smart_toy</span>
                <h2 class="font-bold text-sm">Estado del bot</h2>
            </div>

            <div class="flex items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span
                            id="bot-status-dot"
                            class="inline-flex rounded-full h-2.5 w-2.5"
                            style="background:{{ ($settings?->is_active) ? '#10b981' : 'var(--muted)' }};opacity:{{ ($settings?->is_active) ? '1' : '0.4' }};"
                        ></span>
                        <p id="bot-status-label" class="font-bold text-sm" style="color:{{ ($settings?->is_active) ? '#10b981' : 'var(--muted)' }};">
                            {{ ($settings?->is_active) ? 'ACTIVO' : 'INACTIVO' }}
                        </p>
                    </div>
                    <p class="text-xs" style="color:var(--muted);line-height:1.6;">
                        Cuando está activo, el bot lee los mensajes del chat en tiempo real.
                    </p>
                </div>

                {{-- Toggle grande y visible --}}
                <label class="relative flex-shrink-0 cursor-pointer" style="width:64px;height:34px;" title="Activar / desactivar bot">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="peer sr-only"
                           {{ old('is_active', $settings?->is_active) ? 'checked' : '' }}
                           onchange="updateBotCard(this.checked)">

                    {{-- Track: gris apagado → verde brillante --}}
                    <span class="block w-full h-full rounded-full transition-all duration-300"
                          style="background:var(--surface2);border:2px solid var(--border);"
                          id="toggle-track"
                          data-active-style="background:#10b981;border-color:#10b981;"
                          data-inactive-style="background:var(--surface2);border:2px solid var(--border);"></span>

                    {{-- Knob --}}
                    <span class="absolute top-1 left-1 w-6 h-6 rounded-full bg-white shadow-lg transition-all duration-300 peer-checked:translate-x-7"
                          id="toggle-knob"
                          style="box-shadow:0 2px 8px rgba(0,0,0,0.5);"></span>
                </label>
            </div>
        </div>
    </div>

    {{-- ── Guardar ── --}}
    <div class="flex items-center gap-4">
        <button type="submit"
                class="flex items-center gap-2 px-6 py-3 rounded-xl text-sm font-bold text-white"
                style="background:linear-gradient(135deg,var(--primary),#a855f7);border:none;cursor:pointer;font-family:inherit;box-shadow:0 4px 16px rgba(124,58,237,0.3);">
            <span class="ms" style="font-size:18px;">save</span>
            Guardar configuración
        </button>

        @if(session('success'))
            <span class="flex items-center gap-1.5 text-sm font-semibold" style="color:var(--success);">
                <span class="ms" style="font-size:18px;">check_circle</span>
                Guardado correctamente
            </span>
        @endif
    </div>

    @if($errors->any())
        <div class="mt-4 p-3 rounded-xl text-sm" style="background:rgba(239,68,68,0.08);color:#fca5a5;border:1px solid rgba(239,68,68,0.2);">
            <ul class="space-y-1">
                @foreach($errors->all() as $error)
                    <li class="flex items-center gap-2">
                        <span class="ms" style="font-size:15px;">error</span> {{ $error }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</form>

<script>
    const track    = document.getElementById('toggle-track');
    const card     = document.getElementById('bot-card');
    const checkbox = document.querySelector('input[name="is_active"][type="checkbox"]');
    const statusDot = document.getElementById('bot-status-dot');
    const statusLabel = document.getElementById('bot-status-label');
    const knob = document.getElementById('toggle-knob');

    // Aplica el estilo correcto al track según estado
    function applyTrackStyle(active) {
        if (active) {
            track.style.cssText = track.dataset.activeStyle;
            knob.style.transform = 'translateX(28px)';
            statusDot.style.background = '#10b981';
            statusDot.style.opacity = '1';
            statusLabel.style.color = '#10b981';
            statusLabel.textContent = 'ACTIVO';
        } else {
            track.style.cssText = track.dataset.inactiveStyle;
            knob.style.transform = 'translateX(0)';
            statusDot.style.background = 'var(--muted)';
            statusDot.style.opacity = '0.4';
            statusLabel.style.color = 'var(--muted)';
            statusLabel.textContent = 'INACTIVO';
        }
    }

    // Estado inicial (refleja lo que renderizó el servidor)
    applyTrackStyle(checkbox.checked);

    // Función llamada al cambiar el toggle
    function updateBotCard(checked) {
        applyTrackStyle(checked);
    }
</script>

</x-app-layout>
