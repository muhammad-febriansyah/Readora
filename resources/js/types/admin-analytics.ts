import type { AdminListFilters } from './admin-master';
import type { Paginated } from './book';

export type AnalyticsPeriodOption = { value: string; label: string };

export type AdminAnalyticsOverviewProps = {
    period: string;
    granularity: 'day' | 'month';
    periods: AnalyticsPeriodOption[];
    revenue: {
        series: { date: string; revenue: number; orders: number }[];
        total: number;
        orders: number;
        average_order: number;
        previous_total: number;
        change_percent: number | null;
    };
    funnel: { registered: number; ordered: number; paid: number };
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

export type AdminSearchAnalyticsProps = {
    period: string;
    periods: AnalyticsPeriodOption[];
    searches: {
        total: number;
        zero_results: number;
        top: { term: string; searches: number; results: number }[];
        missing: { term: string; searches: number; last_searched_at: string | null }[];
    };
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
