import { useEffect, useState } from 'react';
import { formatSet, type SetValue } from '@/lib/numbers';
import { formatDate } from '@/lib/time';

export type Metric = 'oneRepMax' | 'weight' | 'volume' | 'reps';

export type ChartSession = {
    id: number;
    finishedAt: string;
    sets: SetValue[];
    point: { oneRepMax: number | null; weight: number | null; volume: number | null; reps: number };
};

type Props = {
    /** Newest first, as the page receives them. */
    sessions: ChartSession[];
    metric: Metric;
};

const WIDTH = 320;
const HEIGHT = 160;
const PAD = { top: 12, right: 14, bottom: 22, left: 40 };

function formatValue(value: number, metric: Metric) {
    const number = value.toLocaleString('en-GB', { maximumFractionDigits: 1 });
    return metric === 'reps' ? `${number} reps` : `${number} kg`;
}

/** Three round tick values covering min..max, so the axis fits the data instead of starting at 0. */
function ticks(min: number, max: number): number[] {
    const span = max - min || Math.max(Math.abs(max) * 0.1, 1);
    const raw = span / 2;
    const magnitude = 10 ** Math.floor(Math.log10(raw));
    const step = [1, 2, 2.5, 5, 10].map((m) => m * magnitude).find((s) => s >= raw)!;
    const low = Math.floor(min / step) * step;
    const values = [low, low + step, low + 2 * step];
    while (values[values.length - 1] < max) values.push(values[values.length - 1] + step);
    return values;
}

export function ProgressChart({ sessions, metric }: Props) {
    const points = sessions
        .filter((s) => s.point[metric] !== null)
        .map((s) => ({ session: s, value: s.point[metric] as number, time: new Date(s.finishedAt).getTime() }))
        .reverse();
    const [selected, setSelected] = useState(points.length - 1);

    useEffect(() => setSelected(points.length - 1), [metric, points.length]);

    if (points.length === 0) {
        return <p className="rounded-2xl bg-card p-4 text-muted">Log this exercise to see your progress here.</p>;
    }

    const current = points[Math.min(selected, points.length - 1)];
    const values = points.map((p) => p.value);
    const axis = ticks(Math.min(...values), Math.max(...values));
    const [yMin, yMax] = [axis[0], axis[axis.length - 1]];
    const [tMin, tMax] = [points[0].time, points[points.length - 1].time];
    const plotWidth = WIDTH - PAD.left - PAD.right;
    const plotHeight = HEIGHT - PAD.top - PAD.bottom;
    const x = (time: number) => (tMax === tMin ? PAD.left + plotWidth / 2 : PAD.left + ((time - tMin) / (tMax - tMin)) * plotWidth);
    const y = (value: number) => PAD.top + plotHeight - ((value - yMin) / (yMax - yMin || 1)) * plotHeight;
    const hitWidth = Math.max(24, Math.min(48, plotWidth / points.length));
    const dateLabels = points.length === 1 ? [points[0]] : [points[0], points[points.length - 1]];

    return (
        <div>
            <div role="status" aria-live="polite" className="min-h-12">
                <b className="block text-lg">{formatValue(current.value, metric)}</b>
                <span className="text-sm text-muted">
                    {formatDate(current.session.finishedAt)} · {current.session.sets.map(formatSet).join(', ')}
                </span>
            </div>
            <svg viewBox={`0 0 ${WIDTH} ${HEIGHT}`} className="mt-2 w-full" aria-label="Progress graph">
                {axis.map((tick) => (
                    <g key={tick}>
                        <line x1={PAD.left - 4} x2={WIDTH - PAD.right} y1={y(tick)} y2={y(tick)} stroke="var(--line)" strokeWidth={1} />
                        <text x={PAD.left - 8} y={y(tick) + 3} textAnchor="end" fontSize={10} fill="var(--muted)">
                            {tick.toLocaleString('en-GB')}
                        </text>
                    </g>
                ))}
                {dateLabels.map((p, i) => (
                    <text
                        key={p.session.id}
                        x={x(p.time)}
                        y={HEIGHT - 6}
                        textAnchor={points.length === 1 ? 'middle' : i === 0 ? 'start' : 'end'}
                        fontSize={10}
                        fill="var(--muted)"
                    >
                        {formatDate(p.session.finishedAt)}
                    </text>
                ))}
                {points.length > 1 && (
                    <polyline
                        points={points.map((p) => `${x(p.time)},${y(p.value)}`).join(' ')}
                        fill="none"
                        stroke="var(--chart)"
                        strokeWidth={2}
                        strokeLinejoin="round"
                        strokeLinecap="round"
                    />
                )}
                {points.map((p, i) => (
                    <g
                        key={p.session.id}
                        role="button"
                        tabIndex={0}
                        aria-label={`${formatDate(p.session.finishedAt)}: ${formatValue(p.value, metric)}`}
                        aria-pressed={i === selected}
                        onClick={() => setSelected(i)}
                        onKeyDown={(e) => (e.key === 'Enter' || e.key === ' ') && (e.preventDefault(), setSelected(i))}
                        className="cursor-pointer outline-none [&:focus-visible_circle]:stroke-text"
                    >
                        <rect x={x(p.time) - hitWidth / 2} y={0} width={hitWidth} height={HEIGHT - PAD.bottom} fill="transparent" />
                        <circle cx={x(p.time)} cy={y(p.value)} r={i === selected ? 6 : points.length > 20 ? 2.5 : 4} fill="var(--chart)" stroke="var(--bg)" strokeWidth={2} />
                    </g>
                ))}
            </svg>
        </div>
    );
}
