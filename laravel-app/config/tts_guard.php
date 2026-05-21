<?php

/**
 * Configuración del sistema de protección TTS.
 *
 * Todos los valores se leen desde aquí — NUNCA hardcodeados en el código.
 * En el futuro, el panel web sobreescribirá estos valores por usuario
 * leyendo desde StreamSettings en lugar de este archivo.
 *
 * Para cambiar un límite: edita este archivo y ejecuta:
 *   php artisan config:clear
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Límite de longitud de mensaje
    |--------------------------------------------------------------------------
    | Mensajes más largos que este límite serán ignorados.
    | Valor razonable: 150 chars (aprox 10 segundos de voz).
    */
    'max_message_length' => (int) env('TTS_MAX_MESSAGE_LENGTH', 150),

    /*
    |--------------------------------------------------------------------------
    | Cooldown por usuario (segundos)
    |--------------------------------------------------------------------------
    | Un mismo chatter no puede triggear TTS más de una vez en este intervalo.
    | Evita spam de un único usuario.
    | 0 = desactivado.
    */
    'user_cooldown_seconds' => (int) env('TTS_USER_COOLDOWN_SECONDS', 10),

    /*
    |--------------------------------------------------------------------------
    | Detección de mensajes duplicados (segundos)
    |--------------------------------------------------------------------------
    | Si el mismo chatter envía el mismo texto en este intervalo, se ignora.
    | 0 = desactivado.
    */
    'duplicate_window_seconds' => (int) env('TTS_DUPLICATE_WINDOW_SECONDS', 30),

    /*
    |--------------------------------------------------------------------------
    | Rate limit global por streamer (mensajes / ventana)
    |--------------------------------------------------------------------------
    | Máximo de mensajes TTS globales procesados en la ventana de tiempo.
    | Evita picos de coste en chats muy activos.
    | 0 = desactivado.
    */
    'global_rate_limit' => (int) env('TTS_GLOBAL_RATE_LIMIT', 5),
    'global_rate_window_seconds' => (int) env('TTS_GLOBAL_RATE_WINDOW_SECONDS', 10),

    /*
    |--------------------------------------------------------------------------
    | Longitud mínima de mensaje
    |--------------------------------------------------------------------------
    | Mensajes muy cortos (emojis, "jaja", "xd") suelen no aportar valor TTS.
    | 0 = desactivado.
    */
    'min_message_length' => (int) env('TTS_MIN_MESSAGE_LENGTH', 3),

];
