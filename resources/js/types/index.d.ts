export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
}

export interface HouseholdSummary {
    id: number;
    name: string;
}

export interface CurrentHousehold extends HouseholdSummary {
    timezone: string;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
    info?: string | null;
}

export type MealTypeValue = 'breakfast' | 'brunch' | 'lunch' | 'dinner';

export type MenuCategoryValue =
    | 'main'
    | 'side'
    | 'dessert'
    | 'appetizer'
    | 'soup'
    | 'salad'
    | 'complete'
    | 'other';

export interface Option {
    value: string;
    label: string;
}

export interface MenuTag {
    id: number;
    name: string;
}

export interface MenuItemSummary {
    id: number;
    name: string;
    description: string | null;
    category: MenuCategoryValue;
    category_label: string;
    estimated_minutes: number | null;
    is_favorite: boolean;
    is_archived: boolean;
    version: number;
    meal_types: MealTypeValue[];
    tags: MenuTag[];
    last_eaten_at: string | null;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export type ArchivedFilter = 'active' | 'all' | 'only';

export type MenuSort = 'name' | 'last_eaten';

export interface MenuFilters {
    q: string;
    category: MenuCategoryValue | null;
    meal_type: MealTypeValue | null;
    tag: number | null;
    favorites: boolean;
    archived: ArchivedFilter;
    sort: MenuSort;
    has_active: boolean;
}

export type MealPlanKindValue = 'home' | 'leftovers' | 'eating_out' | 'no_meal';

export type MealPlanStatusValue = 'planned' | 'eaten' | 'skipped';

export interface MealPlanDish {
    id: number;
    menu_item_id: number | null;
    role: string;
    position: number;
    name: string;
    description: string | null;
}

export interface MealPlanSummary {
    id: number;
    meal_date: string;
    meal_type: MealTypeValue;
    kind: MealPlanKindValue;
    status: MealPlanStatusValue;
    notes: string | null;
    is_locked: boolean;
    version: number;
    eaten_at: string | null;
    dishes: MealPlanDish[];
}

export interface CalendarDay {
    date: string;
    label: string;
    plans: MealPlanSummary[];
}

export interface PlannerProps {
    start: string;
    days: number;
    mealTypeOptions: Option[];
    enabledMealTypes: MealTypeValue[];
    calendarDays: CalendarDay[];
    menuItems: MenuItemSummary[];
    planning: PlannerPreferences;
    planningOptions: PlanningOptions;
}

export interface NumberOption {
    value: number;
    label: string;
}

export interface PlanningOptions {
    durations: NumberOption[];
    repeatWindows: NumberOption[];
}

export interface PlannerPreferences {
    default_duration: number;
    repeat_days: number;
    prefer_quick_weekdays: boolean;
    prefer_variety: boolean;
    prefer_favorites: boolean;
    include_leftovers: boolean;
    excluded_count: number;
}

export type PlannerEntrySource = 'generated' | 'pinned' | 'leftovers';

/** A preview entry the client wants preserved on the next generation. */
export interface PlannerPin {
    meal_date: string;
    menu_item_id: number | null;
    kind: 'home' | 'leftovers';
}

/** A preview entry the user just rejected for a specific day (reroll). */
export interface PlannerAvoid {
    meal_date: string;
    menu_item_id: number | null;
    kind: 'home' | 'leftovers';
}

/** The entry a reroll replaced, so the UI can tell whether it changed. */
export interface PlannerReroll {
    meal_date: string;
    previous_menu_item_id: number | null;
    previous_kind: 'home' | 'leftovers';
}

export interface PlannerEntry {
    meal_date: string;
    meal_type: MealTypeValue;
    kind: 'home' | 'leftovers';
    menu_item_id: number | null;
    name: string | null;
    category: MenuCategoryValue | null;
    category_label: string | null;
    estimated_minutes: number | null;
    is_favorite: boolean;
    source: PlannerEntrySource;
    replaces_meal_plan_id: number | null;
    replaces_version: number | null;
}

export type PlannerGapReason =
    | 'no_candidates'
    | 'all_excluded'
    | 'repeat_window';

export interface PlannerGap {
    meal_date: string;
    reason: PlannerGapReason;
    message: string;
}

export type PlannerPreservedReason =
    | 'completed'
    | 'skipped'
    | 'locked'
    | 'not_at_home'
    | 'already_planned';

export interface PlannerPreserved {
    meal_date: string;
    status: MealPlanStatusValue;
    kind: MealPlanKindValue;
    reason: PlannerPreservedReason;
}

export interface PlannerPreview {
    seed: number;
    start_date: string;
    end_date: string;
    days: number;
    meal_type: MealTypeValue;
    repeat_days: number;
    entries: PlannerEntry[];
    gaps: PlannerGap[];
    preserved: PlannerPreserved[];
    relaxation: { repeat_days: number; label: string } | null;
    summary: {
        slots: number;
        filled: number;
        gaps: number;
        replaced: number;
        preserved: number;
        leftovers: number;
    };
}

export interface HistoryFilters {
    q: string;
    has_active: boolean;
}

export interface HistoryProps {
    meals: Paginated<MealPlanSummary>;
    filters: HistoryFilters;
    mealTypeOptions: Option[];
    lastEaten: MealPlanSummary | null;
    counts: {
        eaten: number;
    };
}

export interface SharedProps {
    appName: string;
    auth: {
        user: User | null;
    };
    currentHousehold: CurrentHousehold | null;
    households: HouseholdSummary[];
    enabledMealTypes: MealTypeValue[];
    flash: Flash;
    status?: string | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}
