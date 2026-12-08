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

export interface SharedProps {
    appName: string;
    auth: {
        user: User | null;
    };
    currentHousehold: CurrentHousehold | null;
    households: HouseholdSummary[];
    flash: Flash;
    status?: string | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}
