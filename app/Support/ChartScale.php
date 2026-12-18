<?php

namespace App\Support;

class ChartScale
{
    /**
     * Get round axis values from 0 up to at least the highest value.
     *
     * @return non-empty-array<int, float>
     */
    public static function ticks(float $highest): array
    {
        if ($highest <= 0) {
            return [0.0, 1.0];
        }

        $magnitude = 10 ** floor(log10($highest / 4));
        $step = 10 * $magnitude;

        foreach ([1, 2, 2.5, 5] as $factor) {
            if ($factor * $magnitude * 4 >= $highest) {
                $step = $factor * $magnitude;
                break;
            }
        }

        return array_map(fn (int $index) => round($index * $step, 6), range(0, (int) ceil(round($highest / $step, 6))));
    }
}
