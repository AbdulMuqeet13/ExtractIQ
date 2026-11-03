const relativeFormatter = new Intl.RelativeTimeFormat(undefined, {
    numeric: 'auto',
});

export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const units = ['KB', 'MB', 'GB'];
    let value = bytes / 1024;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit += 1;
    }

    return `${value.toFixed(value >= 10 ? 0 : 1)} ${units[unit]}`;
}

export function formatRelativeTime(iso: string | null): string {
    if (!iso) {
        return '—';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const divisions: [number, Intl.RelativeTimeFormatUnit][] = [
        [60, 'second'],
        [60, 'minute'],
        [24, 'hour'],
        [7, 'day'],
        [4.35, 'week'],
        [12, 'month'],
        [Number.POSITIVE_INFINITY, 'year'],
    ];
    let duration = seconds;

    for (const [amount, unit] of divisions) {
        if (Math.abs(duration) < amount) {
            return relativeFormatter.format(Math.round(duration), unit);
        }

        duration /= amount;
    }

    return '—';
}

export function formatAmount(value: unknown): string {
    const number = typeof value === 'number' ? value : Number(value);

    return Number.isFinite(number)
        ? number.toLocaleString(undefined, {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2,
          })
        : String(value);
}

export function formatDate(value: unknown): string {
    if (typeof value !== 'string') {
        return typeof value === 'number' ? String(value) : '';
    }

    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return value;
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
