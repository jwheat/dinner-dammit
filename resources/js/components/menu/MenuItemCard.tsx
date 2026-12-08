import { router } from '@inertiajs/react';
import { Archive, Clock, Pencil, RotateCcw, Star } from 'lucide-react';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { cn } from '@/lib/cn';
import { formatMinutes, isAnytime, mealTypeLabel } from '@/lib/menu';
import type { MenuItemSummary, Option } from '@/types';

export function MenuItemCard({
    item,
    mealTypeOptions,
    onEdit,
}: {
    item: MenuItemSummary;
    mealTypeOptions: Option[];
    onEdit: () => void;
}) {
    function toggleFavorite() {
        router.patch(
            `/menu/${item.id}/favorite`,
            { favorite: !item.is_favorite, version: item.version },
            { preserveScroll: true },
        );
    }

    function toggleArchive() {
        router.patch(
            `/menu/${item.id}/archive`,
            { archived: !item.is_archived, version: item.version },
            { preserveScroll: true },
        );
    }

    const minutes = formatMinutes(item.estimated_minutes);

    return (
        <Card as="article" className="flex flex-col">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="text-lg leading-snug text-ink">{item.name}</h3>
                    <div className="mt-2 flex flex-wrap items-center gap-1.5">
                        <Badge tone="neutral">{item.category_label}</Badge>
                        {isAnytime(item.meal_types) ? (
                            <Badge tone="sage">Anytime</Badge>
                        ) : (
                            item.meal_types.map((mealType) => (
                                <Badge key={mealType} tone="sage">
                                    {mealTypeLabel(mealTypeOptions, mealType)}
                                </Badge>
                            ))
                        )}
                        {item.is_archived && <Badge tone="mustard">Archived</Badge>}
                    </div>
                </div>

                <button
                    type="button"
                    onClick={toggleFavorite}
                    aria-pressed={item.is_favorite}
                    aria-label={
                        item.is_favorite
                            ? `Remove ${item.name} from favorites`
                            : `Favorite ${item.name}`
                    }
                    className={cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-full transition-colors',
                        item.is_favorite
                            ? 'bg-mustard/25 text-ink'
                            : 'text-muted hover:bg-linen/60 hover:text-ink',
                    )}
                >
                    <Star
                        aria-hidden="true"
                        className={cn('size-5', item.is_favorite && 'fill-mustard')}
                        strokeWidth={item.is_favorite ? 1.8 : 2}
                    />
                </button>
            </div>

            {item.description && (
                <p className="mt-3 line-clamp-2 text-sm leading-relaxed text-muted">
                    {item.description}
                </p>
            )}

            {item.tags.length > 0 && (
                <ul className="mt-3 flex flex-wrap gap-1.5" aria-label="Tags">
                    {item.tags.map((tag) => (
                        <li
                            key={tag.id}
                            className="rounded-full bg-linen/45 px-2 py-0.5 text-xs text-muted"
                        >
                            {tag.name}
                        </li>
                    ))}
                </ul>
            )}

            <div className="mt-auto pt-4">
                <div className="flex items-center justify-between gap-2 text-xs text-muted">
                    <span className="inline-flex items-center gap-1.5">
                        <Clock aria-hidden="true" className="size-3.5" />
                        {item.last_eaten_at
                            ? `Last eaten ${item.last_eaten_at}`
                            : 'Never eaten'}
                    </span>
                    {minutes && <span>{minutes}</span>}
                </div>

                <div className="mt-3 flex items-center gap-1 border-t border-linen pt-3">
                    <Button variant="secondary" size="sm" onClick={onEdit}>
                        <Pencil aria-hidden="true" className="size-4" />
                        Edit
                    </Button>
                    <Button
                        variant="tertiary"
                        size="sm"
                        onClick={toggleArchive}
                        aria-label={
                            item.is_archived
                                ? `Restore ${item.name} to the Menu`
                                : `Archive ${item.name}`
                        }
                    >
                        {item.is_archived ? (
                            <RotateCcw aria-hidden="true" className="size-4" />
                        ) : (
                            <Archive aria-hidden="true" className="size-4" />
                        )}
                        {item.is_archived ? 'Restore' : 'Archive'}
                    </Button>
                </div>
            </div>
        </Card>
    );
}
