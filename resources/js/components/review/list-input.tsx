import type { KeyboardEvent } from 'react';
import { useState } from 'react';
import { XMarkIcon } from '@/components/icons';

export function ListInput({
    id,
    value,
    onChange,
}: {
    id?: string;
    value: unknown;
    onChange: (items: string[]) => void;
}) {
    const items = Array.isArray(value) ? value.map((item) => String(item)) : [];
    const [draft, setDraft] = useState('');

    function commit() {
        const additions = draft
            .split(',')
            .map((item) => item.trim())
            .filter((item) => item !== '' && !items.includes(item));

        if (additions.length > 0) {
            onChange([...items, ...additions]);
        }

        setDraft('');
    }

    function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            commit();
        } else if (
            event.key === 'Backspace' &&
            draft === '' &&
            items.length > 0
        ) {
            onChange(items.slice(0, -1));
        }
    }

    return (
        <div className="flex min-h-10 flex-wrap items-center gap-1.5 rounded-lg bg-white px-2 py-1.5 shadow-sm ring-1 ring-slate-300 ring-inset focus-within:ring-2 focus-within:ring-primary">
            {items.map((item) => (
                <span
                    key={item}
                    className="inline-flex items-center gap-1 rounded-md bg-slate-100 py-0.5 pr-1 pl-2 text-xs text-slate-700"
                >
                    {item}
                    <button
                        type="button"
                        onClick={() =>
                            onChange(
                                items.filter((current) => current !== item),
                            )
                        }
                        className="rounded p-0.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700"
                    >
                        <span className="sr-only">Remove {item}</span>
                        <XMarkIcon className="size-3" />
                    </button>
                </span>
            ))}
            <input
                id={id}
                value={draft}
                onChange={(event) => setDraft(event.target.value)}
                onKeyDown={onKeyDown}
                onBlur={commit}
                placeholder={
                    items.length === 0 ? 'Type and press Enter' : 'Add…'
                }
                className="min-w-24 flex-1 border-0 bg-transparent p-0.5 text-sm focus:ring-0 focus:outline-none"
            />
        </div>
    );
}
