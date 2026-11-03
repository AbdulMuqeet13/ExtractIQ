import { Form, Head, Link } from '@inertiajs/react';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status: string | null }) {
    return (
        <>
            <Head title="Forgot password" />

            {status && (
                <Alert tone="success" className="mb-6">
                    {status}
                </Alert>
            )}

            <Form {...email.form()}>
                {({ errors, processing }) => (
                    <div className="grid gap-5">
                        <Field
                            label="Email"
                            htmlFor="email"
                            error={errors.email}
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="email"
                                autoFocus
                                required
                                aria-invalid={Boolean(errors.email)}
                            />
                        </Field>

                        <Button
                            type="submit"
                            size="lg"
                            loading={processing}
                            className="w-full"
                        >
                            Email me a reset link
                        </Button>
                    </div>
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-slate-500">
                Remembered it?{' '}
                <Link
                    href={login()}
                    className="font-medium text-primary hover:text-primary-700"
                >
                    Back to log in
                </Link>
            </p>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Reset your password',
    description: "Enter your email and we'll send you a reset link.",
};
