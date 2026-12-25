<?php

namespace App\Models\Concerns;

use App\Services\TranslationService;

trait AutoTranslates
{
    protected static function bootAutoTranslates(): void
    {
        static::saving(function ($model) {
            $pairs = $model->translatablePairs ?? [];
            $translator = app(TranslationService::class);

            foreach ($pairs as $arColumn => $enColumn) {
                $needsTranslation = blank($model->{$enColumn})
                    || ($model->isDirty($arColumn) && ! $model->isDirty($enColumn));

                if ($needsTranslation && filled($model->{$arColumn})) {
                    $model->{$enColumn} = $translator->toEnglish($model->{$arColumn});
                }
            }
        });
    }
}