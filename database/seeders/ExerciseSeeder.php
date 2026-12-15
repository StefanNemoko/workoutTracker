<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

/**
 * The built-in exercise list. Safe to run on every deploy: it matches on name.
 */
class ExerciseSeeder extends Seeder
{
    /** @var array<string, array<string, list<string>>> group => subgroup ('' for none) => names */
    private const EXERCISES = [
        'chest' => ['' => [
            'Bench press', 'Incline bench press', 'Decline bench press', 'Dumbbell bench press',
            'Incline dumbbell press', 'Cable fly', 'Dumbbell fly', 'Chest press machine', 'Push-up', 'Dip',
        ]],
        'back' => [
            'Lats' => ['Pull-up', 'Chin-up', 'Lat pulldown', 'Close-grip lat pulldown', 'Straight-arm pulldown'],
            'Upper back' => ['Barbell row', 'Dumbbell row', 'Seated cable row', 'T-bar row', 'Chest-supported row'],
            'Lower back' => ['Deadlift', 'Back extension', 'Good morning'],
        ],
        'shoulders' => [
            'Front' => ['Overhead press', 'Seated dumbbell press', 'Arnold press', 'Front raise', 'Shoulder press machine'],
            'Side and rear' => ['Lateral raise', 'Cable lateral raise', 'Face pull', 'Reverse fly', 'Upright row'],
        ],
        'arms' => [
            'Biceps' => ['Barbell curl', 'Dumbbell curl', 'Hammer curl', 'Preacher curl', 'Cable curl', 'Incline dumbbell curl'],
            'Triceps' => ['Triceps pushdown', 'Overhead triceps extension', 'Skull crusher', 'Close-grip bench press', 'Triceps dip'],
            'Forearms' => ['Wrist curl', 'Reverse curl', "Farmer's carry"],
        ],
        'legs' => [
            'Quads' => ['Squat', 'Front squat', 'Leg press', 'Leg extension', 'Bulgarian split squat', 'Lunge', 'Hack squat'],
            'Hamstrings and glutes' => ['Romanian deadlift', 'Lying leg curl', 'Seated leg curl', 'Hip thrust', 'Glute bridge', 'Cable kickback'],
            'Calves' => ['Standing calf raise', 'Seated calf raise'],
        ],
        'core' => ['' => [
            'Plank', 'Hanging leg raise', 'Cable crunch', 'Ab wheel rollout', 'Russian twist', 'Crunch',
        ]],
    ];

    public function run(): void
    {
        foreach (self::EXERCISES as $group => $subgroups) {
            foreach ($subgroups as $subgroup => $names) {
                foreach ($names as $name) {
                    Exercise::updateOrCreate(
                        ['name' => $name, 'is_custom' => false],
                        ['muscle_group' => $group, 'subgroup' => $subgroup === '' ? null : $subgroup],
                    );
                }
            }
        }
    }
}
