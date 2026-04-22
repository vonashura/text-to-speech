<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overlay TTS — TTS Live</title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        /* ── Base: fondo transparente para OBS Browser Source ── */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: transparent;
            font-family: 'Inter', sans-serif;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 24px;
        }

        /* ── Contenedor del mensaje TTS ── */
        #tts-container {
            display: none;
            max-width: 720px;
            width: 90%;
            animation: slideUp 0.4s cubic-bezier(0.22, 1, 0.36, 1);
        }

        #tts-container.visible {
            display: block;
        }

        @keyframes slideUp {
            from {
                transform: translateY(40px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideDown {
            from {
                transform: translateY(0);
                opacity: 1;
            }

            to {
                transform: translateY(40px);
                opacity: 0;
            }
        }

        #tts-container.hiding {
            animation: slideDown 0.4s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        /* ── Card del mensaje ── */
        .tts-card {
            background: linear-gradient(135deg, rgba(15, 15, 25, 0.92) 0%, rgba(30, 20, 50, 0.92) 100%);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(120, 80, 255, 0.35);
            border-radius: 16px;
            padding: 16px 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(120, 80, 255, 0.1) inset;
        }

        /* ── Cabecera: plataforma + nombre de usuario ── */
        .tts-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .platform-badge {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .platform-badge.twitch {
            background: rgba(145, 70, 255, 0.25);
            color: #bf94ff;
            border: 1px solid rgba(145, 70, 255, 0.4);
        }

        .platform-badge.tiktok {
            background: rgba(255, 0, 80, 0.2);
            color: #ff6b95;
            border: 1px solid rgba(255, 0, 80, 0.35);
        }

        .tts-username {
            font-size: 14px;
            font-weight: 700;
            color: #e2d9ff;
        }

        .tts-label {
            font-size: 12px;
            color: rgba(200, 185, 255, 0.6);
        }

        /* ── Texto del mensaje ── */
        .tts-message {
            font-size: 17px;
            font-weight: 500;
            color: #f0ebff;
            line-height: 1.5;
            word-break: break-word;
        }

        /* ── Barra de progreso de audio ── */
        .tts-progress {
            margin-top: 12px;
            height: 3px;
            background: rgba(120, 80, 255, 0.2);
            border-radius: 999px;
            overflow: hidden;
        }

        .tts-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #7b50ff, #c084fc);
            border-radius: 999px;
            transition: width 0.1s linear;
        }

        /* ── Icono de ondas de sonido (animado mientras suena) ── */
        .sound-icon {
            display: flex;
            align-items: flex-end;
            gap: 2px;
            height: 18px;
            margin-left: auto;
        }

        .sound-icon span {
            display: block;
            width: 3px;
            background: #7b50ff;
            border-radius: 2px;
            animation: soundWave 1s ease-in-out infinite;
        }

        .sound-icon span:nth-child(1) {
            height: 6px;
            animation-delay: 0s;
        }

        .sound-icon span:nth-child(2) {
            height: 14px;
            animation-delay: 0.15s;
        }

        .sound-icon span:nth-child(3) {
            height: 9px;
            animation-delay: 0.3s;
        }

        .sound-icon span:nth-child(4) {
            height: 14px;
            animation-delay: 0.45s;
        }

        .sound-icon span:nth-child(5) {
            height: 6px;
            animation-delay: 0.6s;
        }

        @keyframes soundWave {

            0%,
            100% {
                transform: scaleY(0.4);
                opacity: 0.5;
            }

            50% {
                transform: scaleY(1);
                opacity: 1;
            }
        }
    </style>
</head>

<body>

    <!-- Contenedor principal del overlay TTS -->
    <div id="tts-container">
        <div class="tts-card">
            <div class="tts-header">
                <div class="platform-badge" id="platform-badge">
                    <span id="platform-name">Twitch</span>
                </div>
                <span class="tts-username" id="tts-username">Usuario</span>
                <span class="tts-label">dice:</span>
                <div class="sound-icon">
                    <span></span><span></span><span></span><span></span><span></span>
                </div>
            </div>
            <div class="tts-message" id="tts-message">Cargando mensaje...</div>
            <div class="tts-progress">
                <div class="tts-progress-bar" id="tts-progress-bar"></div>
            </div>
        </div>
    </div>

    <!--
        ═══════════════════════════════════════════════════════════════════
        JAVASCRIPT DEL OVERLAY TTS
        ═══════════════════════════════════════════════════════════════════
        Flujo de reproducción:
        1. Conectarse al canal WebSocket del overlay vía Laravel Reverb.
        2. Al recibir el evento 'tts.ready':
           a. Mostrar el nombre del usuario y el mensaje.
           b. Decodificar el audio MP3 Base64 → Blob → ObjectURL.
           c. Reproducir el audio con el volumen configurado.
           d. Animar la barra de progreso con el currentTime del audio.
           e. Ocultar el overlay al terminar.
        ═══════════════════════════════════════════════════════════════════
    -->
    <script src="https://js.pusher.com/8.4/pusher.min.js"></script>

    <script>
        // ── Configuración de Reverb (valores inyectados desde PHP) ──
        const REVERB_KEY = @json($reverbKey);
        const REVERB_HOST = @json($reverbHost);
        const REVERB_PORT = @json($reverbPort);
        const OVERLAY_TOKEN = @json($token);
        const TTS_VOLUME = @json((float) $settings->tts_volume);

        // ── Variables de estado ──────────────────────────────────────
        let audioQueue = [];    // Cola de mensajes pendientes
        let isPlaying = false; // Evita reproducción simultánea
        let hideTimeout = null;

        // ── Referencias al DOM ───────────────────────────────────────
        const $container = document.getElementById('tts-container');
        const $username = document.getElementById('tts-username');
        const $message = document.getElementById('tts-message');
        const $badge = document.getElementById('platform-badge');
        const $platformName = document.getElementById('platform-name');
        const $progressBar = document.getElementById('tts-progress-bar');

        // ════════════════════════════════════════════════════════════
        // Conexión a Reverb vía Pusher.js (protocolo compatible)
        // ════════════════════════════════════════════════════════════
        const pusher = new Pusher(REVERB_KEY, {
            wsHost: REVERB_HOST,
            wsPort: REVERB_PORT,
            wssPort: REVERB_PORT,
            forceTLS: false,
            enabledTransports: ['ws', 'wss'],
            cluster: 'mt1', // Requerido por Pusher.js aunque no se use en Reverb
        });

        // Suscribirse al canal de este overlay (identificado por el token)
        const channel = pusher.subscribe(`overlay.${OVERLAY_TOKEN}`);

        // Escuchar el evento 'tts.ready' emitido por el backend
        channel.bind('tts.ready', function (data) {
            console.log('TTS recibido:', data.username, data.message);

            // Encolar el mensaje para evitar solapamiento de audios
            audioQueue.push(data);

            if (!isPlaying) {
                processQueue();
            }
        });

        // ════════════════════════════════════════════════════════════
        // Procesador de la cola de mensajes TTS
        // ════════════════════════════════════════════════════════════
        function processQueue() {
            if (audioQueue.length === 0) {
                isPlaying = false;
                hideOverlay();
                return;
            }

            isPlaying = true;
            const data = audioQueue.shift();
            playTts(data);
        }

        // ════════════════════════════════════════════════════════════
        // Reproducción de un mensaje TTS
        // ════════════════════════════════════════════════════════════
        function playTts(data) {
            // 1. Actualizar el overlay con los datos del mensaje
            $username.textContent = data.username;
            $message.textContent = data.message;
            $progressBar.style.width = '0%';

            // 2. Actualizar el badge de plataforma
            const platform = data.platform || 'twitch';
            $badge.className = `platform-badge ${platform}`;
            $platformName.textContent = platform === 'tiktok' ? 'TikTok' : 'Twitch';

            // 3. Mostrar el overlay con animación
            showOverlay();

            // 4. Decodificar el audio Base64 → Blob → URL de objeto
            const audioData = atob(data.audio);
            const audioBytes = new Uint8Array(audioData.length);
            for (let i = 0; i < audioData.length; i++) {
                audioBytes[i] = audioData.charCodeAt(i);
            }
            const audioBlob = new Blob([audioBytes], { type: 'audio/mpeg' });
            const audioUrl = URL.createObjectURL(audioBlob);

            // 5. Crear y reproducir el elemento de audio
            const audio = new Audio(audioUrl);
            audio.volume = Math.min(1, Math.max(0, TTS_VOLUME));

            // Animar la barra de progreso
            audio.addEventListener('timeupdate', () => {
                if (audio.duration) {
                    const pct = (audio.currentTime / audio.duration) * 100;
                    $progressBar.style.width = `${pct}%`;
                }
            });

            audio.addEventListener('ended', () => {
                URL.revokeObjectURL(audioUrl); // Liberar memoria
                $progressBar.style.width = '100%';

                // Pequeña pausa antes del siguiente mensaje
                setTimeout(() => processQueue(), 800);
            });

            audio.addEventListener('error', (e) => {
                console.error('Error reproduciendo audio TTS:', e);
                URL.revokeObjectURL(audioUrl);
                setTimeout(() => processQueue(), 500);
            });

            audio.play().catch(err => {
                // Autoplay bloqueado — puede ocurrir en navegadores sin interacción previa
                console.warn('Autoplay bloqueado:', err);
                processQueue();
            });
        }

        // ════════════════════════════════════════════════════════════
        // Control de visibilidad del overlay
        // ════════════════════════════════════════════════════════════
        function showOverlay() {
            clearTimeout(hideTimeout);
            $container.classList.remove('hiding');
            $container.classList.add('visible');
        }

        function hideOverlay() {
            $container.classList.add('hiding');
            hideTimeout = setTimeout(() => {
                $container.classList.remove('visible', 'hiding');
            }, 400); // Coincidir con la duración de la animación CSS
        }

        // Reconexión automática si se pierde la conexión de Pusher
        pusher.connection.bind('disconnected', () => {
            console.warn('Reverb: desconectado. Intentando reconectar...');
            setTimeout(() => pusher.connect(), 3000);
        });
    </script>
</body>

</html>