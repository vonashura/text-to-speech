<?php

namespace App\Services;

/**
 * Filtro básico de profanidades para los mensajes del chat.
 *
 * En producción, puedes reemplazar la lista hardcoded por una tabla
 * en base de datos o por el paquete 'wamania/php-stemmer' con diccionarios.
 *
 * Se aplica antes de enviar el texto a la API de TTS.
 */
class ProfanityFilterService
{
    /**
     * Lista básica de palabras prohibidas (español).
     * Personalizable desde config/profanity.php o base de datos.
     */
    private array $blocklist = [
        'puta',
        'puto',
        'mierda',
        'coño',
        'joder',
        'hostia',
        'maricón',
        'gilipollas',
        'imbécil',
        'idiota',
        'cabrón',
        // Añadir más según las necesidades del streamer
    ];

    /**
     * Devuelve true si el mensaje contiene alguna palabra bloqueada.
     */
    public function contains(string $message): bool
    {
        $normalizedMessage = mb_strtolower($message);

        foreach ($this->blocklist as $word) {
            if (str_contains($normalizedMessage, mb_strtolower($word))) {
                return true;
            }
        }

        return false;
    }
}
