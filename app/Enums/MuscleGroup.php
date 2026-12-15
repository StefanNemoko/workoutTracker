<?php

namespace App\Enums;

enum MuscleGroup: string
{
    case Chest = 'chest';
    case Back = 'back';
    case Shoulders = 'shoulders';
    case Arms = 'arms';
    case Legs = 'legs';
    case Core = 'core';

    /**
     * The subgroups shown under this group, in display order. Empty when the group has none.
     *
     * @return list<string>
     */
    public function subgroups(): array
    {
        return match ($this) {
            self::Back => ['Lats', 'Upper back', 'Lower back'],
            self::Shoulders => ['Front', 'Side and rear'],
            self::Arms => ['Biceps', 'Triceps', 'Forearms'],
            self::Legs => ['Quads', 'Hamstrings and glutes', 'Calves'],
            self::Chest, self::Core => [],
        };
    }
}
