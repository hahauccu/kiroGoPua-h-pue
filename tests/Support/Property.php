<?php

namespace Tests\Support;

use PHPUnit\Framework\Assert;
use Throwable;

/**
 * Minimal property-based testing for Pest (RNG-REQ-009).
 *
 * $generate receives a seeded RandomSource and returns the arguments for one case.
 * $property must not throw and must not return false.
 * Set PBT_SEED to replay a failing run.
 */
final class Property
{
    /**
     * @param  callable(SeededRandomSource): array<int|string, mixed>  $generate
     * @param  callable(mixed ...): mixed  $property
     * @return int the seed that was used
     */
    public static function forAll(callable $generate, callable $property, int $runs = 200): int
    {
        $env = getenv('PBT_SEED');
        $seed = ($env !== false && $env !== '') ? (int) $env : random_int(0, PHP_INT_MAX);
        $rng = new SeededRandomSource($seed);

        for ($run = 1; $run <= $runs; $run++) {
            $input = $generate($rng);

            try {
                $result = $property(...$input);
            } catch (Throwable $e) {
                throw self::failure($seed, $run, $input, $e->getMessage(), $e);
            }

            if ($result === false) {
                throw self::failure($seed, $run, $input, 'property returned false');
            }

            // Count each passing case as an assertion so PHPUnit reports the real amount of checking.
            Assert::assertTrue(true);
        }

        return $seed;
    }

    /** @param array<int|string, mixed> $input */
    private static function failure(int $seed, int $run, array $input, string $reason, ?Throwable $previous = null): PropertyFailed
    {
        return new PropertyFailed(
            "Property failed on run {$run} with seed {$seed}: {$reason}\n"
            .'Input: '.var_export($input, true)."\n"
            ."Reproduce: PBT_SEED={$seed} ./vendor/bin/pest --filter='<test name>'",
            previous: $previous,
        );
    }
}
