import { useState } from 'react';

type Datum = { label: string; value: number };

type BarChartProps = {
    data: Datum[];
    title: string;
    formatValue?: (value: number) => string;
    formatLabel?: (label: string) => string;
    height?: number;
};

const AXIS_WIDTH = 40;
const LABEL_HEIGHT = 20;

function niceMax(value: number): number {
    if (value <= 0) {
        return 1;
    }

    const magnitude = 10 ** Math.floor(Math.log10(value));
    const step =
        [1, 2, 2.5, 5, 10].find(
            (candidate) => candidate * magnitude >= value,
        ) ?? 10;

    return step * magnitude;
}

/**
 * Single-series column chart: brand-colored bars with rounded data ends, a
 * recessive grid, a hover tooltip per bar and a screen-reader table. One
 * series, so the title names it and there is no legend.
 */
export function BarChart({
    data,
    title,
    formatValue = (value) => value.toLocaleString(),
    formatLabel = (label) => label,
    height = 180,
}: BarChartProps) {
    const [hovered, setHovered] = useState<number | null>(null);
    const max = niceMax(Math.max(0, ...data.map((datum) => datum.value)));
    const plotHeight = height - LABEL_HEIGHT;
    const gridLines = [0, 0.5, 1].map((ratio) => ratio * max);
    const width = 600;
    const plotWidth = width - AXIS_WIDTH;
    const slot = plotWidth / Math.max(1, data.length);
    const barWidth = Math.max(4, slot - 6);
    const labelEvery = Math.ceil(data.length / 5);

    return (
        <figure className="relative">
            <figcaption className="sr-only">{title}</figcaption>
            <svg
                viewBox={`0 0 ${width} ${height}`}
                className="w-full overflow-visible"
                role="img"
                aria-label={title}
            >
                {gridLines.map((value) => {
                    const y = plotHeight - (value / max) * plotHeight;

                    return (
                        <g key={value}>
                            <line
                                x1={AXIS_WIDTH}
                                x2={width}
                                y1={y}
                                y2={y}
                                className="stroke-slate-200"
                                strokeWidth={1}
                            />
                            <text
                                x={AXIS_WIDTH - 8}
                                y={y + 4}
                                textAnchor="end"
                                className="fill-slate-400 text-[11px] tabular-nums"
                            >
                                {formatValue(value)}
                            </text>
                        </g>
                    );
                })}

                {data.map((datum, index) => {
                    const barHeight = (datum.value / max) * plotHeight;
                    const x = AXIS_WIDTH + index * slot + (slot - barWidth) / 2;
                    const y = plotHeight - barHeight;
                    const radius = Math.min(4, barWidth / 2, barHeight);

                    return (
                        <g
                            key={datum.label}
                            onMouseEnter={() => setHovered(index)}
                            onMouseLeave={() => setHovered(null)}
                        >
                            {/* Hit target taller than the mark so small bars are easy to hover. */}
                            <rect
                                x={AXIS_WIDTH + index * slot}
                                y={0}
                                width={slot}
                                height={plotHeight}
                                fill="transparent"
                            />
                            {barHeight > 0 && (
                                <path
                                    d={`M${x},${plotHeight} V${y + radius} Q${x},${y} ${x + radius},${y} H${x + barWidth - radius} Q${x + barWidth},${y} ${x + barWidth},${y + radius} V${plotHeight} Z`}
                                    className={
                                        hovered === index
                                            ? 'fill-primary-700'
                                            : 'fill-primary'
                                    }
                                />
                            )}
                            {index % labelEvery === 0 && (
                                <text
                                    x={x + barWidth / 2}
                                    y={height - 4}
                                    textAnchor="middle"
                                    className="fill-slate-400 text-[11px]"
                                >
                                    {formatLabel(datum.label)}
                                </text>
                            )}
                        </g>
                    );
                })}
            </svg>

            {hovered !== null && (
                <div
                    className="pointer-events-none absolute top-0 -translate-x-1/2 rounded-md bg-slate-900 px-2 py-1 text-xs whitespace-nowrap text-white shadow"
                    style={{
                        left: `${((AXIS_WIDTH + hovered * slot + slot / 2) / width) * 100}%`,
                    }}
                >
                    <span className="text-slate-300">
                        {formatLabel(data[hovered].label)}
                    </span>{' '}
                    ·{' '}
                    <span className="font-medium tabular-nums">
                        {formatValue(data[hovered].value)}
                    </span>
                </div>
            )}

            <table className="sr-only">
                <caption>{title}</caption>
                <tbody>
                    {data.map((datum) => (
                        <tr key={datum.label}>
                            <th scope="row">{formatLabel(datum.label)}</th>
                            <td>{formatValue(datum.value)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </figure>
    );
}
