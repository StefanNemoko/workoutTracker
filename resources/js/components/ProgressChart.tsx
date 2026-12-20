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
    const roundedValue = value.toLocaleString('en-GB', { maximumFractionDigits: 1 });
    return metric === 'reps' ? `${roundedValue} reps` : `${roundedValue} kg`;
}

/** Three round tick values covering min..max, so the axis fits the data instead of starting at 0. */
function ticks(min: number, max: number): number[] {
    const valueRange = max - min || Math.max(Math.abs(max) * 0.1, 1);
    const roughStep = valueRange / 2;
    const magnitude = 10 ** Math.floor(Math.log10(roughStep));
    const step = [1, 2, 2.5, 5, 10].map((multiplier) => multiplier * magnitude).find((roundStep) => roundStep >= roughStep)!;
    const firstTick = Math.floor(min / step) * step;
    const tickValues = [firstTick, firstTick + step, firstTick + 2 * step];
    while (tickValues[tickValues.length - 1] < max) tickValues.push(tickValues[tickValues.length - 1] + step);
    return tickValues;
}

export function ProgressChart({ sessions, metric }: Props) {
    const points = sessions
        .filter((session) => session.point[metric] !== null)
        .map((session) => ({ session, value: session.point[metric] as number, time: new Date(session.finishedAt).getTime() }))
        .reverse();
    const [selected, setSelected] = useState(points.length - 1);

    useEffect(() => setSelected(points.length - 1), [metric, points.length]);

    if (points.length === 0) {
        return <p className="rounded-2xl bg-card p-4 text-muted">Log this exercise to see your progress here.</p>;
    }

    const selectedPoint = points[Math.min(selected, points.length - 1)];
    const pointValues = points.map((point) => point.value);
    const axisTicks = ticks(Math.min(...pointValues), Math.max(...pointValues));
    const [axisMin, axisMax] = [axisTicks[0], axisTicks[axisTicks.length - 1]];
    const [firstTime, lastTime] = [points[0].time, points[points.length - 1].time];
    const plotWidth = WIDTH - PAD.left - PAD.right;
    const plotHeight = HEIGHT - PAD.top - PAD.bottom;
    const xForTime = (time: number) =>
        lastTime === firstTime ? PAD.left + plotWidth / 2 : PAD.left + ((time - firstTime) / (lastTime - firstTime)) * plotWidth;
    const yForValue = (value: number) => PAD.top + plotHeight - ((value - axisMin) / (axisMax - axisMin || 1)) * plotHeight;
    const hitWidth = Math.max(24, Math.min(48, plotWidth / points.length));
    const dateLabels = points.length === 1 ? [points[0]] : [points[0], points[points.length - 1]];

    return (
        <div>
            <div role="status" aria-live="polite" className="min-h-12">
                <b className="block text-lg">{formatValue(selectedPoint.value, metric)}</b>
                <span className="text-sm text-muted">
                    {formatDate(selectedPoint.session.finishedAt)} · {selectedPoint.session.sets.map(formatSet).join(', ')}
                </span>
            </div>
            <svg viewBox={`0 0 ${WIDTH} ${HEIGHT}`} className="mt-2 w-full" aria-label="Progress graph">
                {axisTicks.map((tick) => (
                    <g key={tick}>
                        <line x1={PAD.left - 4} x2={WIDTH - PAD.right} y1={yForValue(tick)} y2={yForValue(tick)} stroke="var(--line)" strokeWidth={1} />
                        <text x={PAD.left - 8} y={yForValue(tick) + 3} textAnchor="end" fontSize={10} fill="var(--muted)">
                            {tick.toLocaleString('en-GB')}
                        </text>
                    </g>
                ))}
                {dateLabels.map((labelPoint, labelIndex) => (
                    <text
                        key={labelPoint.session.id}
                        x={xForTime(labelPoint.time)}
                        y={HEIGHT - 6}
                        textAnchor={points.length === 1 ? 'middle' : labelIndex === 0 ? 'start' : 'end'}
                        fontSize={10}
                        fill="var(--muted)"
                    >
                        {formatDate(labelPoint.session.finishedAt)}
                    </text>
                ))}
                {points.length > 1 && (
                    <polyline
                        points={points.map((point) => `${xForTime(point.time)},${yForValue(point.value)}`).join(' ')}
                        fill="none"
                        stroke="var(--chart)"
                        strokeWidth={2}
                        strokeLinejoin="round"
                        strokeLinecap="round"
                    />
                )}
                {points.map((point, pointIndex) => (
                    <g
                        key={point.session.id}
                        role="button"
                        tabIndex={0}
                        aria-label={`${formatDate(point.session.finishedAt)}: ${formatValue(point.value, metric)}`}
                        aria-pressed={pointIndex === selected}
                        onClick={() => setSelected(pointIndex)}
                        onKeyDown={(event) => (event.key === 'Enter' || event.key === ' ') && (event.preventDefault(), setSelected(pointIndex))}
                        className="cursor-pointer outline-none [&:focus-visible_circle]:stroke-text"
                    >
                        <rect x={xForTime(point.time) - hitWidth / 2} y={0} width={hitWidth} height={HEIGHT - PAD.bottom} fill="transparent" />
                        <circle cx={xForTime(point.time)} cy={yForValue(point.value)} r={pointIndex === selected ? 6 : points.length > 20 ? 2.5 : 4} fill="var(--chart)" stroke="var(--bg)" strokeWidth={2} />
                    </g>
                ))}
            </svg>
        </div>
    );
}
