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
