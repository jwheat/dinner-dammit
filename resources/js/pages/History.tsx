import { History as HistoryIcon } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { EmptyState } from '@/components/EmptyState';
import { LinkButton } from '@/components/ui/Button';

export default function History() {
    return (
        <AppLayout title="History">
            <PageHeader
                eyebrow="The Archive"
                title="History"
                description="What you actually ate, as opposed to what you meant to."
            />

            <div className="mt-6">
                <EmptyState
                    icon={HistoryIcon}
                    title="No meals eaten yet."
                    description="Once meals are marked eaten, they'll show up here with a simple way to have them again."
                    action={
                        <LinkButton href="/planner" variant="secondary">
                            Open the Planner
                        </LinkButton>
                    }
                />
            </div>
        </AppLayout>
    );
}
