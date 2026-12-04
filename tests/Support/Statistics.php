<?php

namespace Tests\Support;

/**
 * Small statistics helpers for distribution tests. Critical values are computed,
 * not copied from memory: the chi-square survival function is the regularized
 * upper incomplete gamma function Q(df/2, x/2).
 */
final class Statistics
{
    /**
     * @param  array<int, int|float>  $observed
     * @param  array<int, int|float>  $expected
     */
    public static function chiSquare(array $observed, array $expected): float
    {
        $sum = 0.0;
        foreach ($observed as $i => $o) {
            $sum += ($o - $expected[$i]) ** 2 / $expected[$i];
        }

        return $sum;
    }

    /** P(X > x) for a chi-square distribution with $df degrees of freedom. */
    public static function chiSquareSurvival(int $df, float $x): float
    {
        return $x <= 0 ? 1.0 : self::upperGammaQ($df / 2, $x / 2);
    }

    /** The x with P(X > x) = $alpha, found by bisection. */
    public static function chiSquareCritical(int $df, float $alpha): float
    {
        [$low, $high] = [0.0, 1000.0];
        for ($i = 0; $i < 200; $i++) {
            $mid = ($low + $high) / 2;
            self::chiSquareSurvival($df, $mid) > $alpha ? $low = $mid : $high = $mid;
        }

        return ($low + $high) / 2;
    }

    /** Regularized upper incomplete gamma Q(a, x) (Numerical Recipes: series below a+1, continued fraction above). */
    private static function upperGammaQ(float $a, float $x): float
    {
        $lnGammaA = self::lnGamma($a);

        if ($x < $a + 1) {
            $sum = $term = 1 / $a;
            for ($n = 1; $n < 1000; $n++) {
                $term *= $x / ($a + $n);
                $sum += $term;
                if (abs($term) < abs($sum) * 1e-15) {
                    break;
                }
            }

            return 1 - $sum * exp(-$x + $a * log($x) - $lnGammaA);
        }

        $b = $x + 1 - $a;
        $c = 1 / 1e-300;
        $d = 1 / $b;
        $h = $d;
        for ($i = 1; $i < 1000; $i++) {
            $an = -$i * ($i - $a);
            $b += 2;
            $d = $an * $d + $b;
            $d = abs($d) < 1e-300 ? 1e-300 : $d;
            $c = $b + $an / $c;
            $c = abs($c) < 1e-300 ? 1e-300 : $c;
            $d = 1 / $d;
            $delta = $d * $c;
            $h *= $delta;
            if (abs($delta - 1) < 1e-15) {
                break;
            }
        }

        return exp(-$x + $a * log($x) - $lnGammaA) * $h;
    }

    /** ln Γ(x) by the Lanczos approximation. */
    private static function lnGamma(float $x): float
    {
        $g = [76.18009172947146, -86.50532032941677, 24.01409824083091, -1.231739572450155, 0.1208650973866179e-2, -0.5395239384953e-5];
        $y = $x;
        $tmp = $x + 5.5;
        $tmp -= ($x + 0.5) * log($tmp);
        $ser = 1.000000000190015;
        foreach ($g as $coefficient) {
            $ser += $coefficient / ++$y;
        }

        return -$tmp + log(2.5066282746310005 * $ser / $x);
    }
}
