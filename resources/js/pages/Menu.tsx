import { BookOpen } from 'lucide-react';
import { AppLayout } from '@/layouts/AppLayout';
import { PageHeader } from '@/components/PageHeader';
import { EmptyState } from '@/components/EmptyState';
import { LinkButton } from '@/components/ui/Button';

export default function Menu() {
    return (
        <AppLayout title="Menu">
            <PageHeader
                eyebrow="The Menu"
                title="Your household's ideas"
                description="Meals worth remembering, without the recipe homework."
            />

            <div className="mt-6">
                <EmptyState
                    icon={BookOpen}
                    title="Apparently, we eat nothing."
                    description="The Menu opens in the next build phase. Soon you'll be able to capture ideas with nothing more than a name."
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
