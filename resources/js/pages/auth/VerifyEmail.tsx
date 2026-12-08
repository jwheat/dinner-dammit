import { useForm, usePage } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import { AuthLayout } from '@/layouts/AuthLayout';
import { Button } from '@/components/ui/Button';
import type { SharedProps } from '@/types';

export default function VerifyEmail() {
    const { auth } = usePage<SharedProps>().props;
    const { post, processing } = useForm({});

    return (
        <AuthLayout title="Verify your email">
            <div className="mb-6 flex items-start gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-sage/15 text-sage-deep">
                    <MailCheck aria-hidden="true" className="size-5" />
                </span>
                <div>
                    <h1 className="text-2xl text-ink">One quick check.</h1>
                    <p className="mt-2 text-sm leading-relaxed text-muted">
                        We sent a verification link to{' '}
                        <span className="font-medium text-ink">
                            {auth.user?.email}
                        </span>
                        . Open it to finish setting up your account.
                    </p>
                </div>
            </div>

            <div className="space-y-3">
                <Button
                    size="lg"
                    className="w-full"
                    disabled={processing}
                    onClick={() => post('/email/verification-notification')}
                >
                    {processing ? 'Sending…' : 'Resend verification email'}
                </Button>

                <Button
                    variant="secondary"
                    size="lg"
                    className="w-full"
                    onClick={() => post('/logout')}
                >
                    Sign out
                </Button>
            </div>

            <p className="mt-6 border-t border-linen pt-5 text-center text-sm text-muted">
                You'll need a verified email before joining someone else's
                Kitchen. Ours, not yours.
            </p>
        </AuthLayout>
    );
}
