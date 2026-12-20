export type Exercise = {
    id: number;
    name: string;
    muscleGroup: string;
    subgroup: string | null;
    isCustom: boolean;
    best: string | null;
};

export type WorkoutSummary = {
    id: number;
    name: string;
    exerciseCount: number;
    lastDoneAt: string | null;
};

export type WorkoutDraft = {
    id: number;
    name: string;
    exercises: { exerciseId: number; name: string; targetSets: number }[];
};

export type { SetValue } from '@/lib/numbers';

export type PastSession = { id: number; workoutName: string; startedAt: string; finishedAt: string };

export type SessionProps = {
    session: { id: number; workoutName: string; startedAt: string; stale: boolean; lastSetAt: string | null };
    exercises: {
        id: number;
        exerciseId: number;
        name: string;
        targetSets: number;
        sets: import('@/lib/numbers').SetValue[];
        last: { date: string; workoutName: string | null; sets: import('@/lib/numbers').SetValue[] } | null;
    }[];
};
