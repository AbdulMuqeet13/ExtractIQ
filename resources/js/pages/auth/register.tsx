import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { login } from '@/routes';
import { store } from '@/routes/register';

export default function Register() {
    return (
        <>
            <Head title="Create an account" />

            <Form
                {...store.form()}
                resetOnError={['password', 'password_confirmation']}
            >
                {({ errors, processing }) => (
                    <div className="grid gap-5">
                        <Field label="Name" htmlFor="name" error={errors.name}>
                            <Input
                                id="name"
                                name="name"
                                autoComplete="name"
                                autoFocus
                                required
                                aria-invalid={Boolean(errors.name)}
                            />
                        </Field>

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
                                required
                                aria-invalid={Boolean(errors.email)}
                            />
                        </Field>

                        <Field
                            label="Password"
                            htmlFor="password"
                            error={errors.password}
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                aria-invalid={Boolean(errors.password)}
                            />
                        </Field>

                        <Field
                            label="Confirm password"
                            htmlFor="password_confirmation"
                            error={errors.password_confirmation}
                        >
                            <Input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                            />
                        </Field>

                        <Button
                            type="submit"
                            size="lg"
                            loading={processing}
                            className="w-full"
                        >
                            Create account
                        </Button>
                    </div>
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-slate-500">
                Already have an account?{' '}
                <Link
                    href={login()}
                    className="font-medium text-primary hover:text-primary-700"
                >
                    Log in
                </Link>
            </p>
        </>
    );
}

Register.layout = {
    title: 'Create your account',
    description: 'Start turning documents into clean, structured data.',
};
