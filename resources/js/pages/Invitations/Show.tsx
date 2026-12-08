import { router } from '@inertiajs/react';
import {
    CalendarClock,
    CircleCheck,
    CircleSlash,
    MailWarning,
    ShieldAlert,
} from 'lucide-react';
import { AuthLayout } from '@/layouts/AuthLayout';
import { Alert } from '@/components/ui/Alert';
import { Button, LinkButton } from '@/components/ui/Button';
import type { ReactNode } from 'react';

interface InvitationProps {
    token: string;
    invitationStatus:
        | 'pending'
        | 'accepted'
        | 'revoked'
        | 'expired'
        | 'not_found';
    householdName: string | null;
    email: string | null;
    expiresAt: string | null;
    signedInEmail: string | null;
    isVerified: boolean;
}

const expiresFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'long',
});

export default function ShowInvitation({
    token,
    invitationStatus,
    householdName,
    email,
    expiresAt,
    signedInEmail,
    isVerified,
}: InvitationProps) {
    const kitchen = householdName ?? 'this Kitchen';
    const returnTo = `/invitations/${token}`;
    const loginHref = `/login?redirect=${encodeURIComponent(returnTo)}`;
    const registerHref = `/register?redirect=${encodeURIComponent(returnTo)}`;
    const emailMatches =
        email !== null &&
        signedInEmail !== null &&
        email.toLowerCase() === signedInEmail.toLowerCase();

    const accepted = () => {
        router.post(`/invitations/${token}/accept`);
    };

    let content: ReactNode;

    switch (invitationStatus) {
        case 'accepted':
            content = (
                <StateBlock
                    icon={<CircleCheck aria-hidden="true" className="size-6" />}
                    title="This invitation has already been used."
                    description="Someone accepted it, possibly you. If that wasn't you, ask for a fresh link."
                    action={
                        <LinkButton href="/today">Go to Today</LinkButton>
                    }
                />
            );
            break;
        case 'revoked':
            content = (
                <StateBlock
                    icon={<CircleSlash aria-hidden="true" className="size-6" />}
                    title="This invitation was revoked."
                    description="The owner changed their mind or sent a newer link. Ask them for another invitation."
                    action={
                        <LinkButton href="/login" variant="secondary">
                            Sign in
                        </LinkButton>
                    }
                />
            );
            break;
        case 'expired':
            content = (
                <StateBlock
                    icon={<CalendarClock aria-hidden="true" className="size-6" />}
                    title="This invitation has expired."
                    description="Invitation links only work for a limited time. Ask the Kitchen owner for a new one."
                    action={
                        <LinkButton href="/login" variant="secondary">
                            Sign in
                        </LinkButton>
                    }
                />
            );
            break;
        case 'not_found':
            content = (
                <StateBlock
                    icon={<MailWarning aria-hidden="true" className="size-6" />}
                    title="This invitation link isn't valid."
                    description="Check that you copied the whole link from the email. If it still fails, ask for a new invitation."
                    action={
                        <LinkButton href="/login" variant="secondary">
                            Sign in
                        </LinkButton>
                    }
                />
            );
            break;
        default:
            content = (
                <>
                    <div className="mb-6">
                        <p className="text-xs font-semibold tracking-[0.16em] text-muted uppercase">
                            An invitation
                        </p>
                        <h1 className="mt-2 text-2xl text-ink">
                            You're invited to {kitchen}.
                        </h1>
                        <p className="mt-2 text-sm leading-relaxed text-muted">
                            A shared household menu, fewer dinner arguments, and
                            probably a lot of pasta.
                        </p>
                    </div>

                    <dl className="mb-5 space-y-2 rounded-xl border border-linen bg-linen/25 p-4 text-sm">
                        {email && (
                            <div className="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                                <dt className="text-muted">Invited email</dt>
                                <dd className="font-medium break-all text-ink">
                                    {email}
                                </dd>
                            </div>
                        )}
                        {expiresAt && (
                            <div className="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                                <dt className="text-muted">Expires</dt>
                                <dd className="font-medium text-ink">
                                    {expiresFormatter.format(
                                        new Date(expiresAt),
                                    )}
                                </dd>
                            </div>
                        )}
                    </dl>

                    {signedInEmail === null ? (
                        <div className="space-y-3">
                            <p className="text-sm leading-relaxed text-muted">
                                Sign in (or create an account) with{' '}
                                {email ? (
                                    <span className="font-medium text-ink">
                                        {email}
                                    </span>
                                ) : (
                                    'the invited email address'
                                )}{' '}
                                to accept.
                            </p>
                            <LinkButton
                                href={loginHref}
                                size="lg"
                                className="w-full"
                            >
                                Sign in to accept
                            </LinkButton>
                            <LinkButton
                                href={registerHref}
                                variant="secondary"
                                size="lg"
                                className="w-full"
                            >
                                Create an account
                            </LinkButton>
                        </div>
                    ) : !emailMatches ? (
                        <div className="space-y-4">
                            <Alert tone="warning" title="Wrong account">
                                You're signed in as{' '}
                                <span className="font-medium">
                                    {signedInEmail}
                                </span>
                                . This invitation is for {email}. Sign out and
                                sign in with the invited address.
                            </Alert>
                            <Button
                                variant="secondary"
                                size="lg"
                                className="w-full"
                                onClick={() => router.post('/logout')}
                            >
                                Sign out
                            </Button>
                        </div>
                    ) : !isVerified ? (
                        <div className="space-y-4">
                            <Alert
                                tone="warning"
                                title="Verify your email first"
                            >
                                We need to confirm you own {signedInEmail}.
                                Verify your email, then come back to this link.
                            </Alert>
                            <LinkButton
                                href="/email/verify"
                                size="lg"
                                className="w-full"
                            >
                                Verify email
                            </LinkButton>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            <Button
                                size="lg"
                                className="w-full"
                                onClick={accepted}
                            >
                                Join {kitchen}
                            </Button>
                            <p className="text-center text-xs text-muted">
                                This link works once. No pressure.
                            </p>
                        </div>
                    )}
                </>
            );
    }

    return (
        <AuthLayout title="Invitation" wide>
            {invitationStatus === 'pending' && emailMatches && !isVerified && (
                <Alert tone="info" className="mb-5">
                    <span className="flex items-start gap-2">
                        <ShieldAlert
                            aria-hidden="true"
                            className="mt-0.5 size-4 shrink-0"
                        />
                        Kitchen access requires a verified email address.
                    </span>
                </Alert>
            )}
            {content}
        </AuthLayout>
    );
}

function StateBlock({
    icon,
    title,
    description,
    action,
}: {
    icon: ReactNode;
    title: string;
    description: string;
    action: ReactNode;
}) {
    return (
        <div className="text-center">
            <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-linen text-muted">
                {icon}
            </span>
            <h1 className="text-xl text-ink">{title}</h1>
            <p className="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-muted">
                {description}
            </p>
            <div className="mt-5 flex justify-center">{action}</div>
        </div>
    );
}
