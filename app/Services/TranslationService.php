<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TranslationService
{
    public function enabled(): bool
    {
        return filled(config('services.translation.key'));
    }

    public function toEnglish(string $text): ?string
    {
        if (! $this->enabled() || blank($text)) {
            return null;
        }

        try {
            $response = Http::asJson()->withHeaders(['X-Goog-Api-Key' => config('services.translation.key')])
                ->timeout(10)->post('https://translation.googleapis.com/language/translate/v2', [
                    'q' => $text,
                    'source' => 'ar',
                    'target' => 'en',
                    'format' => 'text',
                ]);
            $translated = $response->successful() ? $response->json('data.translations.0.translatedText') : null;

            return is_string($translated) && filled($translated) ? html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;
        } catch (\Throwable $e) {
            Log::warning('Catalog translation failed.', ['exception' => $e::class]);

            return null;
        }
    }
}
