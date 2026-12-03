import type { AdminLocaleOption } from './admin-books';
import type { AdminListFilters } from './admin-master';
import type { Paginated } from './book';
import type { ContentLocale } from './settings';

export type AdminContentType = { value: 'page' | 'blog'; label: string };

export type AdminContentPageRow = {
    id: number;
    slug: string;
    title: string;
    excerpt: string | null;
    cover_url: string | null;
    locales: ContentLocale[];
    is_published: boolean;
    is_required: boolean;
    published_at: string | null;
    updated_at: string | null;
};

export type AdminContentPagesProps = {
    type: AdminContentType;
    pages: Paginated<AdminContentPageRow>;
    filters: AdminListFilters & { status: 'draft' | 'published' | null };
    pageSizes: number[];
};

export type AdminContentDetail = {
    id: number;
    slug: string;
    cover_url: string | null;
    is_published: boolean;
    published_at: string | null;
    updated_at: string | null;
    translations: { locale: ContentLocale; title: string; excerpt: string | null; body: string; word_count: number }[];
};

export type AdminContentPageFormProps = {
    type: AdminContentType;
    page: {
        id: number;
        slug: string;
        cover_url: string | null;
        is_published: boolean;
        is_required: boolean;
        translations: Partial<Record<ContentLocale, { title: string; excerpt: string | null; body: string }>>;
    } | null;
    locales: AdminLocaleOption[];
};

export type OrderStatus ='pending' | 'paid' | 'expired' | 'failed' | 'refunded';
export type RefundStatus = 'pending' | 'approved' | 'rejected';

export type AdminPlan = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    price: number;
    compare_at_price: number | null;
    seats: number;
    duration_days: number | null;
    sort_order: number;
    is_active: boolean;
};

export type AdminPlanRow = AdminPlan & { orders_count: number };

export type AdminPlansPageProps = {
    plans: Paginated<AdminPlanRow>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminAiTopUpPackage = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    tokens: number;
    price: number;
    compare_at_price: number | null;
    sort_order: number;
    is_active: boolean;
};

export type AdminAiFeature = { key: string; label: string; description: string; cost: number };

export type AdminAiTopUpsPageProps = {
    packages: Paginated<AdminAiTopUpPackage>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminAiTokenCostsProps = { features: AdminAiFeature[] };

export type AdminAiTopUpFormProps = {
    package: AdminAiTopUpPackage | null;
    features: AdminAiFeature[];
};

export type AdminCoupon = {
    id: number;
    code: string;
    type: 'percent' | 'fixed';
    value: number;
    max_redemptions: number | null;
    redeemed_count: number;
    starts_at: string | null;
    expires_at: string | null;
    is_active: boolean;
    is_redeemable: boolean;
};

export type AdminCouponsPageProps = {
    coupons: Paginated<AdminCoupon>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminOrderRow = {
    id: number;
    order_number: string;
    customer: { id: number; name: string; email: string } | null;
    plan: string;
    total: number;
    status: OrderStatus;
    paid_at: string | null;
    created_at: string | null;
};

export type AdminOrdersPageProps = {
    orders: Paginated<AdminOrderRow>;
    filters: AdminListFilters & { status: OrderStatus | null };
    pageSizes: number[];
};

export type AdminOrderPayment = {
    id: number;
    provider: string;
    reference: string;
    transaction_id: string | null;
    amount: number;
    status: string;
    paid_at: string | null;
    created_at: string | null;
};

export type AdminOrderRefund = {
    id: number;
    reason: string;
    status: RefundStatus;
    admin_note: string | null;
    processed_at: string | null;
    created_at: string | null;
};

export type AdminOrderDetail = AdminOrderRow & {
    is_top_up: boolean;
    ai_tokens: number | null;
    subtotal: number;
    discount: number;
    coupon: string | null;
    expires_at: string | null;
    membership: { status: string; starts_at: string; ends_at: string | null; revoked_at: string | null } | null;
    payments: AdminOrderPayment[];
    refunds: AdminOrderRefund[];
};

export type AdminRefundRow = {
    id: number;
    order_id: number;
    order_number: string;
    total: number;
    customer: { name: string; email: string } | null;
    reason: string;
    status: RefundStatus;
    admin_note: string | null;
    created_at: string | null;
    processed_at: string | null;
};

export type AdminRefundsPageProps = {
    refunds: Paginated<AdminRefundRow>;
    filters: AdminListFilters & { status: RefundStatus | null };
    pageSizes: number[];
};

export type TransactionReportFilters = {
    from: string;
    to: string;
    status: OrderStatus | null;
    plan: number | null;
    search: string | null;
    per_page: number;
};

export type TransactionReportRow = {
    id: number;
    order_number: string;
    created_at: string | null;
    paid_at: string | null;
    status: OrderStatus;
    customer: { name: string; email: string } | null;
    plan: string | null;
    coupon: string | null;
    subtotal: number;
    discount: number;
    total: number;
    provider: string | null;
};

export type TransactionReportPageProps = {
    filters: TransactionReportFilters;
    summary: {
        orders: number;
        paid: number;
        pending: number;
        unpaid: number;
        refunded: number;
        gross: number;
        discount: number;
        net: number;
        refunded_amount: number;
        average: number;
        conversion: number | null;
    };
    trend: { granularity: 'day' | 'month'; series: { date: string; revenue: number; orders: number; refunded: number }[] };
    byPlan: { name: string; orders: number; revenue: number }[];
    byCoupon: { code: string; orders: number; discount: number; revenue: number }[];
    transactions: Paginated<TransactionReportRow>;
    plans: { value: string; label: string }[];
    pageSizes: number[];
};
