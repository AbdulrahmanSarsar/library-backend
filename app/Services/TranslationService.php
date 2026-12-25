<?php

namespace App\Services;

use Stichoza\GoogleTranslate\GoogleTranslate;

class TranslationService
{
    public function toEnglish(?string $text): ?string
    {
        if (blank($text)) {
            return $text;
        }

        try {
            return GoogleTranslate::trans($text, 'en', 'ar');
        } catch (\Throwable $e) {
            return $text;
        }
    }
}