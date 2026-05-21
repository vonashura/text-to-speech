# TTS Live - Instalacion y Ejecucion

Aplicacion web en Laravel para leer mensajes de chat en stream (Twitch/TikTok proxy), sintetizar voz con Google Cloud TTS y reproducirla en un overlay para OBS mediante Reverb/WebSocket.

## Requisitos

- PHP 8.3+
- Composer 2+
- Node.js 20+ y npm
- MySQL 8+ (o MariaDB compatible)
- Extensiones PHP habituales de Laravel (`pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`)

## Variables de entorno necesarias

1. Copia el archivo de entorno:

```bash
cp .env.example .env
```

2. Configura al menos estas variables en `.env`:

```dotenv
APP_NAME="TTS Live"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tu_base_de_datos
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_password

QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb

GOOGLE_TTS_API_KEY=tu_api_key_google_tts

TWITCH_CLIENT_ID=tu_twitch_client_id
TWITCH_CLIENT_SECRET=tu_twitch_client_secret
TWITCH_REDIRECT_URI="${APP_URL}/auth/twitch/callback"
TWITCH_BOT_OAUTH_TOKEN=oauth:token_de_tu_bot
TWITCH_BOT_USERNAME=nombre_de_tu_bot

TIKTOK_INTERNAL_SECRET=secreto_interno_para_proxy

STRIPE_KEY=pk_test_o_live
STRIPE_SECRET=sk_test_o_live
STRIPE_WEBHOOK_SECRET=whsec_xxx
CASHIER_MONTHLY_PRICE_ID=price_xxx

REVERB_APP_ID=local-app-id
REVERB_APP_KEY=local-app-key
REVERB_APP_SECRET=local-app-secret
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
```

Notas:
- Sin `GOOGLE_TTS_API_KEY` el audio no se genera.
- Sin credenciales de Twitch, la integracion Twitch no funcionara.
- Sin claves de Stripe, la parte de suscripciones no funcionara.
- `BROADCAST_CONNECTION` debe estar en `reverb` para overlay en tiempo real.

## Instalacion

Ejecuta estos comandos desde la carpeta del proyecto:

```bash
composer install
npm install
php artisan key:generate
php artisan migrate
```

Opcional (si usas almacenamiento publico):

```bash
php artisan storage:link
```

## Arranque rapido (todo en uno)

Se incluye un script para levantar todo lo necesario en desarrollo:

```bash
node start-dev.js
```

Este comando inicia en paralelo:
- Laravel (`php artisan serve`)
- Worker de colas (`php artisan queue:work --queue=tts,default`)
- Reverb (`php artisan reverb:start`)
- Frontend Vite (`npm run dev`)

Para detener todo, presiona `Ctrl + C` en la terminal.

## Comandos utiles

```bash
# Ejecutar tests
php artisan test

# Compilar frontend para produccion
npm run build

# Limpiar cache de configuracion
php artisan config:clear
```

## Integracion Twitch (escucha de chat)

Comando disponible para escuchar chat de un usuario concreto:

```bash
php artisan chat:listen {userId}
```

Este proceso es de larga duracion y, segun el flujo de tu despliegue, normalmente se gestiona con workers/supervisor.
