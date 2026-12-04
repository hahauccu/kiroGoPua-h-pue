<?php

namespace App\Console\Commands;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemValidator;
use Illuminate\Console\Command;
use Throwable;

/**
 * php artisan poems:validate [set] [--complete]  (POEM-REQ-009)
 */
class ValidatePoems extends Command
{
    protected $signature = 'poems:validate {set=liushi-jiazi : Poem set name} {--complete : Also fail while poems are pending or unreviewed}';

    protected $description = 'Check a poem set file for format errors';

    public function handle(PoemCatalog $catalog, PoemValidator $validator): int
    {
        $set = (string) $this->argument('set');

        try {
            $data = $catalog->read($set);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $errors = $validator->errors($data);
        foreach ($errors as $error) {
            $this->error($error);
        }

        $incomplete = $validator->incomplete($data);
        $published = count($data['poems']) - count(array_filter($data['poems'], fn ($p) => ($p['status'] ?? null) !== 'published'));
        $this->line("{$set}: {$published} published, ".count($incomplete).' pending or unreviewed, '.count($errors).' format error(s).');

        if ($errors !== []) {
            return self::FAILURE;
        }

        if ($this->option('complete') && $incomplete !== []) {
            $this->error('Not complete yet: '.implode(', ', $incomplete));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
