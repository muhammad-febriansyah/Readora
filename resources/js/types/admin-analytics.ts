import type { AdminListFilters } from './admin-master';
import type { Paginated } from './book';

export type AnalyticsPeriodOption = { value: string; label: string };

export type AnalyticsRevenue = {
    series: { date: string; revenue: number; orders: number }[];
    total: number;
    orders: number;
    average_order: number;
    previous_total: number;
    change_percent: number | null;
};

export type AnalyticsFunnel = { registered: number; ordered: number; paid: number };

export type AdminAnalyticsOverviewProps = {
    period: string;
    granularity: 'day' | 'month';
    periods: AnalyticsPeriodOption[];
    /** Deferred: loaded right after the page renders. */
    revenue?: AnalyticsRevenue;
    /** Deferred: loaded right after the page renders. */
    funnel?: AnalyticsFunnel;
};

export type AdminBookStatRow = {
    id: number;
    title: string;
    author: string | null;
    status: 'draft' | 'published';
    cover_url: string | null;
    readers_count: number;
    completed_count: number;
    completion_rate: number | null;
    listeners_count: number;
    saves_count: number;
    comments_count: number;
};

export type AdminBookStatsProps = {
    books: Paginated<AdminBookStatRow>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AnalyticsSearches = {
    total: number;
    zero_results: number;
    top: { term: string; searches: number; results: number }[];
    missing: { term: string; searches: number; last_searched_at: string | null }[];
};

export type AdminSearchAnalyticsProps = {
    period: string;
    periods: AnalyticsPeriodOption[];
    /** Deferred: loaded right after the page renders. */
    searches?: AnalyticsSearches;
};

export type AnalyticsLocations = {
    /** Readers with a reader account. */
    readers: number;
    /** Readers whose phone sent a place. */
    located: number;
    /** The country the provinces and cities below belong to. */
    country: string | null;
    countries: { code: string | null; name: string; readers: number }[];
    provinces: { name: string; readers: number }[];
    cities: { city: string; province: string | null; readers: number; updated_at: string | null }[];
};

export type AdminLocationAnalyticsProps = {
    /** Deferred: loaded right after the page renders. */
    locations?: AnalyticsLocations;
};

export type AdminActivityRow = {
    id: number;
    action: string;
    label: string;
    method: string;
    path: string;
    subject: Record<string, string | number>;
    admin: { id: number; name: string; email: string } | null;
    ip_address: string | null;
    created_at: string | null;
};

export type AdminActivityPageProps = {
    activities: Paginated<AdminActivityRow>;
    filters: AdminListFilters & { admin: string | null; action: string | null; from: string | null; until: string | null };
    pageSizes: number[];
    actions: AnalyticsPeriodOption[];
    admins: AnalyticsPeriodOption[];
};
