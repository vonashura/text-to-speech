<x-app-layout title="Gestión de usuarios">

    <x-slot name="headerActions">
        <form method="GET" action="{{ route('admin.users') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl"
            style="background:var(--surface2);border:1px solid var(--border);">
            <span class="ms" style="color:var(--muted);font-size:18px;">search</span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar usuario..."
                class="bg-transparent outline-none text-sm" style="color:var(--text);width:200px;"
                oninput="this.form.submit()">
        </form>
    </x-slot>

    <div class="rounded-2xl overflow-hidden" style="background:var(--surface);border:1px solid var(--border);">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:var(--surface2);border-bottom:1px solid var(--border);">
                    @foreach(['Usuario', 'Correo', 'Plan', 'Twitch', 'TikTok', 'Registro', 'Acciones'] as $th)
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider"
                            style="color:var(--muted);">{{ $th }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                            @php $isPro = $user->subscriptions->where('stripe_status', 'active')->isNotEmpty(); @endphp
                            <tr style="border-bottom:1px solid var(--border);"
                                onmouseover="this.style.background='rgba(255,255,255,0.02)'" onmouseout="this.style.background=''">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                                            style="background:linear-gradient(135deg,var(--primary),#a855f7);">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="font-semibold">{{ $user->name }}</p>
                                            <p class="text-xs" style="color:var(--muted);">#{{ $user->id }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs" style="color:var(--muted);">{{ $user->email }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold"
                                        style="{{ $isPro
                    ? 'background:rgba(234,179,8,0.1);color:#fbbf24;border:1px solid rgba(234,179,8,0.2);'
                    : 'background:rgba(86,96,128,0.08);color:var(--muted);border:1px solid var(--border);' }}">
                                        <span class="ms" style="font-size:13px;">{{ $isPro ? 'workspace_premium' : 'bolt' }}</span>
                                        {{ $isPro ? 'Pro' : 'Free' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs" style="color:var(--muted);">
                                    {{ $user->streamSettings?->twitch_login ?: '—' }}</td>
                                <td class="px-4 py-3 text-xs" style="color:var(--muted);">
                                    {{ $user->streamSettings?->tiktok_unique_id ?: '—' }}</td>
                                <td class="px-4 py-3 text-xs" style="color:var(--muted);">{{ $user->created_at->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if(!$isPro)
                                        <form method="POST" action="{{ route('admin.users.pro', $user) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold transition-colors"
                                                style="background:rgba(234,179,8,0.1);color:#fbbf24;border:1px solid rgba(234,179,8,0.2);cursor:pointer;font-family:inherit;">
                                                <span class="ms" style="font-size:14px;">arrow_upward</span> Pro
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.free', $user) }}" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold transition-colors"
                                                style="background:rgba(86,96,128,0.08);color:var(--muted);border:1px solid var(--border);cursor:pointer;font-family:inherit;"
                                                onmouseover="this.style.color='#ef4444';this.style.borderColor='rgba(239,68,68,0.3)'"
                                                onmouseout="this.style.color='var(--muted)';this.style.borderColor='var(--border)'">
                                                <span class="ms" style="font-size:14px;">arrow_downward</span> Free
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm" style="color:var(--muted);">
                            No se encontraron usuarios.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Paginación --}}
        @if($users->hasPages())
            <div class="flex items-center justify-center gap-1 px-4 py-3" style="border-top:1px solid var(--border);">
                @foreach($users->links()->elements[0] ?? [] as $page => $url)
                    <a href="{{ $url }}" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors" style="{{ $users->currentPage() == $page
                    ? 'background:rgba(124,58,237,0.15);color:var(--accent);border:1px solid rgba(124,58,237,0.3);'
                    : 'background:var(--surface2);color:var(--muted);border:1px solid var(--border);' }}">
                        {{ $page }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

</x-app-layout>