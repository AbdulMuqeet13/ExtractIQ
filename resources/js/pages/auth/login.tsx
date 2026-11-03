import { Form, Head, Link, usePage } from '@inertiajs/react';
import { TryDemoButton } from '@/components/try-demo-button';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type LoginProps = {
    status: string | null;
    canResetPassword: boolean;
    canRegister: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
}: LoginProps) {
    const { demo } = usePage().props;

    return (
        <>
            <Head title="Log in" />

            {status && (
                <Alert tone="success" className="mb-6">
                    {status}
                </Alert>
            )}

            <Form {...store.form()} resetOnError={['password']}>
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

                        <Field
                            label="Password"
                            htmlFor="password"
                            error={errors.password}
                            action={
                                canResetPassword && (
                                    <Link
                                        href={request()}
                                        className="text-xs font-medium text-primary hover:text-primary-700"
                                    >
                                        Forgot password?
                                    </Link>
                                )
                            }
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                aria-invalid={Boolean(errors.password)}
                            />
                        </Field>

                        <label className="flex items-center gap-2 text-sm text-slate-600">
                            <Checkbox name="remember" value="1" />
                            Remember me
                        </label>

                        <Button
                            type="submit"
                            size="lg"
                            loading={processing}
                            className="w-full"
                        >
                            Log in
                        </Button>
                    </div>
                )}
            </Form>

            {demo.enabled && (
                <div className="mt-6 border-t border-slate-200 pt-6 text-center">
                    <p className="mb-3 text-sm text-slate-500">
                        Just looking around?
                    </p>
                    <TryDemoButton size="md" className="w-full" />
                </div>
            )}

            {canRegister && (
                <p className="mt-6 text-center text-sm text-slate-500">
                    New here?{' '}
                    <Link
                        href={register()}
                        className="font-medium text-primary hover:text-primary-700"
                    >
                        Create an account
                    </Link>
                </p>
            )}
        </>
    );
}

Login.layout = {
    title: 'Welcome back',
    description: 'Log in to review and export your documents.',
};
