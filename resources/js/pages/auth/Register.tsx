import type { FormEvent } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { AuthLayout } from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/Button';
import { Field, TextInput } from '@/components/ui/Field';

export default function Register({ redirect }: { redirect?: string | null }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/register', {
            onSuccess: () => {
                if (redirect) {
                    router.visit(redirect);
                }
            },
            onFinish: () => reset('password', 'password_confirmation'),
        });
    }

    return (
        <AuthLayout title="Create your account">
            <div className="mb-6">
                <h1 className="text-2xl text-ink">Let's get you fed.</h1>
                <p className="mt-2 text-sm leading-relaxed text-muted">
                    One account, one Kitchen, and a much shorter argument about
                    dinner.
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4" noValidate>
                <Field id="name" label="Name" error={errors.name} required>
                    <TextInput
                        id="name"
                        name="name"
                        autoComplete="name"
                        autoFocus
                        value={data.name}
                        error={errors.name}
                        onChange={(event) => setData('name', event.target.value)}
                    />
                </Field>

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
                    label="Password"
                    error={errors.password}
                    hint="At least 8 characters."
                    required
                >
                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="new-password"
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
                    label="Confirm password"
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
                    {processing ? 'Creating account…' : 'Create account'}
                </Button>
            </form>

            <p className="mt-6 border-t border-linen pt-5 text-center text-sm text-muted">
                Already have an account?{' '}
                <Link
                    href="/login"
                    className="font-medium text-primary hover:underline"
                >
                    Sign in
                </Link>
            </p>
        </AuthLayout>
    );
}
