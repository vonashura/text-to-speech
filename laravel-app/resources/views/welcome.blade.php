<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TTS Live — Text-to-Speech para Streamers</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --bg: #080b14;
            --surface: #0f1422;
            --border: rgba(255, 255, 255, 0.07);
            --primary: #7c3aed;
            --accent: #a78bfa;
            --text: #e8eaf0;
            --muted: #566080;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        .ms {
            font-family: 'Material Symbols Outlined';
            font-style: normal;
            font-weight: normal;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            font-size: 20px;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        /* ── NAV ── */
        nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 48px;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(8, 11, 20, 0.85);
            backdrop-filter: blur(16px);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .nav-logo {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary), #a855f7);
            box-shadow: 0 4px 16px rgba(124, 58, 237, 0.4);
        }

        .nav-logo .ms {
            font-size: 20px;
            color: white;
        }

        .nav-brand-name {
            font-size: 18px;
            font-weight: 800;
            background: linear-gradient(135deg, #e2d9ff, var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-ghost {
            padding: 8px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            color: var(--muted);
            text-decoration: none;
            border: 1px solid var(--border);
            transition: all 0.15s ease;
        }

        .btn-ghost:hover {
            color: var(--text);
            border-color: rgba(167, 139, 250, 0.3);
        }

        .btn-primary {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            background: linear-gradient(135deg, var(--primary), #a855f7);
            box-shadow: 0 4px 16px rgba(124, 58, 237, 0.3);
            transition: opacity 0.15s ease;
        }

        .btn-primary:hover {
            opacity: 0.9;
        }

        .btn-primary .ms {
            font-size: 16px;
        }

        /* ── HERO ── */
        .hero {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 100px 24px 80px;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            width: 800px;
            height: 500px;
            background: radial-gradient(ellipse at center, rgba(124, 58, 237, 0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.05em;
            background: rgba(124, 58, 237, 0.12);
            color: var(--accent);
            border: 1px solid rgba(124, 58, 237, 0.25);
            margin-bottom: 28px;
        }

        .hero-badge .ms {
            font-size: 14px;
        }

        .hero h1 {
            font-size: clamp(36px, 6vw, 72px);
            font-weight: 900;
            line-height: 1.1;
            max-width: 800px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #ffffff 0%, #c4b5fd 50%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            font-size: 18px;
            line-height: 1.7;
            color: var(--muted);
            max-width: 560px;
            margin-bottom: 40px;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-hero {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-hero .ms {
            font-size: 20px;
        }

        .btn-hero--primary {
            background: linear-gradient(135deg, var(--primary), #a855f7);
            color: white;
            box-shadow: 0 8px 32px rgba(124, 58, 237, 0.35);
        }

        .btn-hero--primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 40px rgba(124, 58, 237, 0.45);
        }

        .btn-hero--outline {
            border: 1px solid var(--border);
            color: var(--muted);
            background: var(--surface);
        }

        .btn-hero--outline:hover {
            color: var(--text);
            border-color: rgba(167, 139, 250, 0.3);
        }

        /* ── FEATURES ── */
        .features {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 24px 80px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .feature-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px;
            transition: border-color 0.2s ease, transform 0.2s ease;
        }

        .feature-card:hover {
            border-color: rgba(167, 139, 250, 0.25);
            transform: translateY(-2px);
        }

        .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        .feature-icon .ms {
            font-size: 26px;
        }

        .feature-card h3 {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .feature-card p {
            font-size: 14px;
            line-height: 1.7;
            color: var(--muted);
        }

        /* ── PLANS PREVIEW ── */
        .plans-section {
            padding: 60px 24px 80px;
            text-align: center;
            border-top: 1px solid var(--border);
        }

        .plans-section h2 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #e2d9ff, var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .plans-section>p {
            color: var(--muted);
            margin-bottom: 40px;
        }

        .plans-mini {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            max-width: 700px;
            margin: 0 auto;
        }

        .plan-mini {
            flex: 1;
            min-width: 260px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px;
            text-align: left;
            transition: border-color 0.2s ease;
        }

        .plan-mini--pro {
            border-color: rgba(124, 58, 237, 0.4);
        }

        .plan-mini--pro:hover {
            border-color: rgba(124, 58, 237, 0.65);
        }

        .plan-mini h3 {
            font-size: 22px;
            font-weight: 900;
            margin-bottom: 4px;
        }

        .plan-mini .price {
            font-size: 36px;
            font-weight: 900;
            margin-bottom: 4px;
        }

        .plan-mini .period {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 16px;
        }

        .plan-mini ul {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .plan-mini li {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--muted);
        }

        .plan-mini li .ms {
            font-size: 16px;
            color: #10b981;
        }

        /* ── FOOTER ── */
        footer {
            border-top: 1px solid var(--border);
            padding: 24px;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }
    </style>
</head>

<body>

    <!-- NAV -->
    <nav>
        <a href="{{ route('home') }}" class="nav-brand">
            <div class="nav-logo"><span class="ms">spatial_audio_off</span></div>
            <span class="nav-brand-name">TTS Live</span>
        </a>
        <div class="nav-links">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary">
                    <span class="ms">dashboard</span> Panel de control
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost">Iniciar sesión</a>
                <a href="{{ route('register') }}" class="btn-primary">
                    <span class="ms">person_add</span> Comenzar gratis
                </a>
            @endauth
        </div>
    </nav>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-badge">
            <span class="ms">bolt</span>
            Twitch · TikTok Live · OBS
        </div>
        <h1>Tu chat en directo,<br>convertido en voz</h1>
        <p>
            TTS Live lee automáticamente los mensajes de tu chat de Twitch y TikTok.
            Configura la voz, activa el bot y empieza a streamear.
        </p>
        <div class="hero-actions">
            <a href="{{ route('register') }}" class="btn-hero btn-hero--primary">
                <span class="ms">rocket_launch</span>
                Comenzar gratis
            </a>
            <a href="{{ route('subscription.plans') }}" class="btn-hero btn-hero--outline">
                <span class="ms">workspace_premium</span>
                Ver planes
            </a>
        </div>
    </section>

    <!-- FEATURES -->
    <div class="features">
        @foreach([
                ['live_tv', 'rgba(145,70,255,0.12)', '#bf94ff', 'Twitch integrado', 'Conecta tu cuenta de Twitch mediante OAuth. El bot escucha tu chat IRC en tiempo real, sin configuración extra.'],
                ['music_note', 'rgba(255,0,100,0.10)', '#ff6b95', 'TikTok Live', 'Introduce tu nombre de usuario de TikTok y el bot se conecta automáticamente cuando vas en directo.'],
                ['record_voice_over', 'rgba(124,58,237,0.12)', '#a78bfa', 'Voice por Google TTS', 'Voces naturales en español de España (es-ES) con Google Cloud Text-to-Speech. Ajusta velocidad y volumen.'],
                ['picture_in_picture', 'rgba(20,184,166,0.10)', '#14b8a6', 'Overlay para OBS', 'Añade una URL como Browser Source en OBS Studio. Fondo transparente (chroma key). Se actualiza en tiempo real.'],
                ['workspace_premium', 'rgba(234,179,8,0.10)', '#fbbf24', 'Plan Pro ilimitado', 'En el plan gratuito tienes 50 mensajes/día. El plan Pro elimina todos los límites por 9,99€/mes.'],
                ['admin_panel_settings', 'rgba(59,130,246,0.10)', '#60a5fa', 'Panel de administración', 'Gestiona usuarios, monitoriza la plataforma y promueve manualmente cuentas al plan Pro.'],
            ] as [$icon, $bg, $col, $title, $desc])
                <div class="feature-card">
                    <div class="feature-icon" style="background:{{ $bg }};">
                        <span class="ms" style="color:{{ $col }};">{{ $icon }}</span>
                    </div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $desc }}</p>
                </div>
        @endforeach
    </div>

    <!-- PLANS PREVIEW -->
    <section class="plans-section">
        <h2>Planes sencillos</h2>
        <p>Sin sorpresas. Cancela cuando quieras.</p>
        <div class="plans-mini">
            <div class="plan-mini">
                <h3>Free</h3>
                <div class="price">0€</div>
                <div class="period">para siempre</div>
                <ul>
                    <li><span class="ms">check_circle</span> 50 mensajes TTS/día</li>
                    <li><
                       span class="ms">check_circle</span> Twitch + TikTok</li>
                    <li><span class="ms">check_circle</span> Overlay OBS</li>
                </ul>

                   
                                </div>
            <div class="plan-mini plan-mini--pro">
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                    <h3 style="margin:0;">Pro</h3>
                    <span style="background:rgba(234,179,8,0.12);color:#fbbf24;border:1px solid rgba(234,179,8,0.25);padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700;">POPULAR</span>
                </div>
                <div class="price" style="background:linear-gradient(135deg,var(--primary),#a855f7);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">9,99€</div>
                <div class="period">/mes · cancela cuando quieras</div>
                <ul>
                    <li><span class="ms">check_circle</span> 
           Mensajes ilimitados</li>
                    <li><span class="ms">check_circle</span> Twitch + TikTok</li>
                    <li><span class="ms">check_circle</span> Overlay premium OBS</li>
                    <li><span class="ms">check_circle</span> Soporte prioritario</li>
                </ul>
            </div>
        </div>
        <a href="{{ route('register') }}" class="btn-primary" style="display:inline-flex;margin-top:32px;padding:12px 28px;font-size:14px;">
            <span class="ms">person_add</span> Crear cuenta gratis
        </a>
    </s
ection>

    <!-- FOOTER -->
    <footer>
        <p>&copy; {{ date('Y') }} TTS Live — Hecho para streamers 🎙️</p>
    </footer>

</body>
</html>
