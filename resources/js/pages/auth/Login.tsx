import type { FormEvent } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { AuthLayout } from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/Button';
import { Checkbox, Field, TextInput } from '@/components/ui/Field';

export default function Login({ redirect }: { redirect?: string | null }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/login', {
            onSuccess: () => {
                if (redirect) {
                    router.visit(redirect);
                }
            },
            onFinish: () => reset('password'),
        });
    }

    return (
        <AuthLayout title="Sign in">
            <div className="mb-6">
                <h1 className="text-2xl text-ink">Welcome back.</h1>
                <p className="mt-2 text-sm leading-relaxed text-muted">
                    Your Kitchen has been waiting. Mostly patiently.
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4" noValidate>
                <Field id="email" label="Email" error={errors.email} required>
                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        autoFocus
                        value={data.email}
                        error={errors.email}
                        onChange={(event) => setData('email', event.target.value)}
                    />
                </Field>

                <Field
                    id="password"
                    label="Password"
                    error={errors.password}
                    required
                >
                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="current-password"
                        value={data.password}
                        error={errors.password}
                        onChange={(event) =>
                            setData('password', event.target.value)
                        }
                    />
                </Field>

                <div className="flex items-center justify-between gap-4">
                    <Checkbox
                        id="remember"
                        label="Remember me"
                        checked={data.remember}
                        onChange={(event) =>
                            setData('remember', event.target.checked)
                        }
                    />
                    <Link
                        href="/forgot-password"
                        className="text-sm font-medium text-primary hover:underline"
                    >
                        Forgot password?
                    </Link>
                </div>

                <Button
                    type="submit"
                    size="lg"
                    className="w-full"
                    disabled={processing}
                >
                    {processing ? 'Signing in…' : 'Sign in'}
                </Button>
            </form>

            <p className="mt-6 border-t border-linen pt-5 text-center text-sm text-muted">
                New around here?{' '}
                <Link
                    href="/register"
                    className="font-medium text-primary hover:underline"
                >
                    Create an account
                </Link>
            </p>
        </AuthLayout>
    );
}
