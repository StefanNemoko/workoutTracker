<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Named workout_sessions because Laravel's own `sessions` table holds logins.
        Schema::create('workout_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained();
            $table->string('workout_name');
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable()->index();
            $table->timestamps();
        });

        // At most one workout in progress, even if Start is tapped twice at once.
        DB::statement('CREATE UNIQUE INDEX one_active_session ON workout_sessions ((finished_at IS NULL)) WHERE finished_at IS NULL');

        Schema::create('session_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained();
            $table->unsignedSmallInteger('position');
            $table->unsignedTinyInteger('target_sets');
            $table->timestamps();
            $table->index('exercise_id');
        });

        Schema::create('set_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('set_number');
            $table->unsignedSmallInteger('reps');
            $table->decimal('weight', 6, 2)->nullable();
            $table->timestamps();
            $table->unique(['session_exercise_id', 'set_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('set_logs');
        Schema::dropIfExists('session_exercises');
        Schema::dropIfExists('workout_sessions');
    }
};
