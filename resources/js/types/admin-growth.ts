import type { AdminListFilters } from './admin-master';
import type { Paginated } from './book';

export type AffiliateStatus = 'pending' | 'active' | 'suspended';
export type WithdrawalStatus = 'pending' | 'paid' | 'rejected';

export type AdminAffiliateRow = {
    id: number;
    code: string;
    user: { id: number; name: string; email: string } | null;
    commission_percent: number;
    status: AffiliateStatus;
    conversions_count: number;
    earned_total: number;
};

export type AdminAffiliatesPageProps = {
    affiliates: Paginated<AdminAffiliateRow>;
    filters: AdminListFilters & { status: AffiliateStatus | null };
    pageSizes: number[];
    defaultCommission: number;
    affiliateCount: number;
};

export type AdminWithdrawalRow = {
    id: number;
    affiliate: { code: string; name: string; email: string | null };
    amount: number;
    bank_name: string;
    account_number: string;
    account_holder: string;
    status: WithdrawalStatus;
    admin_note: string | null;
    created_at: string | null;
};

export type DeepDiveStatus = 'queued' | 'generating' | 'draft' | 'published' | 'failed';

export type AdminDeepDive = {
    status: DeepDiveStatus;
    content: string | null;
    error_message: string | null;
    is_running: boolean;
    updated_at: string | null;
};

export type AdminWithdrawalsPageProps = {
    withdrawals: Paginated<AdminWithdrawalRow>;
    filters: AdminListFilters & { status: WithdrawalStatus | null };
    pageSizes: number[];
};
