#!/usr/bin/env node

import { spawn } from 'node:child_process';

const processes = [];
let shuttingDown = false;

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
        const reason = signal ? `signal ${signal}` : `code ${code}`;
        console.log(`[${definition.name}] exited with ${reason}`);

        if (!shuttingDown && code !== 0) {
            console.error(`[${definition.name}] termino con error. Cerrando los demas procesos...`);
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

    setTimeout(() => {
        for (const child of processes) {
            if (!child.killed) {
                child.kill('SIGKILL');
            }
        }
        process.exit(exitCode);
    }, 3000).unref();
}

process.on('SIGINT', () => {
    console.log('\nDeteniendo procesos...');
    shutdown(0);
});

process.on('SIGTERM', () => {
    shutdown(0);
});

console.log('Iniciando entorno de desarrollo...');
for (const command of commands) {
    startProcess(command);
}
