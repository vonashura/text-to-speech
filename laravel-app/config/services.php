<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Cloud Text-to-Speech
    |--------------------------------------------------------------------------
    */
    'google_tts' => [
        'api_key' => env('GOOGLE_TTS_API_KEY', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Twitch OAuth (via Laravel Socialite)
    |--------------------------------------------------------------------------
    */
    'twitch' => [
        'client_id' => env('TWITCH_CLIENT_ID', ''),
        'client_secret' => env('TWITCH_CLIENT_SECRET', ''),
        'redirect' => env('TWITCH_REDIRECT_URI', '/auth/twitch/callback'),
        'bot_oauth_token' => env('TWITCH_BOT_OAUTH_TOKEN', ''),
        'bot_username' => env('TWITCH_BOT_USERNAME', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | TikTok (solo UniqueId, sin OAuth público de stream)
    |--------------------------------------------------------------------------
    */
    'tiktok' => [
        // TikTok no ofrece API pública de chat de live.
        // Se utiliza la librería tiktok-live-connector (Node.js) como proxy,
        // que llama a nuestro endpoint interno para despachar el job TTS.
        'internal_secret' => env('TIKTOK_INTERNAL_SECRET', ''),
        // URL del worker Python/Node que hace de proxy del chat de TikTok Live
        'worker_url' => env('TIKTOK_WORKER_URL', 'http://localhost:9000'),
    ],

];
