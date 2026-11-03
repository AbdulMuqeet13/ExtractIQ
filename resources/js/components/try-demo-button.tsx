import { Form } from '@inertiajs/react';
import { SparklesIcon } from '@/components/icons';
import { Button } from '@/components/ui/button';
import { start } from '@/routes/demo';

/**
 * One click creates a throwaway workspace full of sample documents.
 */
export function TryDemoButton({
    size = 'lg',
    className,
}: {
    size?: 'md' | 'lg';
    className?: string;
}) {
    return (
        <Form {...start.form()}>
            {({ processing }) => (
                <Button
                    type="submit"
                    size={size}
                    loading={processing}
                    className={className}
                >
                    {!processing && <SparklesIcon className="size-4" />}
                    {processing
                        ? 'Preparing your workspace…'
                        : 'Try the demo, no sign-up'}
                </Button>
            )}
        </Form>
    );
}
