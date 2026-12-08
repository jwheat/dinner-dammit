import type { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { AuthLayout } from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/Button';
import { Field, TextInput } from '@/components/ui/Field';

export default function ForgotPassword() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        post('/forgot-password');
    }

    return (
        <AuthLayout title="Reset your password">
            <div className="mb-6">
                <h1 className="text-2xl text-ink">Forgot the password.</h1>
                <p className="mt-2 text-sm leading-relaxed text-muted">
                    Happens to the best of us. Give us your email and we'll send
                    a reset link.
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

                <Button
                    type="submit"
                    size="lg"
                    className="w-full"
                    disabled={processing}
                >
                    {processing ? 'Sending…' : 'Email reset link'}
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
