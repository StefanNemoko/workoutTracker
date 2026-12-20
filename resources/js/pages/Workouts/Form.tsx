import { closestCenter, DndContext, KeyboardSensor, PointerSensor, useSensor, useSensors, type DragEndEvent } from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { ExerciseForm } from '@/components/ExerciseForm';
import { ExerciseList } from '@/components/ExerciseList';
import { Sheet } from '@/components/Sheet';
import type { Exercise, WorkoutDraft } from '@/types';

type WorkoutExerciseDraft = WorkoutDraft['exercises'][number];
type Props = { workout: WorkoutDraft | null; exercises: Exercise[] };

export default function WorkoutForm({ workout, exercises: availableExercises }: Props) {
    const [name, setName] = useState(workout?.name ?? '');
    const [workoutExercises, setWorkoutExercises] = useState<WorkoutExerciseDraft[]>(workout?.exercises ?? []);
    const [exerciseCatalog, setExerciseCatalog] = useState(availableExercises);
    const [picking, setPicking] = useState(false);
    const [creating, setCreating] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [saving, setSaving] = useState(false);

    const sensors = useSensors(
        useSensor(PointerSensor),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    function onDragEnd({ active, over }: DragEndEvent) {
        if (!over || active.id === over.id) return;
        setWorkoutExercises((current) => {
            const fromIndex = current.findIndex((workoutExercise) => workoutExercise.exerciseId === active.id);
            const toIndex = current.findIndex((workoutExercise) => workoutExercise.exerciseId === over.id);
            return arrayMove(current, fromIndex, toIndex);
        });
    }

    function addExercise(exercise: Exercise) {
        setWorkoutExercises((current) => [...current, { exerciseId: exercise.id, name: exercise.name, targetSets: 3 }]);
        setPicking(false);
        setCreating(false);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        const workoutValues = { name, exercises: workoutExercises.map((workoutExercise) => ({ exercise_id: workoutExercise.exerciseId, target_sets: workoutExercise.targetSets })) };
        const options = {
            onStart: () => setSaving(true),
            onFinish: () => setSaving(false),
            onError: (validationErrors: Record<string, string>) => setErrors(validationErrors),
        };
        if (workout) router.put(`/workouts/${workout.id}`, workoutValues, options);
        else router.post('/workouts', workoutValues, options);
    }

    const exerciseError = (index: number) =>
        errors[`exercises.${index}.exercise_id`] ?? errors[`exercises.${index}.target_sets`];

    return (
        <main className="mx-auto max-w-xl px-4 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(2rem,env(safe-area-inset-bottom))]">
            <Head title={workout ? 'Edit workout' : 'New workout'} />
            <div className="mb-4 flex items-center justify-between">
                <h1 className="text-2xl font-bold">{workout ? 'Edit workout' : 'New workout'}</h1>
                <button type="button" onClick={() => router.visit('/')} className="min-h-10 px-2 text-muted underline">
                    Cancel
                </button>
            </div>

            <form onSubmit={submit}>
                <label className="flex flex-col gap-1">
                    <span className="text-sm text-muted">Name</span>
                    <input
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        placeholder="Push day"
                        maxLength={80}
                        className="h-11 rounded-lg border border-line bg-bg px-3"
                    />
                </label>
                {errors.name && <p className="mt-1 text-sm text-error">{errors.name}</p>}

                <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
                    <SortableContext items={workoutExercises.map((workoutExercise) => workoutExercise.exerciseId)} strategy={verticalListSortingStrategy}>
                        <ul className="mt-4 flex flex-col gap-2">
                            {workoutExercises.map((workoutExercise, index) => (
                                <SortableWorkoutExercise
                                    key={workoutExercise.exerciseId}
                                    workoutExercise={workoutExercise}
                                    error={exerciseError(index)}
                                    onSets={(targetSets) =>
                                        setWorkoutExercises((current) => current.map((otherExercise) => (otherExercise === workoutExercise ? { ...otherExercise, targetSets } : otherExercise)))
                                    }
                                    onRemove={() => setWorkoutExercises((current) => current.filter((otherExercise) => otherExercise !== workoutExercise))}
                                />
                            ))}
                        </ul>
                    </SortableContext>
                </DndContext>
                {errors.exercises && <p className="mt-2 text-sm text-error">{errors.exercises}</p>}

                <Button className="mt-3 w-full" onClick={() => setPicking(true)}>
                    + Add exercise
                </Button>
                <Button type="submit" variant="primary" className="mt-3 w-full" disabled={saving}>
                    Save workout
                </Button>
            </form>

            {workout && (
                <Button variant="danger" className="mt-10 w-full" onClick={() => setDeleting(true)}>
                    Delete workout
                </Button>
            )}

            {picking && (
                <Sheet title="Add exercise" onClose={() => setPicking(false)}>
                    <Button className="mb-4 w-full" onClick={() => setCreating(true)}>
                        + New exercise
                    </Button>
                    <ExerciseList
                        exercises={exerciseCatalog.filter((exercise) => !workoutExercises.some((workoutExercise) => workoutExercise.exerciseId === exercise.id))}
                        onSelect={addExercise}
                    />
                </Sheet>
            )}

            {creating && (
                <Sheet title="New exercise" onClose={() => setCreating(false)}>
                    <ExerciseForm
                        onSaved={(exercise) => {
                            setExerciseCatalog((current) => [...current, exercise]);
                            addExercise(exercise);
                        }}
                    />
                </Sheet>
            )}

            <ConfirmDialog
                open={deleting}
                title={`Delete ${workout?.name}?`}
                message="It disappears from your workouts. Its history and graphs stay."
                confirmLabel="Delete"
                danger
                onCancel={() => setDeleting(false)}
                onConfirm={() => router.delete(`/workouts/${workout!.id}`)}
            />
        </main>
    );
}

type WorkoutExerciseRowProps = {
    workoutExercise: WorkoutExerciseDraft;
    error?: string;
    onSets: (sets: number) => void;
    onRemove: () => void;
};

function SortableWorkoutExercise({ workoutExercise, error, onSets, onRemove }: WorkoutExerciseRowProps) {
    const { attributes, listeners, setNodeRef, setActivatorNodeRef, transform, transition, isDragging } = useSortable({
        id: workoutExercise.exerciseId,
    });

    return (
        <li
            ref={setNodeRef}
            style={{ transform: CSS.Transform.toString(transform), transition }}
            className={`rounded-2xl bg-card p-3 ${isDragging ? 'relative z-10 shadow-lg' : ''}`}
        >
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    ref={setActivatorNodeRef}
                    {...attributes}
                    {...listeners}
                    aria-label={`Move ${workoutExercise.name}`}
                    className="flex min-h-10 min-w-10 cursor-grab touch-none items-center justify-center text-muted"
                >
                    ⠿
                </button>
                <span className="flex-1 font-semibold">{workoutExercise.name}</span>
                <button type="button" onClick={onRemove} className="min-h-10 px-2 text-sm text-muted underline">
                    Remove
                </button>
            </div>
            <div className="mt-2 flex items-center justify-between pl-12">
                <span className="text-sm text-muted">Sets</span>
                <div className="flex items-center gap-3">
                    <Button aria-label="Fewer sets" disabled={workoutExercise.targetSets <= 1} onClick={() => onSets(workoutExercise.targetSets - 1)} className="w-10 px-0">
                        −
                    </Button>
                    <span className="w-5 text-center font-bold" aria-live="polite">
                        {workoutExercise.targetSets}
                    </span>
                    <Button aria-label="More sets" disabled={workoutExercise.targetSets >= 20} onClick={() => onSets(workoutExercise.targetSets + 1)} className="w-10 px-0">
                        +
                    </Button>
                </div>
            </div>
            {error && <p className="mt-2 text-sm text-error">{error}</p>}
        </li>
    );
}
