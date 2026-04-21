#!/usr/bin/env node

/**
 * start-dev.js — Orquestador de desarrollo para TTS Live
 *
 * Lanza en paralelo los 4 procesos necesarios para el entorno local:
 *   1. php artisan serve        → Servidor Laravel (http://localhost:8000)
 *   2. php artisan queue:work   → Worker de colas (cola 'tts' + 'default')
 *   3. php artisan reverb:start → WebSocket Reverb (ws://localhost:8080)
 *   4. npm run dev              → Frontend Vite (http://localhost:5173)
 *
 * Uso:
 *   node start-dev.js
 *
 * Para detener todo: Ctrl + C
 */

import { spawn } from 'node:child_process';
import { readFileSync, existsSync } from 'node:fs';
import { resolve } from 'node:path';

// ── Verificar versión mínima de Node.js ──────────────────────────────────────
const [major] = process.versions.node.split('.').map(Number);
if (major < 20) {
    console.error(`[error] Se requiere Node.js 20 o superior. Versión actual: ${process.versions.node}`);
    process.exit(1);
}

// ── Advertencias de configuración ────────────────────────────────────────────
const envPath = resolve(import.meta.dirname, '.env');
if (!existsSync(envPath)) {
    console.warn('[warn]  No se encontró el archivo .env. Copia .env.example y configúralo antes de continuar.');
    console.warn('        cp .env.example .env');
    process.exit(1);
}

const envContent = readFileSync(envPath, 'utf8');

if (!/^BROADCAST_CONNECTION=reverb/m.test(envContent)) {
    console.warn('[warn]  BROADCAST_CONNECTION no está configurado como "reverb" en .env.');
    console.warn('        El overlay de OBS no recibirá audio en tiempo real hasta que lo corrijas.');
}

if (!/^GOOGLE_TTS_API_KEY=.+/m.test(envContent)) {
    console.warn('[warn]  GOOGLE_TTS_API_KEY no está configurado en .env.');
    console.warn('        La síntesis de voz no funcionará hasta que añadas una API Key de Google Cloud TTS.');
}

// ── Definición de procesos ───────────────────────────────────────────────────
const commands = [
    {
        name: 'server',
        command: 'php',
        args: ['artisan', 'serve'],
    },
    {
        name: 'queue',
        command: 'php',
        args: ['artisan', 'queue:work', '--queue=tts,default', '--tries=3', '--timeout=60'],
    },
    {
        name: 'reverb',
        command: 'php',
        args: ['artisan', 'reverb:start'],
    },
    {
        name: 'vite',
        command: 'npm',
        args: ['run', 'dev'],
    },
];

// ── Estado global ────────────────────────────────────────────────────────────
const processes = [];
let shuttingDown = false;

// ── Helpers ──────────────────────────────────────────────────────────────────
function logLine(prefix, message) {
    process.stdout.write(`[${prefix}] ${message}`);
}

function startProcess(definition) {
    const child = spawn(definition.command, definition.args, {
        stdio: ['ignore', 'pipe', 'pipe'],
        shell: false,
    });

    child.stdout.on('data', (data) => {
        logLine(definition.name, data.toString());
    });

    child.stderr.on('data', (data) => {
        process.stderr.write(`[${definition.name}] ${data.toString()}`);
    });

    child.on('exit', (code, signal) => {
        const reason = signal ? `signal ${signal}` : `código ${code}`;
        console.log(`[${definition.name}] proceso terminado con ${reason}`);

        if (!shuttingDown && code !== 0) {
            console.error(`[${definition.name}] terminó con error. Cerrando el resto de procesos...`);
            shutdown(1);
        }
    });

    processes.push(child);
}

function shutdown(exitCode = 0) {
    if (shuttingDown) {
        return;
    }

    shuttingDown = true;

    for (const child of processes) {
        if (!child.killed) {
            child.kill('SIGTERM');
        }
    }

    // Fuerza SIGKILL si algún proceso no responde en 3 segundos
    setTimeout(() => {
        for (const child of processes) {
            if (!child.killed) {
                child.kill('SIGKILL');
            }
        }
        process.exit(exitCode);
    }, 3000).unref();
}

// ── Señales del sistema ──────────────────────────────────────────────────────
process.on('SIGINT', () => {
    console.log('\nDeteniendo todos los procesos...');
    shutdown(0);
});

process.on('SIGTERM', () => {
    shutdown(0);
});

// ── Arranque ─────────────────────────────────────────────────────────────────
console.log('');
console.log('  TTS Live — Entorno de desarrollo');
console.log('  ─────────────────────────────────────────────────');
console.log('  Servidor   →  http://localhost:8000');
console.log('  WebSocket  →  ws://localhost:8080');
console.log('  Frontend   →  http://localhost:5173');
console.log('  ─────────────────────────────────────────────────');
console.log('  Ctrl + C para detener todos los procesos.');
console.log('');

for (const command of commands) {
    startProcess(command);
}
