import { Form, Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/password';

export default function ResetPassword({
    email,
    token,
}: {
    email: string;
    token: string;
}) {
    return (
        <>
            <Head title="Choose a new password" />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, email, token })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ errors, processing }) => (
                    <div className="grid gap-5">
                        <Field
                            label="Email"
                            htmlFor="email"
                            error={errors.email}
                        >
                            <Input
                                id="email"
                                type="email"
                                value={email}
                                readOnly
                                disabled
                            />
                        </Field>

                        <Field
                            label="New password"
                            htmlFor="password"
                            error={errors.password}
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                autoFocus
                                required
                                aria-invalid={Boolean(errors.password)}
                            />
                        </Field>

                        <Field
                            label="Confirm new password"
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
                            Reset password
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = {
    title: 'Choose a new password',
};
