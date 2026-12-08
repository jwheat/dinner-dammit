import { CalendarPlus } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { EmptyState } from '@/components/EmptyState';
import { LinkButton } from '@/components/ui/Button';

export default function Planner() {
    return (
        <AppLayout title="Planner">
            <PageHeader
                eyebrow="The Calendar"
                title="Planner"
                description="Map out the week, or at least the next argument."
            />

            <div className="mt-6">
                <EmptyState
                    icon={CalendarPlus}
                    title="Seven days. Zero plans. Bold strategy."
                    description="Scheduling, meal slots and the automatic generator arrive in the next build phase. Your appetite may want to prepare."
                    action={
                        <LinkButton href="/today" variant="secondary">
                            Back to Today
                        </LinkButton>
                    }
                />
            </div>
        </AppLayout>
    );
}
