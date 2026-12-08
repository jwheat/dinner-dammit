import type { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/Button';
import { Field, TextInput } from '@/components/ui/Field';

export default function ResetPassword({
    token,
    email,
}: {
    token: string;
    email: string;
}) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/reset-password', {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    }

    return (
        <AuthLayout title="Choose a new password">
            <div className="mb-6">
                <h1 className="text-2xl text-ink">New password, fresh start.</h1>
                <p className="mt-2 text-sm leading-relaxed text-muted">
                    Pick something memorable. Or at least written down
                    somewhere safe.
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4" noValidate>
                <Field id="email" label="Email" error={errors.email} required>
                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        value={data.email}
                        error={errors.email}
                        onChange={(event) => setData('email', event.target.value)}
                    />
                </Field>

                <Field
                    id="password"
                    label="New password"
                    error={errors.password}
                    hint="At least 8 characters."
                    required
                >
                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="new-password"
                        autoFocus
                        value={data.password}
                        error={errors.password}
                        hint="At least 8 characters."
                        onChange={(event) =>
                            setData('password', event.target.value)
                        }
                    />
                </Field>

                <Field
                    id="password_confirmation"
                    label="Confirm new password"
                    error={errors.password_confirmation}
                    required
                >
                    <TextInput
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autoComplete="new-password"
                        value={data.password_confirmation}
                        error={errors.password_confirmation}
                        onChange={(event) =>
                            setData('password_confirmation', event.target.value)
                        }
                    />
                </Field>

                <Button
                    type="submit"
                    size="lg"
                    className="w-full"
                    disabled={processing}
                >
                    {processing ? 'Saving…' : 'Set new password'}
                </Button>
            </form>

            <p className="mt-6 border-t border-linen pt-5 text-center text-sm text-muted">
                <Link
                    href="/login"
                    className="font-medium text-primary hover:underline"
                >
                    Back to sign in
                </Link>
            </p>
        </AuthLayout>
    );
}
