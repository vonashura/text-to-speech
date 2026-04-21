<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'TTS Live') }} — TTS Live</title>

    <!-- Inter + Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --bg: #080b14;
            --surface: #0f1422;
            --surface2: #161d30;
            --border: rgba(255, 255, 255, 0.07);
            --primary: #7c3aed;
            --primary-g: rgba(124, 58, 237, 0.3);
            --accent: #a78bfa;
            --text: #e8eaf0;
            --muted: #566080;
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --sidebar-w: 260px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .ms {
            font-family: 'Material Symbols Outlined';
            font-style: normal;
            font-size: 20px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>

<body>

    <div class="flex min-h-screen">
        <!-- ════════════════════════════════════ SIDEBAR ════════════════════════════════ -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex flex-col transition-all duration-200"
            style="width:var(--sidebar-w); background:var(--surface); border-right:1px solid var(--border);">

            <!-- Brand -->
            <div class="flex items-center gap-3 px-4 py-5" style="border-bottom:1px solid var(--border);">
                <div class="flex-shrink-0 w-10 h-10 rounded-xl flex items-center justify-center"
                    style="background:linear-gradient(135deg,var(--primary),#a855f7); box-shadow:0 4px 16px var(--primary-g);">
                    <span class="ms text-white" style="font-size:22px;">spatial_audio_off</span>
                </div>
                <span class="font-black text-lg sidebar-label"
                    style="background:linear-gradient(135deg,#e2d9ff,var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">
                    TTS Live
                </span>
            </div>

            <!-- Nav -->
            <nav class="flex-1 p-2 space-y-0.5 overflow-y-auto">
                @php
                    $navItems = [
                        ['route' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Panel de control'],
                        ['route' => 'settings.tts', 'icon' => 'record_voice_over', 'label' => 'Configuración TTS'],
                        ['route' => 'subscription.plans', 'icon' => 'workspace_premium', 'label' => 'Planes'],
                    ];
                    if (auth()->user()->isAdmin()) {
                        $navItems[] = ['route' => 'admin.dashboard', 'icon' => 'admin_panel_settings', 'label' => 'Administración'];
                    }
                @endphp
                @foreach($navItems as $item)
                            @php $active = request()->routeIs($item['route'] . '*'); @endphp
                            <a href="{{ route($item['route']) }}"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 relative"
                                style="{{ $active
                    ? 'background:rgba(124,58,237,0.15);color:var(--accent);'
                    : 'color:var(--muted);' }}">
                                @if($active)
                                    <span
                                        style="position:absolute;left:0;top:50%;transform:translateY(-50%);width:3px;height:60%;background:var(--primary);border-radius:0 4px 4px 0;"></span>
                                @endif
                                <span class="ms sidebar-icon"
                                    style="{{ $active ? 'color:var(--accent)' : '' }}">{{ $item['icon'] }}</span>
                                <span class="sidebar-label">{{ $item['label'] }}</span>
                            </a>
                @endforeach
            </nav>

            <!-- Footer: plan + user -->
            <div class="p-3 space-y-2" style="border-top:1px solid var(--border);">
                <div class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-bold sidebar-label" style="{{ auth()->user()->isPro()
    ? 'background:rgba(234,179,8,0.1);color:#fbbf24;border:1px solid rgba(234,179,8,0.2);'
    : 'background:rgba(86,96,128,0.1);color:var(--muted);border:1px solid var(--border);' }}">
                    <span class="ms" style="font-size:16px;">{{ auth()->user()->isPro() ? 'star' : 'bolt' }}</span>
                    Plan {{ auth()->user()->isPro() ? 'Pro' : 'Free' }}
                </div>
                <div class="flex items-center gap-2 px-2">
                    <div class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center text-xs font-bold text-white"
                        style="background:linear-gradient(135deg,var(--primary),#a855f7);">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0 sidebar-label">
                        <p class="text-xs font-semibold truncate" style="color:var(--text);">{{ auth()->user()->name }}
                        </p>
                        <p class="text-xs truncate" style="color:var(--muted);">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="sidebar-label">
                        @csrf
                        <button type="submit" title="Cerrar sesión" class="p-1 rounded transition-colors"
                            style="color:var(--muted);background:none;border:none;cursor:pointer;"
                            onmouseover="this.style.color='var(--error)'" onmouseout="this.style.color='var(--muted)'">
                            <span class="ms" style="font-size:18px;">logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- ════════════════════════════════════ MAIN ════════════════════════════════════ -->
        <div class="flex-1 flex flex-col" style="margin-left:var(--sidebar-w);">

            <!-- Top bar -->
            <header class="sticky top-0 z-40 flex items-center gap-4 px-6"
                style="height:64px;background:var(--surface);border-bottom:1px solid var(--border);">
                <button onclick="toggleSidebar()" class="p-1.5 rounded-lg transition-colors"
                    style="background:none;border:none;cursor:pointer;color:var(--muted);"
                    onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                    <span class="ms">menu</span>
                </button>
                <h1 class="text-base font-bold" style="color:var(--text);">{{ $title ?? 'Panel de control' }}</h1>
                <div class="ml-auto flex items-center gap-3">
                    {{ $headerActions ?? '' }}
                </div>
            </header>

            <!-- Flash messages -->
            @if(session('success'))
                <div class="mx-6 mt-4 flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium"
                    style="background:rgba(16,185,129,0.1);color:var(--success);border:1px solid rgba(16,185,129,0.2);">
                    <span class="ms">check_circle</span>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mx-6 mt-4 flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium"
                    style="background:rgba(239,68,68,0.1);color:var(--error);border:1px solid rgba(239,68,68,0.2);">
                    <span class="ms">error</span>
                    {{ session('error') }}
                </div>
            @endif
            @if(session('info'))
                <div class="mx-6 mt-4 flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium"
                    style="background:rgba(167,139,250,0.08);color:var(--accent);border:1px solid rgba(167,139,250,0.2);">
                    <span class="ms">info</span>
                    {{ session('info') }}
                </div>
            @endif

            <!-- Page content -->
            <main class="flex-1 p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const s = document.getElementById('sidebar');
            const labels = s.querySelectorAll('.sidebar-label');
            const icons = s.querySelectorAll('.sidebar-icon');
            if (s.style.width === '72px') {
                s.style.width = 'var(--sidebar-w)';
                labels.forEach(el => el.style.display = '');
                document.querySelector('.flex-1.flex.flex-col').style.marginLeft = 'var(--sidebar-w)';
            } else {
                s.style.width = '72px';
                labels.forEach(el => el.style.display = 'none');
                document.querySelector('.flex-1.flex.flex-col').style.marginLeft = '72px';
            }
        }

        // Hover effects for nav items
        document.querySelectorAll('#sidebar nav a').forEach(el => {
            const isActive = el.style.color.includes('accent') || el.querySelector('span[style*="accent"]');
            if (!el.style.background.includes('124')) {
                el.addEventListener('mouseover', () => {
                    el.style.background = 'var(--surface2)';
                    el.style.color = 'var(--text)';
                });
                el.addEventListener('mouseout', () => {
                    el.style.background = '';
                    el.style.color = 'var(--muted)';
                });
            }
        });
    </script>
</body>

</html>