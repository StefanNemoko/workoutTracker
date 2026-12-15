export type Exercise = {
    id: number;
    name: string;
    muscleGroup: string;
    subgroup: string | null;
    isCustom: boolean;
    best: string | null;
};
