<template>
    <AuthenticatedLayout title="Panel de Administración">
        <!-- ── Stats globales de la plataforma ── -->
        <div class="stats-grid">
            <div class="stat-card" v-for="stat in statCards" :key="stat.label">
                <div class="stat-card__icon" :class="stat.iconClass">
                    <span class="material-symbols-outlined">{{ stat.icon }}</span>
                </div>
                <div>
                    <p class="stat-label">{{ stat.label }}</p>
                    <p class="stat-value">{{ stat.value.toLocaleString('es-ES') }}</p>
                </div>
            </div>
        </div>

        <!-- ── Gráfico mensual ── -->
        <div class="card" style="margin-bottom:20px">
            <div class="card__header">
                <span class="material-symbols-outlined">stacked_bar_chart</span>
                <h2>Mensajes procesados — últimos 30 días</h2>
            </div>
            <div class="chart-container">
                <div
                    v-for="(day, i) in monthlyActivity"
                    :key="i"
                    class="chart-col"
                >
                    <span class="chart-count">{{ day.count }}</span>
                    <div class="chart-bar" :style="{ height: barHeight(day.count) + 'px' }" :title="`${day.date}: ${day.count}`"></div>
                    <span class="chart-lbl">{{ shortDate(day.date) }}</span>
                </div>
            </div>
        </div>

        <!-- ── Acceso rápido ── -->
        <div class="quick-links">
            <Link :href="route('admin.users')" class="quick-link">
                <span class="material-symbols-outlined">manage_accounts</span>
                <p>Gestionar usuarios</p>
                <span class="material-symbols-outlined arrow">arrow_forward</span>
            </Link>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    stats:           { type: Object, default: () => ({}) },
    monthlyActivity: { type: Array,  default: () => [] },
});

const statCards = computed(() => [
    { label: 'Usuarios totales',    value: props.stats.totalUsers,    icon: 'group',             iconClass: 'icon--blue'   },
    { label: 'Usuarios Pro',        value: props.stats.proUsers,      icon: 'workspace_premium', iconClass: 'icon--gold'   },
    { label: 'Usuarios Free',       value: props.stats.freeUsers,     icon: 'bolt',              iconClass: 'icon--gray'   },
    { label: 'Mensajes totales',    value: props.stats.totalMessages, icon: 'chat_bubble',       iconClass: 'icon--purple' },
    { label: 'Mensajes hoy',        value: props.stats.todayMessages, icon: 'today',             iconClass: 'icon--teal'   },
]);

const maxCount = computed(() => Math.max(...props.monthlyActivity.map(d => d.count), 1));
const barHeight = (count) => Math.round((count / maxCount.value) * 80);

function shortDate(dateStr) {
    const d = new Date(dateStr);
    return `${d.getDate()}/${d.getMonth() + 1}`;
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
    --radius:          12px;
    --transition:      0.2s cubic-bezier(0.4,0,0.2,1);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
    gap: 14px;
}

.stat-card__icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.stat-card__icon .material-symbols-outlined { font-size: 22px; }
.icon--purple { background: rgba(124,58,237,0.15); }
.icon--purple .material-symbols-outlined { color: var(--color-accent); }
.icon--blue   { background: rgba(59,130,246,0.15); }
.icon--blue   .material-symbols-outlined { color: #60a5fa; }
.icon--gold   { background: rgba(234,179,8,0.15); }
.icon--gold   .material-symbols-outlined { color: #fbbf24; }
.icon--gray   { background: rgba(100,116,139,0.1); }
.icon--gray   .material-symbols-outlined { color: var(--color-muted); }
.icon--teal   { background: rgba(20,184,166,0.15); }
.icon--teal   .material-symbols-outlined { color: #14b8a6; }

.stat-label { font-size: 12px; color: var(--color-muted); font-weight: 500; }
.stat-value { font-size: 24px; font-weight: 800; }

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
.card__header .material-symbols-outlined { color: var(--color-accent); font-size: 20px; }
.card__header h2 { font-size: 14px; font-weight: 700; }

.chart-container {
    display: flex;
    align-items: flex-end;
    gap: 4px;
    height: 110px;
    overflow-x: auto;
    padding-bottom: 4px;
}
.chart-col {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    flex: 1;
    min-width: 20px;
    justify-content: flex-end;
}
.chart-count { font-size: 9px; color: var(--color-muted); }
.chart-bar {
    width: 100%;
    background: linear-gradient(180deg, var(--color-primary), #a855f7);
    border-radius: 3px 3px 1px 1px;
    min-height: 3px;
}
.chart-lbl { font-size: 9px; color: var(--color-muted); }

.quick-links { display: flex; gap: 16px; flex-wrap: wrap; }

.quick-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    text-decoration: none;
    color: var(--color-text);
    font-weight: 600;
    font-size: 14px;
    transition: all var(--transition);
    flex: 1;
    min-width: 200px;
}
.quick-link:hover { border-color: var(--color-accent); }
.quick-link .material-symbols-outlined { color: var(--color-accent); font-size: 22px; }
.quick-link .arrow { color: var(--color-muted); font-size: 18px; margin-left: auto; }
</style>
