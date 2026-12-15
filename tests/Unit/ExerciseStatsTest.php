<?php

namespace Tests\Unit;

use App\Services\ExerciseStats;
use PHPUnit\Framework\TestCase;

class ExerciseStatsTest extends TestCase
{
    private function set(?float $weight, int $reps, int $number = 1): array
    {
        return ['number' => $number, 'weight' => $weight, 'reps' => $reps];
    }

    public function test_calculates_a_graph_point(): void
    {
        $stats = new ExerciseStats;
        $this->assertSame(98.7, $stats->oneRepMax(80, 7));
        $this->assertSame(100.0, $stats->oneRepMax(100, 1));
        $this->assertSame(['oneRepMax' => 98.7, 'weight' => 80.0, 'volume' => 1440.0, 'reps' => 7],
            $stats->point([$this->set(80, 7), $this->set(80, 6), $this->set(80, 5)]));
        $this->assertSame(['oneRepMax' => null, 'weight' => null, 'volume' => null, 'reps' => 12],
            $stats->point([$this->set(null, 12), $this->set(null, 9)]));
        $this->assertSame(['oneRepMax' => 13.3, 'weight' => 10.0, 'volume' => 100.0, 'reps' => 15],
            $stats->point([$this->set(null, 15), $this->set(10, 10)]));
    }

    public function test_best_set_is_the_highest_one_rep_max(): void
    {
        $stats = new ExerciseStats;
        $best = $stats->bestSet([$this->set(100, 1, 1), $this->set(90, 6, 2), $this->set(95, 2, 3)]);
        $this->assertSame(2, $best['number']);
    }

    public function test_best_bodyweight_set_has_the_most_reps(): void
    {
        $stats = new ExerciseStats;
        $this->assertSame(2, $stats->bestSet([$this->set(null, 8, 1), $this->set(null, 11, 2)])['number']);
    }

    public function test_formats_sets(): void
    {
        $stats = new ExerciseStats;
        $this->assertSame('80 × 7', $stats->format($this->set(80.0, 7)));
        $this->assertSame('82.5 × 6', $stats->format($this->set(82.5, 6)));
        $this->assertSame('12 reps', $stats->format($this->set(null, 12)));
    }
}
