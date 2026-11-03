import { Form, Head, usePage } from '@inertiajs/react';
import { SettingsNav } from '@/components/settings-nav';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardFooter, CardHeader } from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { update as updatePassword } from '@/routes/user-password';
import { update as updateProfile } from '@/routes/user-profile-information';

function SavedNotice({ visible }: { visible: boolean }) {
    return (
        <span
            className={`text-sm text-emerald-600 transition-opacity ${visible ? 'opacity-100' : 'opacity-0'}`}
        >
            Saved.
        </span>
    );
}

export default function Profile() {
    const user = usePage().props.auth.user!;

    return (
        <>
            <Head title="Profile settings" />
            <SettingsNav />

            <div className="grid max-w-2xl gap-8">
                <Card>
                    <CardHeader
                        title="Profile information"
                        description="Update your name and email address."
                    />
                    <Form
                        {...updateProfile.form()}
                        errorBag="updateProfileInformation"
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing, recentlySuccessful }) => (
                            <>
                                <CardBody className="grid gap-5">
                                    <Field
                                        label="Name"
                                        htmlFor="name"
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={user.name}
                                            autoComplete="name"
                                            required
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
                                            defaultValue={user.email}
                                            autoComplete="email"
                                            required
                                        />
                                    </Field>
                                </CardBody>
                                <CardFooter>
                                    <SavedNotice visible={recentlySuccessful} />
                                    <Button type="submit" loading={processing}>
                                        Save profile
                                    </Button>
                                </CardFooter>
                            </>
                        )}
                    </Form>
                </Card>

                <Card>
                    <CardHeader
                        title="Password"
                        description="Use a long, random password to keep your account secure."
                    />
                    <Form
                        {...updatePassword.form()}
                        errorBag="updatePassword"
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        resetOnError
                    >
                        {({ errors, processing, recentlySuccessful }) => (
                            <>
                                <CardBody className="grid gap-5">
                                    <Field
                                        label="Current password"
                                        htmlFor="current_password"
                                        error={errors.current_password}
                                    >
                                        <Input
                                            id="current_password"
                                            name="current_password"
                                            type="password"
                                            autoComplete="current-password"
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
                                        />
                                    </Field>
                                </CardBody>
                                <CardFooter>
                                    <SavedNotice visible={recentlySuccessful} />
                                    <Button type="submit" loading={processing}>
                                        Update password
                                    </Button>
                                </CardFooter>
                            </>
                        )}
                    </Form>
                </Card>
            </div>
        </>
    );
}

Profile.layout = {
    title: 'Settings',
    description: 'Manage your account.',
};
