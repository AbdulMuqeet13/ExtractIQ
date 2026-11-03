import { ConfirmDialog } from '@/components/ui/confirm-dialog';

const shortcuts: [string, string][] = [
    ['A', 'Approve and open the next document'],
    ['Ctrl/⌘ + Enter', 'Approve, even while typing'],
    ['R', 'Reject with a reason'],
    ['J / K', 'Next / previous field'],
    ['N / P', 'Next / previous document in the queue'],
    ['Ctrl/⌘ + S', 'Save edits'],
    ['Esc', 'Leave the current field'],
    ['?', 'Show this help'],
];

export function ShortcutsHelp({
    open,
    onClose,
}: {
    open: boolean;
    onClose: () => void;
}) {
    return (
        <ConfirmDialog
            open={open}
            title="Keyboard shortcuts"
            confirmLabel="Got it"
            onConfirm={onClose}
            onCancel={onClose}
        >
            <dl className="divide-y divide-slate-100 text-sm">
                {shortcuts.map(([keys, description]) => (
                    <div
                        key={keys}
                        className="flex items-center justify-between gap-4 py-2"
                    >
                        <dt className="text-slate-600">{description}</dt>
                        <dd>
                            <kbd className="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700 ring-1 ring-slate-200">
                                {keys}
                            </kbd>
                        </dd>
                    </div>
                ))}
            </dl>
        </ConfirmDialog>
    );
}
