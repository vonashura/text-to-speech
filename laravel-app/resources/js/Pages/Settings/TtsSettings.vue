<template>
    <AuthenticatedLayout title="Configuración TTS">
        <form @submit.prevent="save" class="settings-form">
            <div class="settings-grid">

                <!-- ═══════════════════════════════════════════════ -->
                <!-- CONFIGURACIÓN DE VOZ                            -->
                <!-- ═══════════════════════════════════════════════ -->
                <div class="card">
                    <div class="card__header">
                        <span class="material-symbols-outlined">record_voice_over</span>
                        <h2>Configuración de voz</h2>
                    </div>

                    <!-- Voz -->
                    <div class="field">
                        <label class="field__label">
                            <span class="material-symbols-outlined">person_pin</span>
                            Voz (Google Cloud TTS — es-ES)
                        </label>
                        <select v-model="form.tts_voice" class="field__select">
                            <option v-for="(label, key) in voices" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                    </div>

                    <!-- Velocidad -->
                    <div class="field">
                        <label class="field__label">
                            <span class="material-symbols-outlined">speed</span>
                            Velocidad de lectura
                        </label>
                        <div class="speed-options">
                            <label v-for="opt in speedOptions" :key="opt.value" class="speed-option">
                                <input type="radio" v-model="form.tts_speed" :value="opt.value" />
                                <span class="speed-option__btn">
                                    <span class="material-symbols-outlined">{{ opt.icon }}</span>
                                    {{ opt.label }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Volumen -->
                    <div class="field">
                        <label class="field__label">
                            <span class="material-symbols-outlined">volume_up</span>
                            Volumen — <strong>{{ Math.round(form.tts_volume * 100) }}%</strong>
                        </label>
                        <div class="volume-row">
                            <span class="material-symbols-outlined volume-icon">volume_mute</span>
                            <input
                                type="range"
                                v-model.number="form.tts_volume"
                                min="0" max="1" step="0.05"
                                class="volume-slider"
                            />
                            <span class="material-symbols-outlined volume-icon">volume_up</span>
                        </div>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- INTEGRACIONES                                   -->
                <!-- ═══════════════════════════════════════════════ -->
                <div class="card">
                    <div class="card__header">
                        <span class="material-symbols-outlined">extension</span>
                        <h2>Integraciones de plataformas</h2>
                    </div>

                    <!-- TikTok -->
                    <div class="field">
                        <label class="field__label">
                            <span class="material-symbols-outlined">music_note</span>
                            Usuario de TikTok Live
                        </label>
                        <div class="field__input-row">
                            <span class="field__prefix">@</span>
                            <input
                                type="text"
                                v-model="form.tiktok_unique_id"
                                class="field__input"
                                placeholder="tu_usuario_tiktok"
                            />
                        </div>
                        <p class="field__hint">
                            Introduce tu nombre de usuario de TikTok (sin @). El bot escuchará tu live automáticamente cuando esté activo.
                        </p>
                    </div>

                    <!-- Info Twitch -->
                    <div class="info-box">
                        <span class="material-symbols-outlined">info</span>
                        <div>
                            <p><strong>Twitch</strong> — La conexión OAuth se gestiona desde el Panel de control.
                            El bot lee el chat en tiempo real usando el protocolo IRC de Twitch.</p>
                        </div>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════ -->
                <!-- ESTADO DEL BOT                                  -->
                <!-- ═══════════════════════════════════════════════ -->
                <div class="card">
                    <div class="card__header">
                        <span class="material-symbols-outlined">smart_toy</span>
                        <h2>Estado del bot</h2>
                    </div>

                    <div class="toggle-row">
                        <div class="toggle-info">
                            <p class="toggle-info__title">Bot TTS activo</p>
                            <p class="toggle-info__desc">
                                Cuando está activo, el bot lee los mensajes del chat en tiempo real.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="form.is_active = !form.is_active"
                            class="toggle-switch"
                            :class="{ 'toggle-switch--on': form.is_active }"
                        >
                            <span class="toggle-switch__knob"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── Botón guardar ── -->
            <div class="form-actions">
                <button type="submit" class="btn-save" :disabled="saving">
                    <span class="material-symbols-outlined">{{ saving ? 'hourglass_top' : 'save' }}</span>
                    {{ saving ? 'Guardando...' : 'Guardar configuración' }}
                </button>

                <span v-if="saved" class="saved-msg">
                    <span class="material-symbols-outlined">check_circle</span>
                    Guardado correctamente
                </span>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    settings: { type: Object, default: null },
    voices:   { type: Object, default: () => ({}) },
});

const saving = ref(false);
const saved  = ref(false);

const form = reactive({
    is_active:       Boolean(Number(props.settings?.is_active ?? 0)),
    tts_volume:      props.settings?.tts_volume      ?? 1.0,
    tts_speed:       props.settings?.tts_speed       ?? 'normal',
    tts_voice:       props.settings?.tts_voice       ?? 'es-ES-Standard-A',
    tiktok_unique_id: props.settings?.tiktok_unique_id ?? '',
});

const speedOptions = [
    { value: 'slow',   label: 'Lenta',   icon: 'slow_motion_video' },
    { value: 'normal', label: 'Normal',  icon: 'play_circle' },
    { value: 'fast',   label: 'Rápida',  icon: 'fast_forward' },
];

async function save() {
    saving.value = true;
    router.patch(route('settings.tts.update'), form, {
        preserveScroll: true,
        onSuccess: () => {
            saved.value = true;
            setTimeout(() => { saved.value = false; }, 3000);
        },
        onFinish: () => { saving.value = false; },
    });
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200');

:root {
    --color-bg:        #0a0b14;
    --color-surface:   #111827;
    --color-surface-2: #1a2035;
    --color-border:    rgba(255,255,255,0.08);
    --color-primary:   #7c3aed;
    --color-accent:    #a78bfa;
    --color-text:      #f1f5f9;
    --color-muted:     #64748b;
    --color-success:   #10b981;
    --radius:          12px;
    --transition:      0.2s cubic-bezier(0.4,0,0.2,1);
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    padding: 24px;
}

.card__header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--color-border);
}
.card__header .material-symbols-outlined { color: var(--color-accent); font-size: 22px; }
.card__header h2 { font-size: 15px; font-weight: 700; }

/* ── Fields ── */
.field { margin-bottom: 20px; }
.field:last-child { margin-bottom: 0; }

.field__label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
    color: var(--color-muted);
    margin-bottom: 8px;
}
.field__label .material-symbols-outlined { font-size: 16px; }

.field__select {
    width: 100%;
    background: var(--color-surface-2);
    border: 1px solid var(--color-border);
    border-radius: 8px;
    padding: 10px 14px;
    color: var(--color-text);
    font-size: 14px;
    font-family: inherit;
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%2364748b' stroke-width='1.5' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    transition: border-color var(--transition);
}
.field__select:focus { outline: none; border-color: var(--color-primary); }

/* ── Speed options ── */
.speed-options {
    display: flex;
    gap: 8px;
}

.speed-option { flex: 1; }
.speed-option input { display: none; }

.speed-option__btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 10px 8px;
    border: 1px solid var(--color-border);
    border-radius: 10px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    color: var(--color-muted);
    transition: all var(--transition);
    background: var(--color-surface-2);
}
.speed-option__btn .material-symbols-outlined { font-size: 20px; }
.speed-option input:checked + .speed-option__btn {
    border-color: var(--color-primary);
    background: rgba(124,58,237,0.12);
    color: var(--color-accent);
}

/* ── Volume slider ── */
.volume-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.volume-icon { color: var(--color-muted); font-size: 20px; }

.volume-slider {
    flex: 1;
    -webkit-appearance: none;
    appearance: none;
    height: 4px;
    border-radius: 999px;
    background: var(--color-surface-2);
    outline: none;
    cursor: pointer;
}
.volume-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    width: 18px; height: 18px;
    border-radius: 50%;
    background: var(--color-primary);
    box-shadow: 0 0 8px var(--color-primary);
    cursor: pointer;
    transition: transform var(--transition);
}
.volume-slider::-webkit-slider-thumb:hover { transform: scale(1.2); }

/* ── Toggle switch ── */
.toggle-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.toggle-info__title { font-size: 14px; font-weight: 600; }
.toggle-info__desc { font-size: 12px; color: var(--color-muted); margin-top: 4px; line-height: 1.5; }

.toggle-switch {
    position: relative;
    width: 52px; height: 28px;
    border-radius: 999px;
    background: var(--color-surface-2);
    border: 1px solid var(--color-border);
    cursor: pointer;
    transition: all var(--transition);
    flex-shrink: 0;
}
.toggle-switch--on {
    background: var(--color-primary);
    border-color: var(--color-primary);
}

.toggle-switch__knob {
    position: absolute;
    top: 3px; left: 3px;
    width: 20px; height: 20px;
    border-radius: 50%;
    background: white;
    transition: left var(--transition);
    box-shadow: 0 2px 6px rgba(0,0,0,0.4);
}
.toggle-switch--on .toggle-switch__knob { left: 27px; }

/* ── TikTok input ── */
.field__input-row {
    display: flex;
    align-items: center;
    background: var(--color-surface-2);
    border: 1px solid var(--color-border);
    border-radius: 8px;
    overflow: hidden;
    transition: border-color var(--transition);
}
.field__input-row:focus-within { border-color: var(--color-primary); }

.field__prefix {
    padding: 10px 12px;
    color: var(--color-accent);
    font-weight: 700;
    border-right: 1px solid var(--color-border);
    font-size: 16px;
}

.field__input {
    flex: 1;
    background: none;
    border: none;
    padding: 10px 14px;
    color: var(--color-text);
    font-size: 14px;
    font-family: inherit;
    outline: none;
}
.field__input::placeholder { color: var(--color-muted); }

.field__hint { font-size: 12px; color: var(--color-muted); margin-top: 8px; line-height: 1.5; }

/* ── Info box ── */
.info-box {
    display: flex;
    gap: 12px;
    padding: 12px 14px;
    background: rgba(167,139,250,0.06);
    border: 1px solid rgba(167,139,250,0.15);
    border-radius: 10px;
    font-size: 13px;
    color: var(--color-muted);
    line-height: 1.6;
}
.info-box .material-symbols-outlined { color: var(--color-accent); font-size: 18px; flex-shrink: 0; margin-top: 1px; }
.info-box strong { color: var(--color-text); }

/* ── Actions ── */
.form-actions {
    display: flex;
    align-items: center;
    gap: 16px;
}

.btn-save {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--color-primary), #a855f7);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: opacity var(--transition);
    font-family: inherit;
    box-shadow: 0 4px 16px rgba(124,58,237,0.35);
}
.btn-save:hover:not(:disabled) { opacity: 0.9; }
.btn-save:disabled { opacity: 0.6; cursor: not-allowed; }
.btn-save .material-symbols-outlined { font-size: 18px; }

.saved-msg {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
    color: var(--color-success);
}
.saved-msg .material-symbols-outlined { font-size: 18px; }
</style>
