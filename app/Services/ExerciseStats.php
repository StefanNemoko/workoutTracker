<?php

namespace App\Services;

/**
 * Graph values for one exercise in one workout. A set is ['number' => int, 'weight' => ?float, 'reps' => int];
 * weight null means bodyweight.
 */
class ExerciseStats
{
    /** Estimated one-rep max (Epley); a single rep is the weight itself. */
    public function oneRepMax(float $weight, int $reps): float
    {
        return round($reps === 1 ? $weight : $weight * (1 + $reps / 30), 1);
    }

    /**
     * The highest estimated one-rep max, or the most reps when no weight was used.
     *
     * @param  non-empty-list<array{number: int, weight: ?float, reps: int}>  $sets
     * @return array{number: int, weight: ?float, reps: int}
     */
    public function bestSet(array $sets): array
    {
        $weighted = array_values(array_filter($sets, fn (array $set) => $set['weight'] !== null));

        $score = $weighted
            ? fn (array $set) => $this->oneRepMax($set['weight'], $set['reps'])
            : fn (array $set) => $set['reps'];

        return array_reduce($weighted ?: $sets, fn (?array $best, array $set) => $best === null || $score($set) > $score($best) ? $set : $best);
    }

    /**
     * Weight graphs use weighted sets only; reps uses every set.
     *
     * @param  list<array{number: int, weight: ?float, reps: int}>  $sets
     * @return array{oneRepMax: ?float, weight: ?float, volume: ?float, reps: int}
     */
    public function point(array $sets): array
    {
        $weighted = array_filter($sets, fn (array $set) => $set['weight'] !== null);

        return [
            'oneRepMax' => $weighted ? max(array_map(fn ($set) => $this->oneRepMax($set['weight'], $set['reps']), $weighted)) : null,
            'weight' => $weighted ? round((float) max(array_column($weighted, 'weight')), 1) : null,
            'volume' => $weighted ? round(array_sum(array_map(fn ($set) => $set['weight'] * $set['reps'], $weighted)), 1) : null,
            'reps' => $sets ? max(array_column($sets, 'reps')) : 0,
        ];
    }

    /** "80 × 7", "82.5 × 6", or "12 reps" for bodyweight. */
    public function format(array $set): string
    {
        if ($set['weight'] === null) {
            return "{$set['reps']} reps";
        }

        $weight = rtrim(rtrim(number_format($set['weight'], 2, '.', ''), '0'), '.');

        return "{$weight} × {$set['reps']}";
    }
}
