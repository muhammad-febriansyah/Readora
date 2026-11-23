export type BookTier = 'iconic' | 'mainstream' | 'hidden_gem' | 'underrated';

export type BookTaxonomy = {
    id: number;
    name: string;
};

export type Book = {
    id: number;
    slug: string;
    title: string;
    author: string | null;
    category: BookTaxonomy;
    sub_category: BookTaxonomy | null;
    cover_url: string | null;
    rating: string | null;
    rating_count: number;
    is_featured: boolean;
    is_popular: boolean;
    tags: string[] | null;
    tier: BookTier | string | null;
    source_created_at: string | null;
};

export type BookCategory = {
    name: string;
    count: number;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    page: number | null;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
