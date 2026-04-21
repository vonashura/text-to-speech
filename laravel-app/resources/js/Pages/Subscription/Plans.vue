<template>
    <AuthenticatedLayout title="Planes y precios">
        <div class="plans-hero">
            <h1>Elige tu plan</h1>
            <p>Escucha los mensajes de tu chat en directo, con la voz perfecta.</p>
        </div>

        <div class="plans-grid">
            <!-- ── Plan Free ── -->
            <div class="plan-card">
                <div class="plan-card__header">
                    <div class="plan-badge plan-badge--free">
                        <span class="material-symbols-outlined">bolt</span>
                        Free
                    </div>
                    <div class="plan-price">
                        <span class="plan-price__amount">0€</span>
                        <span class="plan-price__period">/mes</span>
                    </div>
                    <p class="plan-desc">Perfecto para empezar a streamear con TTS.</p>
                </div>

                <ul class="plan-features">
                    <li v-for="feat in freeFeatures" :key="feat.text" class="plan-feature">
                        <span class="material-symbols-outlined" :class="feat.included ? 'icon--yes' : 'icon--no'">
                            {{ feat.included ? 'check_circle' : 'cancel' }}
                        </span>
                        {{ feat.text }}
                    </li>
                </ul>

                <div class="plan-cta">
                    <div v-if="!isPro" class="current-plan-badge">
                        <span class="material-symbols-outlined">check</span>
                        Plan actual
                    </div>
                    <button v-else @click="cancelSubscription" class="btn btn--ghost">
                        Cancelar Plan Pro
                    </button>
                </div>
            </div>

            <!-- ── Plan Pro ── -->
            <div class="plan-card plan-card--pro">
                <div class="plan-card__glow"></div>

                <div class="plan-card__header">
                    <div class="plan-badge plan-badge--pro">
                        <span class="material-symbols-outlined">workspace_premium</span>
                        Pro
                    </div>
                    <div class="plan-price">
                        <span class="plan-price__amount">9,99€</span>
                        <span class="plan-price__period">/mes</span>
                    </div>
                    <p class="plan-desc">Para streamers en serio. Sin límites, sin paradas.</p>
                </div>

                <ul class="plan-features">
                    <li v-for="feat in proFeatures" :key="feat.text" class="plan-feature">
                        <span class="material-symbols-outlined icon--yes">check_circle</span>
                        {{ feat.text }}
                    </li>
                </ul>

                <div class="plan-cta">
                    <div v-if="isPro" class="current-plan-badge current-plan-badge--pro">
                        <span class="material-symbols-outlined">workspace_premium</span>
                        Plan actual
                    </div>
                    <template v-else>
                        <form @submit.prevent="checkout">
                            <button type="submit" class="btn btn--pro" :disabled="processing">
                                <span class="material-symbols-outlined">rocket_launch</span>
                                {{ processing ? 'Redirigiendo...' : 'Suscribirse a Pro' }}
                            </button>
                        </form>
                    </template>
                </div>

                <div v-if="isPro" class="billing-link">
                    <a :href="route('subscription.billing')" class="link-subtle">
                        <span class="material-symbols-outlined">receipt_long</span>
                        Gestionar facturación
                    </a>
                </div>
            </div>
        </div>

        <!-- ── FAQ ── -->
        <div class="faq">
            <h2>Preguntas frecuentes</h2>
            <div class="faq-grid">
                <div v-for="item in faqItems" :key="item.q" class="faq-item" @click="item.open = !item.open">
                    <div class="faq-item__question">
                        {{ item.q }}
                        <span class="material-symbols-outlined">{{ item.open ? 'expand_less' : 'expand_more' }}</span>
                    </div>
                    <div v-if="item.open" class="faq-item__answer">{{ item.a }}</div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    isPro:          { type: Boolean, default: false },
    onGracePeriod:  { type: Boolean, default: false },
    stripePriceId:  { type: String,  default: '' },
});

const processing = ref(false);

function checkout() {
    processing.value = true;
    router.post(route('subscription.checkout'), {}, {
        onFinish: () => { processing.value = false; },
    });
}

function cancelSubscription() {
    if (confirm('¿Seguro que quieres cancelar tu suscripción Pro? Seguirás con acceso hasta el final del período actual.')) {
        router.post(route('subscription.cancel'));
    }
}

const freeFeatures = [
    { text: '50 mensajes TTS al día', included: true },
    { text: 'Integración con Twitch', included: true },
    { text: 'Integración con TikTok Live', included: true },
    { text: 'Overlay para OBS', included: true },
    { text: 'Mensajes ilimitados', included: false },
    { text: 'Soporte prioritario', included: false },
];

const proFeatures = [
    { text: 'Mensajes TTS ilimitados' },
    { text: 'Integración con Twitch' },
    { text: 'Integración con TikTok Live' },
    { text: 'Overlay premium para OBS' },
    { text: 'Soporte prioritario' },
    { text: 'Acceso a nuevas voces avant-première' },
];

const faqItems = reactive([
    { q: '¿Puedo cancelar cuando quiera?', a: 'Sí, puedes cancelar tu suscripción Pro en cualquier momento. Seguirás con acceso hasta el final del período de facturación actual.', open: false },
    { q: '¿Qué pasa si alcanzo el límite Free?', a: 'Cuando tu bot alcanza los 50 mensajes diarios, simplemente deja de procesar nuevos mensajes hasta el día siguiente. Se reinicia automáticamente cada día.', open: false },
    { q: '¿Cómo funciona el overlay de OBS?', a: 'Recibirás una URL única. Añádela como "Browser Source" en OBS Studio o Streamlabs con un tamaño de 800x600. El fondo es transparente (chroma key).', open: false },
    { q: '¿Qué plataformas están soportadas?', a: 'Actualmente soportamos Twitch (mediante OAuth) y TikTok Live (mediante tu nombre de usuario). Ambos funcionan simultáneamente.', open: false },
]);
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

.plans-hero {
    text-align: center;
    margin-bottom: 40px;
}
.plans-hero h1 {
    font-size: 32px;
    font-weight: 800;
    background: linear-gradient(135deg, #e2d9ff, #a78bfa);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 8px;
}
.plans-hero p { font-size: 16px; color: var(--color-muted); }

.plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 24px;
    max-width: 800px;
    margin: 0 auto 48px;
}

/* ── Plan cards ── */
.plan-card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: 20px;
    padding: 28px;
    position: relative;
    overflow: hidden;
    transition: transform var(--transition), box-shadow var(--transition);
}
.plan-card:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(0,0,0,0.4); }

.plan-card--pro {
    border-color: rgba(124,58,237,0.5);
    background: linear-gradient(135deg, rgba(124,58,237,0.08) 0%, rgba(17,24,39,1) 60%);
}

.plan-card__glow {
    position: absolute;
    top: -50px; right: -50px;
    width: 200px; height: 200px;
    background: radial-gradient(circle, rgba(124,58,237,0.25) 0%, transparent 70%);
    pointer-events: none;
}

.plan-card__header { margin-bottom: 24px; }

.plan-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.05em;
    margin-bottom: 16px;
}
.plan-badge .material-symbols-outlined { font-size: 16px; }
.plan-badge--free {
    background: rgba(100,116,139,0.15);
    color: var(--color-muted);
    border: 1px solid var(--color-border);
}
.plan-badge--pro {
    background: rgba(234,179,8,0.15);
    color: #fbbf24;
    border: 1px solid rgba(234,179,8,0.3);
}

.plan-price {
    display: flex;
    align-items: baseline;
    gap: 4px;
    margin-bottom: 8px;
}
.plan-price__amount { font-size: 40px; font-weight: 900; }
.plan-price__period { font-size: 14px; color: var(--color-muted); }

.plan-desc { font-size: 13px; color: var(--color-muted); line-height: 1.6; }

/* ── Features ── */
.plan-features { list-style: none; margin-bottom: 28px; display: flex; flex-direction: column; gap: 10px; }

.plan-feature {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
}
.plan-feature .material-symbols-outlined { font-size: 18px; flex-shrink: 0; }
.icon--yes { color: var(--color-success); }
.icon--no  { color: var(--color-muted); opacity: 0.5; }

/* ── CTA ── */
.plan-cta { margin-bottom: 12px; }

.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    font-family: inherit;
    transition: all var(--transition);
    width: 100%;
    justify-content: center;
}
.btn .material-symbols-outlined { font-size: 18px; }

.btn--pro {
    background: linear-gradient(135deg, var(--color-primary), #a855f7);
    color: white;
    box-shadow: 0 4px 20px rgba(124,58,237,0.4);
}
.btn--pro:hover:not(:disabled) { opacity: 0.9; transform: translateY(-1px); }
.btn--pro:disabled { opacity: 0.6; cursor: not-allowed; }

.btn--ghost {
    background: var(--color-surface-2);
    color: var(--color-muted);
    border: 1px solid var(--color-border);
}
.btn--ghost:hover { color: var(--color-text); border-color: var(--color-accent); }

.current-plan-badge {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    background: rgba(100,116,139,0.1);
    color: var(--color-muted);
    border: 1px solid var(--color-border);
}
.current-plan-badge--pro {
    background: rgba(124,58,237,0.12);
    color: var(--color-accent);
    border-color: rgba(124,58,237,0.3);
}
.current-plan-badge .material-symbols-outlined { font-size: 18px; }

.billing-link { margin-top: 12px; text-align: center; }

.link-subtle {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 13px;
    color: var(--color-muted);
    text-decoration: none;
    transition: color var(--transition);
}
.link-subtle:hover { color: var(--color-accent); }
.link-subtle .material-symbols-outlined { font-size: 16px; }

/* ── FAQ ── */
.faq { max-width: 700px; margin: 0 auto; }
.faq h2 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    text-align: center;
}

.faq-grid { display: flex; flex-direction: column; gap: 8px; }

.faq-item {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    padding: 16px 20px;
    cursor: pointer;
    transition: border-color var(--transition);
}
.faq-item:hover { border-color: rgba(167,139,250,0.3); }

.faq-item__question {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 14px;
    font-weight: 600;
    gap: 12px;
}
.faq-item__question .material-symbols-outlined { color: var(--color-muted); font-size: 20px; flex-shrink: 0; }

.faq-item__answer {
    margin-top: 10px;
    font-size: 13px;
    color: var(--color-muted);
    line-height: 1.7;
}
</style>
