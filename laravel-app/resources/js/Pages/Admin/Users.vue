<template>
    <AuthenticatedLayout title="Gestión de usuarios">
        <template #header-actions>
            <div class="search-box">
                <span class="material-symbols-outlined">search</span>
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Buscar usuario..."
                    @input="searchUsers"
                />
            </div>
        </template>

        <div class="card">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Plan</th>
                        <th>Twitch</th>
                        <th>TikTok</th>
                        <th>Registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="user in users.data" :key="user.id">
                        <td>
                            <div class="user-cell">
                                <div class="user-avatar">{{ initials(user.name) }}</div>
                                <div>
                                    <p class="user-name">{{ user.name }}</p>
                                    <p class="user-id">#{{ user.id }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="muted">{{ user.email }}</td>
                        <td>
                            <span class="plan-tag" :class="userIsPro(user) ? 'plan-tag--pro' : 'plan-tag--free'">
                                <span class="material-symbols-outlined">{{ userIsPro(user) ? 'workspace_premium' : 'bolt' }}</span>
                                {{ userIsPro(user) ? 'Pro' : 'Free' }}
                            </span>
                        </td>
                        <td class="muted">{{ user.stream_settings?.twitch_login || '—' }}</td>
                        <td class="muted">{{ user.stream_settings?.tiktok_unique_id || '—' }}</td>
                        <td class="muted">{{ formatDate(user.created_at) }}</td>
                        <td>
                            <div class="actions">
                                <button
                                    v-if="!userIsPro(user)"
                                    @click="promoteToPro(user)"
                                    class="btn-action btn-action--pro"
                                    title="Promover a Pro"
                                >
                                    <span class="material-symbols-outlined">arrow_upward</span>
                                    Pro
                                </button>
                                <button
                                    v-else
                                    @click="demoteToFree(user)"
                                    class="btn-action btn-action--free"
                                    title="Degradar a Free"
                                >
                                    <span class="material-symbols-outlined">arrow_downward</span>
                                    Free
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Paginación -->
            <div class="pagination">
                <button
                    v-for="link in users.links"
                    :key="link.label"
                    @click="goTo(link.url)"
                    :disabled="!link.url"
                    :class="{ 'pagination__btn--active': link.active }"
                    class="pagination__btn"
                    v-html="link.label"
                ></button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    users:  { type: Object, default: () => ({ data: [], links: [] }) },
    search: { type: String, default: '' },
});

const searchQuery = ref(props.search || '');
let searchTimeout = null;

function searchUsers() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(route('admin.users'), { search: searchQuery.value }, { preserveState: true });
    }, 300);
}

function userIsPro(user) {
    return user.subscriptions?.some(s => s.stripe_status === 'active');
}

function initials(name) {
    return name.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();
}

function formatDate(dateStr) {
    return new Date(dateStr).toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function promoteToPro(user) {
    if (confirm(`¿Promover a "${user.name}" al plan Pro de forma manual?`)) {
        router.post(route('admin.users.pro', { user: user.id }));
    }
}

function demoteToFree(user) {
    if (confirm(`¿Degradar a "${user.name}" al plan Free?`)) {
        router.delete(route('admin.users.free', { user: user.id }));
    }
}

function goTo(url) {
    if (url) router.get(url);
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200');

:root {
    --color-surface:   #111827;
    --color-surface-2: #1a2035;
    --color-border:    rgba(255,255,255,0.08);
    --color-primary:   #7c3aed;
    --color-accent:    #a78bfa;
    --color-text:      #f1f5f9;
    --color-muted:     #64748b;
    --color-success:   #10b981;
    --color-warning:   #f59e0b;
    --radius:          12px;
    --transition:      0.2s cubic-bezier(0.4,0,0.2,1);
}

.search-box {
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--color-surface-2);
    border: 1px solid var(--color-border);
    border-radius: 10px;
    padding: 8px 14px;
    transition: border-color var(--transition);
}
.search-box:focus-within { border-color: var(--color-primary); }
.search-box .material-symbols-outlined { color: var(--color-muted); font-size: 18px; }
.search-box input {
    background: none;
    border: none;
    outline: none;
    color: var(--color-text);
    font-size: 13px;
    font-family: inherit;
    width: 220px;
}
.search-box input::placeholder { color: var(--color-muted); }

.card {
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    overflow: hidden;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.users-table th {
    background: var(--color-surface-2);
    padding: 12px 16px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--color-muted);
    text-align: left;
    border-bottom: 1px solid var(--color-border);
}

.users-table td {
    padding: 12px 16px;
    border-bottom: 1px solid var(--color-border);
    color: var(--color-text);
    vertical-align: middle;
}
.users-table tbody tr:last-child td { border-bottom: none; }
.users-table tbody tr:hover td { background: rgba(255,255,255,0.02); }

.muted { color: var(--color-muted) !important; }

.user-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    width: 32px; height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--color-primary), #a855f7);
    display: grid;
    place-items: center;
    font-size: 11px;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
}

.user-name { font-weight: 600; font-size: 13px; }
.user-id   { font-size: 11px; color: var(--color-muted); }

.plan-tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}
.plan-tag .material-symbols-outlined { font-size: 13px; }
.plan-tag--pro  { background: rgba(234,179,8,0.12);         color: #fbbf24; border: 1px solid rgba(234,179,8,0.25); }
.plan-tag--free { background: rgba(100,116,139,0.1); color: var(--color-muted); border: 1px solid var(--color-border); }

.actions { display: flex; gap: 6px; }

.btn-action {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    border: none;
    transition: all var(--transition);
    font-family: inherit;
}
.btn-action .material-symbols-outlined { font-size: 14px; }
.btn-action--pro  { background: rgba(234,179,8,0.12);  color: #fbbf24; border: 1px solid rgba(234,179,8,0.2); }
.btn-action--pro:hover  { background: rgba(234,179,8,0.2); }
.btn-action--free { background: rgba(100,116,139,0.1); color: var(--color-muted); border: 1px solid var(--color-border); }
.btn-action--free:hover { background: rgba(239,68,68,0.1); color: #ef4444; border-color: rgba(239,68,68,0.3); }

.pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 16px;
    border-top: 1px solid var(--color-border);
}

.pagination__btn {
    padding: 6px 12px;
    border-radius: 6px;
    background: var(--color-surface-2);
    border: 1px solid var(--color-border);
    color: var(--color-muted);
    font-size: 12px;
    cursor: pointer;
    font-family: inherit;
    transition: all var(--transition);
}
.pagination__btn:hover:not(:disabled) { border-color: var(--color-accent); color: var(--color-text); }
.pagination__btn--active { background: rgba(124,58,237,0.15); color: var(--color-accent); border-color: rgba(124,58,237,0.3); }
.pagination__btn:disabled { opacity: 0.4; cursor: not-allowed; }
</style>
