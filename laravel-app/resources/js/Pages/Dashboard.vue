<template>
    <AuthenticatedLayout title="Panel de control" :is-pro="isPro">
        <template #header-actions>
            <!-- Toggle rápido del bot desde la cabecera -->
            <button
                @click="toggleBot"
                class="btn-toggle"
                :class="botActive ? 'btn-toggle--on' : 'btn-toggle--off'"
                :disabled="togglingBot"
            >
                <span class="material-symbols-outlined">{{ botActive ? 'wifi_tethering' : 'wifi_tethering_off' }}</span>
                <span>{{ botActive ? 'Bot activo' : 'Bot inactivo' }}</span>
            </button>
        </template>

        <!-- ══════════════════════════════════════════════════════════ -->
        <!-- ESTADÍSTICAS DEL DÍA                                      -->
        <!-- ══════════════════════════════════════════════════════════ -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--purple">
                    <span class="material-symbols-outlined">chat_bubble</span>
                </div>
                <div class="stat-card__content">
                    <p class="stat-card__label">Mensajes hoy</p>
                    <p class="stat-card__value">{{ todayTotal.toLocaleString('es-ES') }}</p>
                </div>
                <div v-if="!isPro" class="stat-card__limit">
                    <div class="progress-ring-container">
                        <svg width="40" height="40" viewBox="0 0 40 40">
                            <circle cx="20" cy="20" r="16" fill="none" stroke="rgba(255,255,255,0.07)" stroke-width="3"/>
                            <circle
                                cx="20" cy="20" r="16" fill="none"
                                stroke="#7c3aed" stroke-width="3"
                                stroke-linecap="round"
                                stroke-dasharray="100.53"
                                :stroke-dashoffset="100.53 - (100.53 * dailyProgress / 100)"
                                transform="rotate(-90 20 20)"
                                style="transition: stroke-dashoffset 0.6s ease"
                            />
                        </svg>
                        <span class="progress-ring-text">{{ dailyProgress }}%</span>
                    </div>
                </div>
                <div v-else class="stat-card__badge-pro">
                    <span class="material-symbols-outlined">all_inclusive</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card__icon stat-card__icon--green">
                    <span class="material-symbols-outlined">done_all</span>
                </div>
                <div class="stat-card__content">
                    <p class="stat-card__label">Procesados hoy</p>
                    <p class="stat-card__value">{{ todayProcessed.toLocaleString('es-ES') }}</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card__icon" :class="botActive ? 'stat-card__icon--teal' : 'stat-card__icon--gray'">
                    <span class="material-symbols-outlined">record_voice_over</span>
                </div>
                <div class="stat-card__content">
                    <p class="stat-card__label">Estado del bot</p>
                    <p class="stat-card__value" :class="botActive ? 'text-green' : 'text-muted'">
                        {{ botActive ? 'Activo' : 'Inactivo' }}
                    </p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card__icon" :class="isPro ? 'stat-card__icon--gold' : 'stat-card__icon--gray'">
                    <span class="material-symbols-outlined">{{ isPro ? 'workspace_premium' : 'bolt' }}</span>
                </div>
                <div class="stat-card__content">
                    <p class="stat-card__label">Plan actual</p>
                    <p class="stat-card__value" :class="isPro ? 'text-gold' : ''">
                        {{ isPro ? 'Pro' : 'Free' }}
                    </p>
                </div>
                <Link v-if="!isPro" :href="route('subscription.plans')" class="btn-upgrade">
                    <span class="material-symbols-outlined">arrow_upward</span>
                    Mejorar
                </Link>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════ -->
        <!-- ALERTA LÍMITE FREE                                         -->
        <!-- ══════════════════════════════════════════════════════════ -->
        <div v-if="!isPro && dailyProgress >= 80" class="limit-alert" :class="dailyProgress >= 100 ? 'limit-alert--danger' : 'limit-alert--warning'">
            <span class="material-symbols-outlined">{{ dailyProgress >= 100 ? 'block' : 'warning' }}</span>
            <div>
                <p v-if="dailyProgress >= 100">
                    <strong>Límite diario alcanzado.</strong> Tu bot TTS no procesará más mensajes hasta mañana.
                </p>
                <p v-else>
                    Llevas el <strong>{{ dailyProgress }}%</strong> de tu límite diario ({{ todayTotal }}/{{ dailyLimit }} mensajes).
                </p>
            </div>
            <Link :href="route('subscription.plans')" class="btn-upgrade-inline">
                Ir a Pro →
            </Link>
        </div>

        <div class="dashboard-grid">
            <!-- ══════════════════════════════════════════════════════ -->
            <!-- INTEGRACIONES                                          -->
            <!-- ══════════════════════════════════════════════════════ -->
            <div class="card">
                <div class="card__header">
                    <span class="material-symbols-outlined">extension</span>
                    <h2>Integraciones</h2>
                </div>

                <!-- Twitch -->
                <div class="integration-row">
                    <div class="integration-info">
                        <div class="platform-icon platform-icon--twitch">
                            <span class="material-symbols-outlined">live_tv</span>
                        </div>
                        <div>
                            <p class="integration-name">Twitch</p>
                            <p class="integration-status">
                                <span v-if="settings?.twitch_login" class="status-pill status-pill--connected">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    @{{ settings.twitch_login }}
                                </span>
                                <span v-else class="status-pill status-pill--disconnected">
                                    <span class="material-symbols-outlined">link_off</span>
                                    Sin conectar
                                </span>
                            </p>
                        </div>
                    </div>
                    <div class="integration-actions">
                        <a v-if="!settings?.twitch_login" :href="route('auth.twitch')" class="btn btn--primary btn--sm">
                            <span class="material-symbols-outlined">link</span> Conectar
                        </a>
                        <form v-else @submit.prevent="disconnectTwitch">
                            <button type="submit" class="btn btn--ghost btn--sm btn--danger">
                                <span class="material-symbols-outlined">link_off</span> Desconectar
                            </button>
                        </form>
                    </div>
                </div>

                <!-- TikTok -->
                <div class="integration-row">
                    <div class="integration-info">
                        <div class="platform-icon platform-icon--tiktok">
                            <span class="material-symbols-outlined">music_note</span>
                        </div>
                        <div>
                            <p class="integration-name">TikTok Live</p>
                            <p class="integration-status">
                                <span v-if="settings?.tiktok_unique_id" class="status-pill status-pill--connected">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    @{{ settings.tiktok_unique_id }}
                                </span>
                                <span v-else class="status-pill status-pill--disconnected">
                                    <span class="material-symbols-outlined">link_off</span>
                                    Sin configurar
                                </span>
                            </p>
                        </div>
                    </div>
                    <Link :href="route('settings.tts')" class="btn btn--ghost btn--sm">
                        <span class="material-symbols-outlined">edit</span> Editar
                    </Link>
                </div>
            </div>

            <!-- ══════════════════════════════════════════════════════ -->
            <!-- OVERLAY OBS                                            -->
            <!-- ══════════════════════════════════════════════════════ -->
            <div class="card">
                <div class="card__header">
                    <span class="material-symbols-outlined">picture_in_picture</span>
                    <h2>Overlay para OBS</h2>
                </div>
                <p class="card__desc">
                    Añade esta URL como <strong>Browser Source</strong> en OBS Studio o Streamlabs para mostrar los mensajes TTS en pantalla.
                </p>

                <div class="overlay-url-box">
                    <code class="overlay-url">{{ overlayUrl }}</code>
                    <button @click="copyOverlayUrl" class="copy-btn" :class="{ copied: urlCopied }">
                        <span class="material-symbols-outlined">{{ urlCopied ? 'check' : 'content_copy' }}</span>
                    </button>
                </div>

                <div class="overlay-settings">
                    <div class="setting-row">
                        <span class="material-symbols-outlined">monitor</span>
                        <span>Ancho recomendado</span>
                        <strong>800px — Sin fondo (chroma)</strong>
                    </div>
                </div>

                <button @click="regenerateToken" class="btn btn--ghost btn--sm btn--danger-subtle" style="margin-top:12px">
                    <span class="material-symbols-outlined">refresh</span>
                    Regenerar URL
                </button>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════════ -->
        <!-- ACTIVIDAD SEMANAL                                          -->
        <!-- ══════════════════════════════════════════════════════════ -->
        <div class="card" style="margin-top: 20px;">
            <div class="card__header">
                <span class="material-symbols-outlined">bar_chart</span>
                <h2>Actividad — últimos 7 días</h2>
            </div>
            <div class="chart-container">
                <div
                    v-for="(day, i) in chartData"
                    :key="i"
                    class="chart-bar-group"
                >
                    <div class="chart-bar-wrapper">
                        <span class="chart-count">{{ day.count }}</span>
                        <div
                            class="chart-bar"
                            :style="{ height: barHeight(day.count) + 'px' }"
                        ></div>
                    </div>
                    <span class="chart-label">{{ day.label }}</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    settings:       { type: Object,  default: null },
    overlayUrl:     { type: String,  default: '' },
    isPro:          { type: Boolean, default: false },
    dailyLimit:     { type: Number,  default: 50 },
    todayTotal:     { type: Number,  default: 0 },
    todayProcessed: { type: Number,  default: 0 },
    weeklyActivity: { type: Array,   default: () => [] },
    voices:         { type: Object,  default: () => ({}) },
});

// ── Estado del bot ──────────────────────────────────────────────────
const botActive   = ref(props.settings?.is_active ?? false);
const togglingBot = ref(false);
const urlCopied   = ref(false);
const currentOverlayUrl = ref(props.overlayUrl);

// ── Toggle del bot ──────────────────────────────────────────────────
async function toggleBot() {
    togglingBot.value = true;
    try {
        const res = await fetch(route('settings.tts.toggle'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
        });
        const data = await res.json();
        botActive.value = data.is_active;
    } finally {
        togglingBot.value = false;
    }
}

// ── Copiar URL del overlay ──────────────────────────────────────────
async function copyOverlayUrl() {
    await navigator.clipboard.writeText(currentOverlayUrl.value);
    urlCopied.value = true;
    setTimeout(() => { urlCopied.value = false; }, 2000);
}

// ── Regenerar token del overlay ─────────────────────────────────────
async function regenerateToken() {
    if (!confirm('¿Regenerar la URL del overlay? Deberás actualizarla en OBS Studio.')) return;
    const res = await fetch(route('settings.overlay.regenerate'), {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            'Accept': 'application/json',
        },
    });
    const data = await res.json();
    currentOverlayUrl.value = data.overlay_url;
}

// ── Desconectar Twitch ──────────────────────────────────────────────
function disconnectTwitch() {
    router.delete(route('auth.twitch.disconnect'));
}

// ── Progreso del límite diario ──────────────────────────────────────
const dailyProgress = computed(() => {
    if (props.isPro) return 0;
    return Math.min(100, Math.round((props.todayTotal / props.dailyLimit) * 100));
});

// ── Datos del gráfico semanal ───────────────────────────────────────
const DAYS_ES = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

const chartData = computed(() => {
    const map = {};
    props.weeklyActivity.forEach(r => { map[r.date] = r.count; });

    return Array.from({ length: 7 }, (_, i) => {
        const d = new Date();
        d.setDate(d.getDate() - (6 - i));
        const key = d.toISOString().split('T')[0];
        return {
            label: DAYS_ES[d.getDay()],
            count: map[key] ?? 0,
        };
    });
});

const maxCount = computed(() => Math.max(...chartData.value.map(d => d.count), 1));
const barHeight = (count) => Math.round((count / maxCount.value) * 100);
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200');

/* ── Design tokens (reutilizados del layout) ── */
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
    --color-error:     #ef4444;
    --radius:          12px;
    --transition:      0.2s cubic-bezier(0.4,0,0.2,1);
}

/* ── Stats grid ── */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}

.stat-card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: box-shadow var(--transition);
}

.stat-card:hover {
    box-shadow: 0 4px 24px rgba(0,0,0,0.4);
}

.stat-card__icon {
    width: 48px; height: 48px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.stat-card__icon .material-symbols-outlined { font-size: 24px; color: white; }
.stat-card__icon--purple { background: rgba(124,58,237,0.2); }
.stat-card__icon--purple .material-symbols-outlined { color: var(--color-accent); }
.stat-card__icon--green  { background: rgba(16,185,129,0.15); }
.stat-card__icon--green  .material-symbols-outlined { color: #10b981; }
.stat-card__icon--teal   { background: rgba(20,184,166,0.15); }
.stat-card__icon--teal   .material-symbols-outlined { color: #14b8a6; }
.stat-card__icon--gold   { background: rgba(234,179,8,0.15); }
.stat-card__icon--gold   .material-symbols-outlined { color: #fbbf24; }
.stat-card__icon--gray   { background: rgba(100,116,139,0.1); }
.stat-card__icon--gray   .material-symbols-outlined { color: var(--color-muted); }

.stat-card__content { flex: 1; }
.stat-card__label   { font-size: 12px; color: var(--color-muted); font-weight: 500; }
.stat-card__value   { font-size: 26px; font-weight: 800; color: var(--color-text); line-height: 1.2; }
.text-green         { color: #10b981; }
.text-gold          { color: #fbbf24; }
.text-muted         { color: var(--color-muted); }

/* ── Progreso circular ── */
.progress-ring-container {
    position: relative;
    display: grid;
    place-items: center;
}

.progress-ring-text {
    position: absolute;
    font-size: 10px;
    font-weight: 700;
    color: var(--color-accent);
}

.stat-card__badge-pro {
    color: #fbbf24;
}
.stat-card__badge-pro .material-symbols-outlined { font-size: 28px; }

/* ── Upgrade button in stat card ── */
.btn-upgrade {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 6px 12px;
    background: linear-gradient(135deg, var(--color-primary), #a855f7);
    color: white;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    transition: opacity var(--transition);
}
.btn-upgrade:hover { opacity: 0.85; }
.btn-upgrade .material-symbols-outlined { font-size: 15px; }

/* ── Limit alert ── */
.limit-alert {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    border-radius: var(--radius);
    margin-bottom: 20px;
    font-size: 14px;
}

.limit-alert--warning {
    background: rgba(245,158,11,0.1);
    border: 1px solid rgba(245,158,11,0.25);
    color: #fcd34d;
}

.limit-alert--danger {
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.3);
    color: #fca5a5;
}

.limit-alert .material-symbols-outlined { font-size: 22px; flex-shrink: 0; }

.btn-upgrade-inline {
    margin-left: auto;
    color: inherit;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    opacity: 0.9;
}
.btn-upgrade-inline:hover { opacity: 1; text-decoration: underline; }

/* ── Dashboard grid ── */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
    gap: 20px;
}

/* ── Card ── */
.card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    padding: 20px;
}

.card__header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.card__header .material-symbols-outlined { color: var(--color-accent); font-size: 22px; }
.card__header h2 { font-size: 15px; font-weight: 700; }

.card__desc {
    font-size: 13px;
    color: var(--color-muted);
    margin-bottom: 16px;
    line-height: 1.6;
}

/* ── Integrations ── */
.integration-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px;
    background: var(--color-surface-2);
    border-radius: 10px;
    margin-bottom: 10px;
}
.integration-row:last-child { margin-bottom: 0; }

.integration-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.platform-icon {
    width: 36px; height: 36px;
    border-radius: 8px;
    display: grid;
    place-items: center;
}
.platform-icon .material-symbols-outlined { font-size: 18px; }
.platform-icon--twitch { background: rgba(145,70,255,0.2); }
.platform-icon--twitch .material-symbols-outlined { color: #bf94ff; }
.platform-icon--tiktok { background: rgba(255,0,100,0.15); }
.platform-icon--tiktok .material-symbols-outlined { color: #ff6b95; }

.integration-name  { font-size: 14px; font-weight: 600; }
.integration-status { margin-top: 2px; }

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    padding: 2px 8px;
    border-radius: 999px;
}
.status-pill .material-symbols-outlined { font-size: 14px; }
.status-pill--connected {
    background: rgba(16,185,129,0.12);
    color: #10b981;
}
.status-pill--disconnected {
    background: rgba(100,116,139,0.12);
    color: var(--color-muted);
}

.integration-actions { display: flex; gap: 8px; }

/* ── Buttons ── */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    text-decoration: none;
    transition: all var(--transition);
}
.btn--sm   { padding: 5px 12px; font-size: 12px; }
.btn .material-symbols-outlined { font-size: 16px; }

.btn--primary {
    background: var(--color-primary);
    color: white;
}
.btn--primary:hover { opacity: 0.85; }

.btn--ghost {
    background: var(--color-surface-2);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}
.btn--ghost:hover { border-color: var(--color-accent); color: var(--color-accent); }

.btn--danger       { color: var(--color-error) !important; border-color: rgba(239,68,68,0.3) !important; }
.btn--danger:hover { background: rgba(239,68,68,0.1) !important; }
.btn--danger-subtle { border-color: rgba(239,68,68,0.2); color: var(--color-muted); }
.btn--danger-subtle:hover { color: var(--color-error); border-color: rgba(239,68,68,0.4); }

/* ── Bot toggle button ── */
.btn-toggle {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all var(--transition);
}
.btn-toggle .material-symbols-outlined { font-size: 18px; }
.btn-toggle--on {
    background: rgba(16,185,129,0.15);
    color: #10b981;
    border: 1px solid rgba(16,185,129,0.3);
}
.btn-toggle--on:hover { background: rgba(16,185,129,0.25); }
.btn-toggle--off {
    background: rgba(100,116,139,0.1);
    color: var(--color-muted);
    border: 1px solid var(--color-border);
}
.btn-toggle--off:hover { background: rgba(100,116,139,0.2); }
.btn-toggle:disabled { opacity: 0.6; cursor: not-allowed; }

/* ── Overlay URL ── */
.overlay-url-box {
    display: flex;
    align-items: center;
    background: var(--color-surface-2);
    border: 1px solid var(--color-border);
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 12px;
}

.overlay-url {
    flex: 1;
    padding: 10px 14px;
    font-size: 12px;
    color: var(--color-accent);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.copy-btn {
    padding: 10px 14px;
    background: none;
    border: none;
    border-left: 1px solid var(--color-border);
    cursor: pointer;
    color: var(--color-muted);
    transition: all var(--transition);
    display: flex;
}
.copy-btn:hover { color: var(--color-accent); background: rgba(167,139,250,0.05); }
.copy-btn.copied { color: var(--color-success); }
.copy-btn .material-symbols-outlined { font-size: 18px; }

.overlay-settings { display: flex; flex-direction: column; gap: 6px; }

.setting-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: var(--color-muted);
}
.setting-row .material-symbols-outlined { font-size: 16px; }
.setting-row strong { color: var(--color-text); margin-left: auto; }

/* ── Weekly chart ── */
.chart-container {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 8px;
    height: 130px;
    padding-top: 20px;
}

.chart-bar-group {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    height: 100%;
    justify-content: flex-end;
}

.chart-bar-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    justify-content: flex-end;
    flex: 1;
    width: 100%;
}

.chart-count {
    font-size: 11px;
    color: var(--color-muted);
    font-weight: 600;
}

.chart-bar {
    width: 100%;
    max-width: 36px;
    background: linear-gradient(180deg, var(--color-primary), #a855f7);
    border-radius: 6px 6px 2px 2px;
    min-height: 4px;
    transition: height 0.6s cubic-bezier(0.34,1.56,0.64,1);
}

.chart-label {
    font-size: 11px;
    color: var(--color-muted);
    font-weight: 500;
}
</style>
