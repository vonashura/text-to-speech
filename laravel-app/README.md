# TTS Live

Aplicación web en **Laravel 13** + **Vue 3** (Inertia.js) que escucha el chat de Twitch y TikTok Live, sintetiza voz con **Google Cloud Text-to-Speech** y la reproduce en un overlay para OBS mediante **Laravel Reverb** (WebSocket).

---

## Stack tecnológico

| Capa | Tecnología |
|------|------------|
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Vue 3, Inertia.js, Tailwind CSS v3 |
| Base de datos | MySQL 8+ / MariaDB |
| Colas | Laravel Queue (driver `database`) |
| WebSocket | Laravel Reverb |
| Suscripciones | Laravel Cashier (Stripe) |
| TTS | Google Cloud Text-to-Speech API |
| Chat Twitch | Laravel Socialite + bot IRC |

---

## Requisitos previos

- **PHP 8.3+** con extensiones: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `pcre`, `fileinfo`, `bcmath`
- **Composer 2+**
- **Node.js 20+** y **npm**
- **MySQL 8+** o **MariaDB** (no SQLite — el proyecto usa `SESSION_DRIVER=database` y colas en BD)
- Cuenta de **Google Cloud** con la API de Text-to-Speech habilitada y una API Key
- App de **Twitch Developer** (Client ID + Secret)
- Cuenta de **Stripe** con un Product/Price mensual creado (para suscripciones Pro)

---

## 1. Configurar el entorno

### 1a. Copiar el archivo de entorno

```bash
cp .env.example .env
```

### 1b. Variables obligatorias en `.env`

Edita `.env` y rellena al menos las siguientes variables. Las demás tienen valores por defecto válidos para desarrollo.

```dotenv
# ── Aplicación ───────────────────────────────────────────────────────────────
APP_NAME="TTS Live"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# ── Base de datos (MySQL / MariaDB) ──────────────────────────────────────────
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306          # Cambia a 3307 si usas Docker con puerto no estándar
DB_DATABASE=tts_live
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_password

# ── Colas y Broadcast ─────────────────────────────────────────────────────────
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb   # IMPORTANTE: debe ser 'reverb' para que el overlay funcione

# ── Google Cloud TTS ──────────────────────────────────────────────────────────
GOOGLE_TTS_API_KEY=AIza...    # Sin esta clave NO se genera audio

# ── Twitch OAuth (necesario para login con Twitch) ────────────────────────────
TWITCH_CLIENT_ID=tu_twitch_client_id
TWITCH_CLIENT_SECRET=tu_twitch_client_secret
TWITCH_REDIRECT_URI="${APP_URL}/auth/twitch/callback"
TWITCH_BOT_OAUTH_TOKEN=oauth:tu_token_de_bot   # Opcional si no usas bot propio
TWITCH_BOT_USERNAME=nombre_de_tu_bot           # Opcional si no usas bot propio

# ── TikTok ────────────────────────────────────────────────────────────────────
TIKTOK_INTERNAL_SECRET=secreto_interno          # Secreto compartido con el proxy TikTok

# ── Stripe / Cashier ──────────────────────────────────────────────────────────
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
CASHIER_MONTHLY_PRICE_ID=price_...              # ID del Price mensual en Stripe Dashboard

# ── Laravel Reverb (WebSocket) ────────────────────────────────────────────────
REVERB_APP_ID=local-app-id
REVERB_APP_KEY=local-app-key
REVERB_APP_SECRET=local-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

# Las siguientes son leídas por Vite para el overlay del frontend:
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

> **Notas importantes:**
> - Sin `GOOGLE_TTS_API_KEY` la síntesis de voz falla silenciosamente.
> - Sin `BROADCAST_CONNECTION=reverb` el evento `TtsReady` no llega al overlay de OBS (se pierde en el log).
> - Sin las claves de Stripe, la página de planes carga pero el checkout falla.
> - Sin credenciales de Twitch, el login social y la escucha del chat no funcionan.

---

## 2. Instalación

Ejecuta estos comandos **desde la carpeta `laravel-app/`**:

```bash
# 1. Instalar dependencias PHP
composer install

# 2. Instalar dependencias JS
npm install

# 3. Generar la clave de aplicación
php artisan key:generate

# 4. Crear las tablas en la base de datos
php artisan migrate

# 5. Enlazar el almacenamiento público (necesario para archivos de audio)
php artisan storage:link
```

> Si quieres ejecutar todo en un solo comando puedes usar el script de Composer:
> ```bash
> composer setup
> ```
> Esto instala dependencias, copia `.env`, genera la key, migra y hace un build de producción del frontend.

---

## 3. Arranque para desarrollo (todo en uno)

El proyecto incluye un script Node.js que lanza en paralelo todos los procesos necesarios:

```bash
node start-dev.js
```

Este comando inicia:

| Proceso | Comando interno | Puerto/Canal |
|---------|----------------|--------------|
| Servidor Laravel | `php artisan serve` | `http://localhost:8000` |
| Worker de colas | `php artisan queue:work --queue=tts,default` | — |
| WebSocket Reverb | `php artisan reverb:start` | `ws://localhost:8080` |
| Frontend Vite | `npm run dev` | `http://localhost:5173` |

Para detener todos los procesos: **`Ctrl + C`**

> **Requerimientos del script:** Node.js **20 o superior** (usa ES Modules con `import`).

---

## 4. Acceso a la aplicación

Una vez arrancado, abre en tu navegador:

```
http://localhost:8000
```

- **Registro / Login**: `/register` o `/login`
- **Dashboard**: `/dashboard`
- **Configuración TTS y overlay**: `/settings/tts`
- **Planes y suscripción**: `/subscription/plans`
- **Panel de administración** (solo rol `admin`): `/admin`

---

## 5. Overlay para OBS

Cada usuario tiene una URL de overlay única accesible desde **Ajustes → TTS**:

```
http://localhost:8000/overlay/{token}
```

En OBS Studio/Streamlabs, añade una **Browser Source** con:
- **URL**: la URL del overlay de tu cuenta
- **Ancho**: 800 px (recomendado)
- **Fondo transparente**: activa "Shutdown source when not visible"

El overlay recibe el audio vía WebSocket (Reverb) y lo reproduce automáticamente cuando llega un mensaje del chat.

---

## 6. Escucha del chat de Twitch (proceso largo)

Para conectar manualmente el bot al canal de un usuario:

```bash
php artisan chat:listen {userId}
```

Donde `{userId}` es el ID del usuario en la base de datos de la aplicación. Este proceso es **bloqueante** (se mantiene escuchando indefinidamente). En producción se gestiona con **Laravel Horizon** o un supervisor de procesos (como `supervisord`).

> El usuario debe tener una cuenta de Twitch vinculada y el bot activo desde el dashboard para que este comando funcione.

---

## 7. Comandos útiles

```bash
# Ejecutar tests
php artisan test
# o equivalentemente:
composer test

# Compilar assets para producción
npm run build

# Limpiar caché de configuración
php artisan config:clear

# Ver logs en tiempo real (requiere laravel/pail)
php artisan pail

# Gestionar colas con Horizon (interfaz web en /horizon)
php artisan horizon
```

---

## 8. Diagrama del flujo

```
[Chat Twitch / TikTok]
        │  mensaje entrante
        ▼
[php artisan chat:listen / proxy TikTok]
        │  dispatch(ProcessChatMessage)
        ▼
[Queue Worker: cola 'tts']
        │  1. Valida bot activo
        │  2. Filtra comandos (!) y profanidades
        │  3. Verifica límite diario (plan Free: 50 msg/día)
        │  4. Google Cloud TTS → audio base64
        │  5. Guarda registro en tts_messages
        │  6. broadcast(TtsReady) vía Reverb
        ▼
[Laravel Reverb WebSocket]
        │
        ▼
[Overlay OBS (Browser Source)]
        └── Recibe evento → reproduce audio MP3
```

---

## 9. Variables de entorno — referencia completa

| Variable | Descripción | Obligatoria |
|----------|-------------|-------------|
| `APP_KEY` | Clave de cifrado (generada con `artisan key:generate`) | ✅ |
| `DB_*` | Conexión a MySQL/MariaDB | ✅ |
| `GOOGLE_TTS_API_KEY` | API Key de Google Cloud TTS | ✅ |
| `BROADCAST_CONNECTION` | Debe ser `reverb` para el overlay en tiempo real | ✅ |
| `QUEUE_CONNECTION` | Debe ser `database` | ✅ |
| `TWITCH_CLIENT_ID` / `TWITCH_CLIENT_SECRET` | App de Twitch Developer | Para login/chat Twitch |
| `STRIPE_KEY` / `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` | Credenciales Stripe | Para suscripciones |
| `CASHIER_MONTHLY_PRICE_ID` | ID del Price mensual en Stripe | Para suscripciones Pro |
| `REVERB_*` / `VITE_REVERB_*` | Configuración del servidor WebSocket | ✅ |
| `TIKTOK_INTERNAL_SECRET` | Secreto del proxy TikTok interno | Para TikTok Live |
