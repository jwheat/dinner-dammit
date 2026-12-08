import { Link } from '@inertiajs/react';
import { CalendarDays, ChefHat, Sparkles } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { Card, CardDescription, CardTitle } from '@/components/ui/Card';
import { LinkButton } from '@/components/ui/Button';
import { usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

export default function Today({ today }: { today: string }) {
    const { currentHousehold, auth } = usePage<SharedProps>().props;
    const firstName = auth.user?.name.split(' ')[0] ?? 'friend';

    return (
        <AppLayout title="Today">
            <PageHeader
                eyebrow={today}
                title={`Tonight in ${currentHousehold?.name ?? 'your Kitchen'}`}
                description="One day at a time. Preferably with dinner."
            />

            <div className="mt-6 grid gap-5 lg:grid-cols-[1.6fr_1fr]">
                <Card>
                    <div className="flex items-center gap-2 text-sm font-medium text-muted">
                        <CalendarDays
                            aria-hidden="true"
                            className="size-4"
                        />
                        Tonight's dinner
                    </div>

                    <h2 className="mt-3 text-2xl text-ink">
                        Nothing planned. Yet.
                    </h2>
                    <p className="mt-2 max-w-md text-sm leading-relaxed text-muted">
                        The calendar is wide open, {firstName}. Pick something
                        before someone suggests cereal for the third time this
                        week.
                    </p>

                    <div className="mt-5 flex flex-wrap gap-2">
                        <LinkButton href="/planner">
                            <Sparkles aria-hidden="true" className="size-4" />
                            Plan dinner
                        </LinkButton>
                        <LinkButton href="/menu" variant="secondary">
                            Browse the Menu
                        </LinkButton>
                    </div>
                </Card>

                <Card className="bg-linen/25">
                    <div className="flex items-center gap-2 text-sm font-medium text-muted">
                        <ChefHat aria-hidden="true" className="size-4" />
                        Your Kitchen
                    </div>
                    <CardTitle className="mt-2 text-lg">
                        {currentHousehold?.name}
                    </CardTitle>
                    <CardDescription>
                        Invite the household, check who's here, and set your
                        timezone.
                    </CardDescription>
                    <Link
                        href="/kitchen"
                        className="mt-4 inline-flex text-sm font-medium text-primary hover:underline"
                    >
                        Open Kitchen settings
                    </Link>
                </Card>
            </div>

            <div className="mt-5 rounded-2xl border border-dashed border-border/70 bg-surface/50 p-5 text-sm leading-relaxed text-muted">
                <p className="font-medium text-ink">What's cooking next</p>
                <p className="mt-1">
                    The Planner, Menu and History screens are being set up next.
                    You can already create your household, invite people and
                    switch Kitchens.
                </p>
            </div>
        </AppLayout>
    );
}
