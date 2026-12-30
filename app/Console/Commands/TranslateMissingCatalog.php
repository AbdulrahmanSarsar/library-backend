<?php

namespace App\Console\Commands;

use App\Services\TranslationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TranslateMissingCatalog extends Command
{
    protected $signature = 'catalog:translate-missing {--limit=50}';

    protected $description = 'Translate missing English catalog fields using the optional configured translation service';

    public function handle(TranslationService $translator): int
    {
        if (! $translator->enabled()) {
            $this->info('Translation provider not configured; leaving original and manual translations unchanged.');

            return self::SUCCESS;
        }

        $remaining = max(1, min(200, (int) $this->option('limit')));
        foreach ([
            ['categories', 'name_ar', 'name_en', 100],
            ['authors', 'name', 'name_en', 120],
            ['authors', 'bio', 'bio_en', 2000],
            ['books', 'title', 'title_en', 200],
            ['books', 'description', 'description_en', 10000],
        ] as [$table, $source, $target, $max]) {
            $query = DB::table($table)->whereNotNull($source)->where($source, '!=', '')
                ->where(fn ($q) => $q->whereNull($target)->orWhere($target, ''));
            if ($table === 'books') {
                $query->whereNull('deleted_at');
            }
            foreach ($query->orderBy('id')->limit($remaining)->get(['id', $source]) as $row) {
                $remaining--;
                $translated = $translator->toEnglish($row->{$source});
                if ($translated !== null && mb_strlen($translated) <= $max) {
                    // Do not overwrite a manual translation or a source edited during the request.
                    DB::table($table)->where('id', $row->id)->where($source, $row->{$source})
                        ->where(fn ($q) => $q->whereNull($target)->orWhere($target, ''))
                        ->update([$target => $translated]);
                }
                if ($remaining <= 0) {
                    return self::SUCCESS;
                }
            }
        }

        return self::SUCCESS;
    }
}
