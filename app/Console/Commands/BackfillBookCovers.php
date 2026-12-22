<?php

namespace App\Console\Commands;

use App\Models\CentralItem;
use App\Services\IsbnLookupService;
use Illuminate\Console\Command;

class BackfillBookCovers extends Command
{
    protected $signature = 'catalog:backfill-covers
        {--dry-run : Apenas simula e mostra quais capas seriam encontradas sem gravar no banco}
        {--limit=0 : Quantidade máxima de obras sem capa para verificar (0 = todas)}';

    protected $description = 'Busca capas faltantes nas fontes externas (Google Books / Open Library) para obras sem cover_url no catálogo central.';

    public function handle(IsbnLookupService $isbnLookupService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));

        $items = CentralItem::orderBy('id')->get()->filter(function (CentralItem $item) {
            $coverUrl = $item->metadata['cover_url'] ?? null;
            return empty(is_string($coverUrl) ? trim($coverUrl) : $coverUrl);
        })->values();

        if ($limit > 0) {
            $items = $items->take($limit)->values();
        }

        if ($items->isEmpty()) {
            $this->info('Todas as obras já possuem capa cadastrada.');
            return self::SUCCESS;
        }

        $checked = 0;
        $updated = 0;
        $missing = [];

        foreach ($items as $item) {
            $checked++;
            $meta = is_array($item->metadata) ? $item->metadata : [];
            $title = $meta['title'] ?? $item->title;
            $author = $meta['author'] ?? null;

            $coverUrl = $isbnLookupService->findCoverUrl($item->isbn, $title, $author);

            if ($coverUrl) {
                $updated++;
                if ($dryRun) {
                    $this->line("[DRY-RUN] #{$item->id} {$item->title} -> {$coverUrl}");
                } else {
                    $meta['cover_url'] = $coverUrl;
                    $item->metadata = $meta;
                    $item->save();
                    $this->line("[OK] #{$item->id} {$item->title} -> {$coverUrl}");
                }
            } else {
                $missing[] = "#{$item->id} {$item->title}" . ($item->isbn ? " (ISBN {$item->isbn})" : ' (sem ISBN)');
                $this->line("[SEM CAPA] #{$item->id} {$item->title}");
            }
        }

        $this->newLine();
        $actionLabel = $dryRun ? 'encontradas (dry-run)' : 'atualizadas';
        $this->info("Resumo: {$checked} verificadas, {$updated} {$actionLabel}, " . count($missing) . ' ainda sem capa.');

        return self::SUCCESS;
    }
}
