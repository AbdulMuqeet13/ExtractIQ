import { useEffect, useRef } from 'react';

export type ShortcutMap = Record<string, (event: KeyboardEvent) => void>;

function isTyping(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    return (
        target.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)
    );
}

/**
 * Global single-key shortcuts that stay out of the way while typing.
 * Keys use the form "a", "shift+?", "mod+enter" (mod = Ctrl or ⌘).
 * Combinations with mod, and Escape, also work inside inputs.
 */
export function useKeyboardShortcuts(
    shortcuts: ShortcutMap,
    enabled = true,
): void {
    const shortcutsRef = useRef(shortcuts);

    useEffect(() => {
        shortcutsRef.current = shortcuts;
    });

    useEffect(() => {
        if (!enabled) {
            return;
        }

        function onKeyDown(event: KeyboardEvent) {
            if (document.querySelector('dialog[open]')) {
                return;
            }

            const hasMod = event.metaKey || event.ctrlKey;
            const key = event.key.toLowerCase();
            const combo = `${hasMod ? 'mod+' : ''}${event.shiftKey && key === '?' ? 'shift+' : ''}${key}`;
            const handler = shortcutsRef.current[combo];

            if (!handler || event.altKey) {
                return;
            }

            if (isTyping(event.target) && !hasMod && key !== 'escape') {
                return;
            }

            event.preventDefault();
            handler(event);
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [enabled]);
}
