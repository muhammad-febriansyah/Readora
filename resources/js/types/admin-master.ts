import type { AdminLocaleOption } from './admin-books';
import type { Paginated } from './book';
import type { ContentLocale } from './settings';

export type NamedTranslation = {
    name: string;
    description: string | null;
};

export type AdminListFilters = {
    search: string | null;
    sort: string | null;
    direction: 'asc' | 'desc';
    per_page: number;
    [filter: string]: string | number | null;
};

export type AdminCategoryRow = {
    id: number;
    name: string;
    locales: ContentLocale[];
    sub_categories_count: number;
    books_count: number;
};

export type AdminCategoriesPageProps = {
    categories: Paginated<AdminCategoryRow>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminCategory = {
    id: number;
    name: string;
    translations: Partial<Record<ContentLocale, NamedTranslation>>;
};

export type AdminSubCategory = AdminCategory & {
    books_count: number;
};

export type AdminCategoryEditProps = {
    category: AdminCategory;
    subCategories: AdminSubCategory[];
    locales: AdminLocaleOption[];
};

export type AdminAuthorRow = {
    id: number;
    name: string;
    slug: string;
    photo_url: string | null;
    locales: ContentLocale[];
    books_count: number;
    updated_at: string | null;
};

export type AdminAuthorsPageProps = {
    authors: Paginated<AdminAuthorRow>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminAuthor = {
    id: number;
    name: string;
    slug: string;
    photo_url: string | null;
    books_count: number;
    translations: Partial<Record<ContentLocale, { bio: string }>>;
    books: { id: number; title: string; status: 'draft' | 'published' }[];
};

export type AdminUserRow = {
    id: number;
    name: string;
    email: string;
    avatar_url: string | null;
    role: 'admin' | 'user';
    has_active_membership: boolean;
    is_active: boolean;
    is_verified: boolean;
    created_at: string | null;
    deactivated_at: string | null;
};

export type AdminUsersPageProps = {
    users: Paginated<AdminUserRow>;
    filters: AdminListFilters & { role: 'admin' | 'user' | null; state: 'active' | 'inactive' | null; membership: 'active' | 'none' | null };
    pageSizes: number[];
};

export type AdminEditableUser = AdminUserRow & {
    phone: string | null;
    address: string | null;
};

export type AdminUserEditProps = {
    managedUser: AdminEditableUser;
    isSelf: boolean;
};

export type AdminUserMembershipStatus = 'active' | 'scheduled' | 'expired' | 'revoked';

export type AdminUserMembership = {
    id: number;
    plan: string;
    source: 'order' | 'manual' | 'seat';
    order_id: number | null;
    order_number: string | null;
    seat_owner: string | null;
    granted_by: string | null;
    note: string | null;
    status: AdminUserMembershipStatus;
    starts_at: string;
    ends_at: string | null;
    ends_at_input: string | null;
};

export type AdminUserOrder = {
    id: number;
    order_number: string;
    plan: string;
    total: number;
    status: 'pending' | 'paid' | 'expired' | 'failed' | 'refunded';
    paid_at: string | null;
    created_at: string | null;
};

export type AdminGrantablePlan = {
    id: number;
    name: string;
    duration_days: number | null;
};

export type AdminAiTokenTransaction = {
    id: number;
    type: string;
    label: string;
    feature: string | null;
    order: { id: number; order_number: string } | null;
    amount: number;
    balance_after: number;
    created_at: string | null;
};

export type AdminUserAiTokens = { balance: number; transactions: AdminAiTokenTransaction[] };

export type AdminUserDetailProps = {
    managedUser: AdminEditableUser & {
        /** Place names the reader's phone sent after they allowed location. */
        location: { city: string | null; province: string | null; country: string | null; updated_at: string | null } | null;
        two_factor_enabled: boolean;
        passkeys_count: number;
        updated_at: string | null;
    };
    memberships: AdminUserMembership[];
    orders: AdminUserOrder[];
    aiTokens: AdminUserAiTokens;
    plans: AdminGrantablePlan[];
    canChangeStatus: boolean;
    statusBlockedReason: string | null;
    canDelete: boolean;
    deleteBlockedReason: string | null;
};
