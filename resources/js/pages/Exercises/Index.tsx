import { router } from '@inertiajs/react';
import { useState } from 'react';
import { AppLayout } from '@/components/AppLayout';
import { Button } from '@/components/Button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { ExerciseForm } from '@/components/ExerciseForm';
import { ExerciseList } from '@/components/ExerciseList';
import { Sheet } from '@/components/Sheet';
import type { Exercise } from '@/types';

type Props = { exercises: Exercise[] };

export default function ExercisesIndex({ exercises }: Props) {
    const [creating, setCreating] = useState(false);
    const [editing, setEditing] = useState<Exercise | null>(null);
    const [archiving, setArchiving] = useState<Exercise | null>(null);

    const reload = () => router.reload({ only: ['exercises'] });

    return (
        <AppLayout
            title="Exercises"
            action={
                <Button onClick={() => setCreating(true)} variant="primary">
                    + New
                </Button>
            }
        >
            <ExerciseList
                exercises={exercises}
                onSelect={(exercise) => router.visit(`/exercises/${exercise.id}`)}
                rowAction={(exercise) =>
                    exercise.isCustom && (
                        <button
                            type="button"
                            onClick={() => setEditing(exercise)}
                            className="min-h-10 px-3 text-sm text-muted underline"
                            aria-label={`Edit ${exercise.name}`}
                        >
                            Edit
                        </button>
                    )
                }
            />

            {creating && (
                <Sheet title="New exercise" onClose={() => setCreating(false)}>
                    <ExerciseForm
                        onSaved={() => {
                            setCreating(false);
                            reload();
                        }}
                    />
                </Sheet>
            )}

            {editing && (
                <Sheet title="Edit exercise" onClose={() => setEditing(null)}>
                    <ExerciseForm
                        exercise={editing}
                        onSaved={() => {
                            setEditing(null);
                            reload();
                        }}
                    />
                    <Button variant="danger" className="mt-8 w-full" onClick={() => setArchiving(editing)}>
                        Archive exercise
                    </Button>
                </Sheet>
            )}

            <ConfirmDialog
                open={archiving !== null}
                title={`Archive ${archiving?.name}?`}
                message="It disappears from the list. Its history and graph stay."
                confirmLabel="Archive"
                danger
                onCancel={() => setArchiving(null)}
                onConfirm={() => {
                    const exercise = archiving!;
                    setArchiving(null);
                    setEditing(null);
                    router.delete(`/exercises/${exercise.id}`);
                }}
            />
        </AppLayout>
    );
}
