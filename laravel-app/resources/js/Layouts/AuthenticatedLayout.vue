<template>
    <div class="app-shell">
        <!-- ── Barra lateral de navegación ── -->
        <aside class="sidebar" :class="{ 'sidebar--collapsed': sidebarCollapsed }">
            <!-- Logo -->
            <div class="sidebar__brand">
                <div class="brand-logo">
                    <span class="material-symbols-outlined">spatial_audio_off</span>
                </div>
                <span class="brand-name">TTS Live</span>
            </div>

            <!-- Navegación principal -->
            <nav class="sidebar__nav">
                <Link
                    v-for="item in navItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="nav-item"
                    :class="{ 'nav-item--active': isActive(item.route) }"
                >
                    <span class="material-symbols-outlined nav-item__icon">{{ item.icon }}</span>
                    <span class="nav-item__label">{{ item.label }}</span>
                    <span v-if="item.badge" class="nav-item__badge">{{ item.badge }}</span>
                </Link>
            </nav>

            <!-- Plan badge + usuario -->
            <div class="sidebar__footer">
                <div class="plan-badge" :class="isPro ? 'plan-badge--pro' : 'plan-badge--free'">
                    <span class="material-symbols-outlined">{{ isPro ? 'star' : 'bolt' }}</span>
                    <span>Plan {{ isPro ? 'Pro' : 'Free' }}</span>
                </div>

                <div class="user-info">
                    <div class="user-avatar">{{ userInitials }}</div>
                    <div class="user-details">
                        <p class="user-name">{{ $page.props.auth.user.name }}</p>
                        <p class="user-email">{{ $page.props.auth.user.email }}</p>
                    </div>
                    <button @click="logout" class="logout-btn" title="Cerrar sesión">
                        <span class="material-symbols-outlined">logout</span>
                    </button>
                </div>
            </div>
        </aside>

        <!-- ── Contenido principal ── -->
        <main class="main-content">
            <!-- Cabecera de la página -->
            <header class="page-header">
                <button class="toggle-sidebar-btn" @click="sidebarCollapsed = !sidebarCollapsed">
                    <span class="material-symbols-outlined">menu</span>
                </button>

                <div class="page-header__title">
                    <slot name="header-title">
                        <h1>{{ title }}</h1>
                    </slot>
                </div>

                <div class="page-header__actions">
                    <slot name="header-actions" />
                </div>
            </header>

            <!-- Flash messages -->
            <div v-if="$page.props.flash?.success" class="flash flash--success">
                <span class="material-symbols-outlined">check_circle</span>
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error" class="flash flash--error">
                <span class="material-symbols-outlined">error</span>
                {{ $page.props.flash.error }}
            </div>

            <!-- Contenido de la página -->
            <div class="page-body">
                <slot />
            </div>
        </main>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    title: { type: String, default: 'Panel de control' },
    isPro: { type: Boolean, default: false },
});

const sidebarCollapsed = ref(false);
const page = usePage();

const userInitials = computed(() => {
    const name = page.props.auth?.user?.name || 'U';
    return name.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();
});

const navItems = computed(() => {
    const items = [
        { route: 'dashboard',    icon: 'dashboard',        label: 'Panel de control' },
        { route: 'settings.tts', icon: 'record_voice_over', label: 'Configuración TTS' },
        { route: 'subscription.plans', icon: 'workspace_premium', label: 'Planes' },
    ];

    if (page.props.auth?.user?.role === 'admin') {
        items.push({ route: 'admin.dashboard', icon: 'admin_panel_settings', label: 'Administración' });
    }

    return items;
});

function isActive(routeName) {
    return route().current(routeName);
}

function logout() {
    router.post(route('logout'));
}
</script>

<style scoped>
/* ── Importar Google Material Symbols ── */
@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200');
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

/* ── Variables del design system ── */
:root {
    --color-bg:          #0a0b14;
    --color-surface:     #111827;
    --color-surface-2:   #1a2035;
    --color-border:      rgba(255,255,255,0.08);
    --color-primary:     #7c3aed;
    --color-primary-glow:#7c3aed44;
    --color-accent:      #a78bfa;
    --color-text:        #f1f5f9;
    --color-muted:       #64748b;
    --color-success:     #10b981;
    --color-error:       #ef4444;
    --color-warning:     #f59e0b;
    --sidebar-width:     260px;
    --sidebar-collapsed: 72px;
    --header-height:     64px;
    --radius:            12px;
    --transition:        0.2s cubic-bezier(0.4,0,0.2,1);
}

* { box-sizing: border-box; margin: 0; padding: 0; }

.app-shell {
    font-family: 'Inter', sans-serif;
    background: var(--color-bg);
    color: var(--color-text);
    min-height: 100vh;
    display: flex;
}

/* ── Sidebar ─────────────────────────────────────────────────────── */
.sidebar {
    width: var(--sidebar-width);
    height: 100vh;
    position: fixed;
    top: 0; left: 0;
    background: var(--color-surface);
    border-right: 1px solid var(--color-border);
    display: flex;
    flex-direction: column;
    transition: width var(--transition);
    z-index: 100;
    overflow: hidden;
}

.sidebar--collapsed { width: var(--sidebar-collapsed); }
.sidebar--collapsed .brand-name,
.sidebar--collapsed .nav-item__label,
.sidebar--collapsed .nav-item__badge,
.sidebar--collapsed .plan-badge span:last-child,
.sidebar--collapsed .user-details { display: none; }

.sidebar__brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 16px;
    border-bottom: 1px solid var(--color-border);
}

.brand-logo {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, var(--color-primary), #a855f7);
    border-radius: 10px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    box-shadow: 0 4px 16px var(--color-primary-glow);
}

.brand-logo .material-symbols-outlined {
    color: white;
    font-size: 22px;
}

.brand-name {
    font-size: 18px;
    font-weight: 800;
    background: linear-gradient(135deg, #e2d9ff, #a78bfa);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    white-space: nowrap;
}

/* ── Nav items ── */
.sidebar__nav {
    flex: 1;
    padding: 12px 8px;
    display: flex;
    flex-direction: column;
    gap: 2px;
    overflow-y: auto;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    color: var(--color-muted);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all var(--transition);
    white-space: nowrap;
    position: relative;
}

.nav-item:hover {
    background: var(--color-surface-2);
    color: var(--color-text);
}

.nav-item--active {
    background: var(--color-primary-glow);
    color: var(--color-accent);
}

.nav-item--active::before {
    content: '';
    position: absolute;
    left: 0; top: 50%;
    transform: translateY(-50%);
    width: 3px; height: 60%;
    background: var(--color-primary);
    border-radius: 0 4px 4px 0;
}

.nav-item__icon {
    font-size: 20px;
    flex-shrink: 0;
}

.nav-item__badge {
    margin-left: auto;
    background: var(--color-primary);
    color: white;
    font-size: 11px;
    font-weight: 700;
    padding: 1px 7px;
    border-radius: 999px;
}

/* ── Sidebar footer ── */
.sidebar__footer {
    padding: 12px 8px;
    border-top: 1px solid var(--color-border);
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.plan-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

.plan-badge--pro {
    background: rgba(234,179,8,0.15);
    color: #fbbf24;
    border: 1px solid rgba(234,179,8,0.25);
}

.plan-badge--free {
    background: rgba(100,116,139,0.15);
    color: var(--color-muted);
    border: 1px solid var(--color-border);
}

.plan-badge .material-symbols-outlined { font-size: 16px; }

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 4px;
}

.user-avatar {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--color-primary), #a855f7);
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 13px;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
}

.user-details { flex: 1; min-width: 0; }

.user-name {
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-email {
    font-size: 11px;
    color: var(--color-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.logout-btn {
    background: none;
    border: none;
    cursor: pointer;
    color: var(--color-muted);
    padding: 4px;
    border-radius: 6px;
    transition: color var(--transition);
    display: flex;
}
.logout-btn:hover { color: var(--color-error); }
.logout-btn .material-symbols-outlined { font-size: 18px; }

/* ── Main content ── */
.main-content {
    margin-left: var(--sidebar-width);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    transition: margin-left var(--transition);
}

/* ── Page header ── */
.page-header {
    height: var(--header-height);
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 0 24px;
    background: var(--color-surface);
    border-bottom: 1px solid var(--color-border);
    position: sticky;
    top: 0;
    z-index: 50;
}

.toggle-sidebar-btn {
    background: none;
    border: none;
    cursor: pointer;
    color: var(--color-muted);
    padding: 6px;
    border-radius: 8px;
    transition: all var(--transition);
    display: flex;
}
.toggle-sidebar-btn:hover {
    background: var(--color-surface-2);
    color: var(--color-text);
}
.toggle-sidebar-btn .material-symbols-outlined { font-size: 22px; }

.page-header__title h1 {
    font-size: 18px;
    font-weight: 700;
    color: var(--color-text);
}

.page-header__actions { margin-left: auto; }

/* ── Flash messages ── */
.flash {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 16px 24px 0;
    padding: 12px 16px;
    border-radius: var(--radius);
    font-size: 14px;
    font-weight: 500;
}

.flash--success {
    background: rgba(16,185,129,0.1);
    color: var(--color-success);
    border: 1px solid rgba(16,185,129,0.25);
}

.flash--error {
    background: rgba(239,68,68,0.1);
    color: var(--color-error);
    border: 1px solid rgba(239,68,68,0.25);
}

.flash .material-symbols-outlined { font-size: 20px; }

/* ── Page body ── */
.page-body {
    padding: 24px;
    flex: 1;
}
</style>
