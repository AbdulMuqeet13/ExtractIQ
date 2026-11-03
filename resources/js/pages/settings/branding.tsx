import { Head, useForm } from '@inertiajs/react';
import type { ChangeEvent, FormEvent } from 'react';
import { useEffect, useState } from 'react';
import { PhotoIcon } from '@/components/icons';
import { SettingsNav } from '@/components/settings-nav';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardFooter, CardHeader } from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/branding';

type BrandingProps = {
    branding: {
        brand_name: string;
        primary_color: string;
        support_email: string;
        logo_url: string | null;
    };
};

const presetColors = [
    '#4f46e5',
    '#0ea5e9',
    '#059669',
    '#d97706',
    '#e11d48',
    '#7c3aed',
    '#0f172a',
];

export default function Branding({ branding }: BrandingProps) {
    const form = useForm({
        _method: 'put',
        brand_name: branding.brand_name,
        primary_color: branding.primary_color,
        support_email: branding.support_email,
        logo: null as File | null,
        remove_logo: false,
    });
    const [logoPreview, setLogoPreview] = useState<string | null>(
        branding.logo_url,
    );

    useEffect(() => {
        if (!form.data.logo) {
            return;
        }

        const objectUrl = URL.createObjectURL(form.data.logo);
        setLogoPreview(objectUrl);

        return () => URL.revokeObjectURL(objectUrl);
    }, [form.data.logo]);

    function selectLogo(event: ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0] ?? null;
        form.setData((data) => ({ ...data, logo: file, remove_logo: false }));
    }

    function removeLogo() {
        form.setData((data) => ({ ...data, logo: null, remove_logo: true }));
        setLogoPreview(null);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(update.url(), {
            preserveScroll: true,
            onSuccess: () => form.setData('logo', null),
        });
    }

    const isValidColor = /^#[0-9a-fA-F]{6}$/.test(form.data.primary_color);
    const previewColor = isValidColor ? form.data.primary_color : '#4f46e5';

    return (
        <>
            <Head title="Branding" />
            <SettingsNav />

            <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <Card>
                    <CardHeader
                        title="White-label branding"
                        description="These values re-skin the whole app: navigation, buttons, emails and the login screen."
                    />
                    <form onSubmit={submit}>
                        <CardBody className="grid gap-6">
                            <Field
                                label="Brand name"
                                htmlFor="brand_name"
                                error={form.errors.brand_name}
                            >
                                <Input
                                    id="brand_name"
                                    value={form.data.brand_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'brand_name',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={60}
                                    required
                                />
                            </Field>

                            <Field
                                label="Logo"
                                htmlFor="logo"
                                error={form.errors.logo}
                                hint="PNG, JPG or WebP up to 1 MB. A wide logo around 160×40 px looks best."
                            >
                                <div className="flex items-center gap-4">
                                    <div className="flex h-14 w-32 shrink-0 items-center justify-center rounded-lg bg-slate-50 ring-1 ring-slate-200">
                                        {logoPreview ? (
                                            <img
                                                src={logoPreview}
                                                alt="Logo preview"
                                                className="max-h-10 max-w-28 object-contain"
                                            />
                                        ) : (
                                            <PhotoIcon className="size-6 text-slate-300" />
                                        )}
                                    </div>
                                    <label className="cursor-pointer text-sm font-medium text-primary hover:text-primary-700">
                                        Upload new
                                        <input
                                            id="logo"
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            className="sr-only"
                                            onChange={selectLogo}
                                        />
                                    </label>
                                    {logoPreview && (
                                        <button
                                            type="button"
                                            onClick={removeLogo}
                                            className="text-sm text-slate-500 hover:text-rose-600"
                                        >
                                            Remove
                                        </button>
                                    )}
                                </div>
                            </Field>

                            <Field
                                label="Primary color"
                                htmlFor="primary_color"
                                error={form.errors.primary_color}
                            >
                                <div className="flex flex-wrap items-center gap-3">
                                    <input
                                        type="color"
                                        aria-label="Pick primary color"
                                        value={previewColor}
                                        onChange={(event) =>
                                            form.setData(
                                                'primary_color',
                                                event.target.value,
                                            )
                                        }
                                        className="size-10 cursor-pointer rounded-lg border-0 bg-transparent p-0"
                                    />
                                    <Input
                                        id="primary_color"
                                        value={form.data.primary_color}
                                        onChange={(event) =>
                                            form.setData(
                                                'primary_color',
                                                event.target.value,
                                            )
                                        }
                                        className="w-32 font-mono"
                                        required
                                    />
                                    <div className="flex gap-1.5">
                                        {presetColors.map((color) => (
                                            <button
                                                key={color}
                                                type="button"
                                                title={color}
                                                onClick={() =>
                                                    form.setData(
                                                        'primary_color',
                                                        color,
                                                    )
                                                }
                                                className="size-6 rounded-full ring-2 ring-white ring-offset-1 ring-offset-slate-200"
                                                style={{
                                                    backgroundColor: color,
                                                }}
                                            />
                                        ))}
                                    </div>
                                </div>
                            </Field>

                            <Field
                                label="Support email"
                                htmlFor="support_email"
                                error={form.errors.support_email}
                                hint="Shown in the app footer and on error messages."
                            >
                                <Input
                                    id="support_email"
                                    type="email"
                                    value={form.data.support_email}
                                    onChange={(event) =>
                                        form.setData(
                                            'support_email',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                            </Field>
                        </CardBody>
                        <CardFooter>
                            {form.isDirty && (
                                <span className="text-sm text-slate-500">
                                    Unsaved changes
                                </span>
                            )}
                            <Button type="submit" loading={form.processing}>
                                Save branding
                            </Button>
                        </CardFooter>
                    </form>
                </Card>

                <BrandPreview
                    name={form.data.brand_name || 'Your brand'}
                    color={previewColor}
                    logoUrl={logoPreview}
                />
            </div>
        </>
    );
}

function BrandPreview({
    name,
    color,
    logoUrl,
}: {
    name: string;
    color: string;
    logoUrl: string | null;
}) {
    return (
        <div className="lg:sticky lg:top-8 lg:self-start">
            <p className="mb-3 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                Live preview
            </p>
            <div
                className="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200"
                style={{ ['--brand-primary' as string]: color }}
            >
                <div className="flex items-center gap-2 border-b border-slate-200 px-4 py-3">
                    {logoUrl ? (
                        <img
                            src={logoUrl}
                            alt=""
                            className="h-6 w-auto max-w-24 object-contain"
                        />
                    ) : (
                        <span className="flex size-6 items-center justify-center rounded-md bg-primary text-xs font-bold text-white">
                            {name.charAt(0).toUpperCase()}
                        </span>
                    )}
                    <span className="truncate text-sm font-semibold">
                        {name}
                    </span>
                </div>
                <div className="space-y-3 p-4">
                    <div className="rounded-lg bg-primary-50 px-3 py-2 text-sm font-medium text-primary-800">
                        Dashboard
                    </div>
                    <div className="px-3 text-sm text-slate-500">Documents</div>
                    <div className="flex gap-2 pt-2">
                        <span className="rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white">
                            Approve
                        </span>
                        <span className="rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 ring-1 ring-slate-300">
                            Reject
                        </span>
                    </div>
                </div>
            </div>
        </div>
    );
}

Branding.layout = {
    title: 'Settings',
    description: 'Manage your account and workspace.',
};
