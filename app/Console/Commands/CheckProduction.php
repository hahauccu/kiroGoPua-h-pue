<?php

namespace App\Console\Commands;

use App\Support\Deployment\CheckResult;
use App\Support\Deployment\ProductionChecks;
use App\Support\Deployment\ProductionFactsCollector;
use Illuminate\Console\Command;

/**
 * php artisan app:check-production [--json]  (DEPL-REQ-004)
 *
 * Prints every check in a fixed order and exits 1 when any check fails.
 * The output names rules, never configured values (DEPL-REQ-006).
 */
class CheckProduction extends Command
{
    protected $signature = 'app:check-production {--json : Print the results as JSON}';

    protected $description = 'Check that this environment is configured for production';

    public function handle(ProductionFactsCollector $collector): int
    {
        $results = ProductionChecks::evaluate($collector->collect());
        $passes = ProductionChecks::passes($results);

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'passes' => $passes,
                'checks' => array_map(fn (CheckResult $result) => $result->toArray(), $results),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        } else {
            foreach ($results as $result) {
                $this->line(sprintf('%-4s  %-16s %s', $result->status->value, $result->key, $result->message));
            }
            $this->newLine();
            $this->line($passes ? 'All required checks pass.' : 'At least one check fails.');
        }

        return $passes ? self::SUCCESS : self::FAILURE;
    }
}
