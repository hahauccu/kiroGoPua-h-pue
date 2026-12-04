<?php

namespace App\Console\Commands;

use App\Domain\Poems\PoemFile;
use Illuminate\Console\Command;

/**
 * php artisan poems:translation-queue [--set=] [--limit=10]  (CONT-REQ-006)
 */
class TranslationQueue extends Command
{
    protected $signature = 'poems:translation-queue {--set=liushi-jiazi} {--limit=10}';

    protected $description = 'List poems that have original lines but no translation or explanation yet (JSON)';

    public function handle(PoemFile $poems): int
    {
        $set = (string) $this->option('set');
        $limit = max(1, (int) $this->option('limit'));
        $queue = [];

        foreach ($poems->read($set)['poems'] as $poem) {
            $hasLines = is_array($poem['lines'] ?? null);
            $missing = ($poem['translation']['en'] ?? null) === null || ($poem['explanation']['zh'] ?? null) === null || ($poem['explanation']['en'] ?? null) === null;

            if ($hasLines && $missing) {
                $queue[] = ['number' => $poem['number'], 'ganzhi' => $poem['ganzhi'], 'lines' => $poem['lines']];
            }
        }

        $this->line(json_encode([
            'set' => $set,
            'remaining' => count($queue),
            'poems' => array_slice($queue, 0, $limit),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
