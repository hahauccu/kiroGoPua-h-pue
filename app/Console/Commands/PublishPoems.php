<?php

namespace App\Console\Commands;

use App\Domain\Poems\PoemFile;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * php artisan poems:publish [--set=]  (CONT-REQ-014)
 *
 * Drafts with grade, translation, explanations and source become published.
 * Review stays false until a person checks each poem.
 */
class PublishPoems extends Command
{
    protected $signature = 'poems:publish {--set=liushi-jiazi}';

    protected $description = 'Publish drafts that have every field filled in';

    public function handle(PoemFile $poems): int
    {
        $set = (string) $this->option('set');
        $data = $poems->read($set);
        $published = $missing = [];

        foreach ($data['poems'] as $i => $poem) {
            if ($poem['status'] !== 'draft') {
                continue;
            }

            $complete = ($poem['grade'] ?? null) !== null
                && ($poem['translation']['en'] ?? null) !== null
                && ($poem['explanation']['zh'] ?? null) !== null
                && ($poem['explanation']['en'] ?? null) !== null
                && ($poem['source'] ?? null) !== null;

            if ($complete) {
                $data['poems'][$i]['status'] = 'published';
                $published[] = $poem['number'];
            } else {
                $missing[] = $poem['number'];
            }
        }

        try {
            $poems->write($set, $data);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$set}: published ".count($published).' poem(s).');
        if ($missing !== []) {
            $this->warn('Still missing content: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }
}
