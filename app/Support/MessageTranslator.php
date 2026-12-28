<?php

declare(strict_types=1);

namespace App\Support;

use App\Shared\ValueObject\Message;

/**
 * Message Translator
 *
 * Menerjemahkan Message VO (key + params + domain) menggunakan
 * translator Laravel. File translasi memakai flat dotted keys
 * (misal 'resource.not_found') sehingga pesan diterjemahkan lewat
 * Arr::get literal-key lookup, lalu placeholder {param} disubstitusi
 * manual — padanan translator Yii3 di proyek sumber.
 */
final class MessageTranslator
{
    public static function translate(Message $message, string $defaultDomain = 'app'): string
    {
        $domain = $message->getDomain() ?? $defaultDomain;
        $key = $message->getKey();

        // Translasi domain berada di lang/{locale}/messages/{domain}.php
        // — subdirektori messages/ menghindari tabrakan dengan grup
        // translasi bawaan Laravel (validation, auth, pagination).
        $fullKey = 'messages/'.$domain.'.'.$key;

        $text = __($fullKey);

        // Jika translasi tidak ditemukan, Laravel mengembalikan key apa adanya
        if ($text === $fullKey) {
            $text = $key;
        }

        foreach ($message->getParams() as $name => $value) {
            if (is_scalar($value) || $value instanceof \Stringable) {
                $text = str_replace('{'.$name.'}', (string) $value, $text);
            }
        }

        return $text;
    }
}
