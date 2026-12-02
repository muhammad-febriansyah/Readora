import type { PublicLocale } from '@/lib/public-locale';

const idLanguages: Record<PublicLocale, string> = {
    id: 'bahasa Indonesia',
    en: 'bahasa Inggris',
    ms: 'bahasa Melayu',
};

const enLanguages: Record<PublicLocale, string> = {
    id: 'Indonesian',
    en: 'English',
    ms: 'Malay',
};

const msLanguages: Record<PublicLocale, string> = {
    id: 'bahasa Indonesia',
    en: 'bahasa Inggeris',
    ms: 'bahasa Melayu',
};

const id = {
    index: {
        headTitle: 'Blog',
        eyebrow: 'Blog Readora',
        title: 'Catatan pendek untuk pembaca yang sibuk',
        intro: 'Tips membangun kebiasaan, cara memilih buku, dan kabar fitur terbaru Readora.',
        searchLabel: 'Cari artikel',
        searchPlaceholder: 'Cari artikel',
        notFoundTitle: 'Artikel tidak ditemukan',
        notFoundBody: 'Coba kata kunci lain atau bahasa lain.',
        emptyTitle: 'Belum ada artikel',
        emptyBody:
            'Artikel dalam bahasa ini akan muncul di sini setelah terbit.',
        latest: 'Artikel terbaru',
        availableIn: (count: number) => `Tersedia dalam ${count} bahasa`,
        paginationLabel: 'Halaman artikel',
        previousPage: 'Halaman sebelumnya',
        nextPage: 'Halaman berikutnya',
        pageNumber: (page: number) => `Halaman ${page}`,
    },
    show: {
        breadcrumb: 'Breadcrumb',
        home: 'Beranda',
        blog: 'Blog',
        team: (name: string) => `Tim ${name}`,
        readingTime: (minutes: number) => `${minutes} menit baca`,
        share: 'Bagikan',
        shareTitle: 'Bermanfaat? Bagikan artikel ini',
        shareBody: 'Ke teman yang juga sedang membangun kebiasaan membaca.',
        tableOfContents: 'Daftar isi',
        inThisArticle: 'Di artikel ini',
        related: 'Artikel lain',
        fallback: (requested: PublicLocale, shown: PublicLocale) =>
            `Artikel ini belum tersedia dalam ${idLanguages[requested]}. Ditampilkan dalam ${idLanguages[shown]}.`,
    },
    page: {
        breadcrumb: 'Breadcrumb',
        home: 'Beranda',
        updated: (date: string) => `Diperbarui ${date}`,
        fallback: (requested: PublicLocale, shown: PublicLocale) =>
            `Halaman ini belum tersedia dalam ${idLanguages[requested]}. Ditampilkan dalam ${idLanguages[shown]}.`,
    },
};

export type BlogCopy = typeof id;

export const blogCopy: Record<PublicLocale, BlogCopy> = {
    id,
    en: {
        index: {
            headTitle: 'Blog',
            eyebrow: 'Readora Blog',
            title: 'Short reads for busy readers',
            intro: 'Habit-building tips, how to pick your next book, and the latest Readora features.',
            searchLabel: 'Search articles',
            searchPlaceholder: 'Search articles',
            notFoundTitle: 'No articles found',
            notFoundBody: 'Try another keyword or another language.',
            emptyTitle: 'No articles yet',
            emptyBody:
                'Articles in this language will appear here once they are published.',
            latest: 'Latest article',
            availableIn: (count: number) => `Available in ${count} languages`,
            paginationLabel: 'Article pages',
            previousPage: 'Previous page',
            nextPage: 'Next page',
            pageNumber: (page: number) => `Page ${page}`,
        },
        show: {
            breadcrumb: 'Breadcrumb',
            home: 'Home',
            blog: 'Blog',
            team: (name: string) => `The ${name} team`,
            readingTime: (minutes: number) => `${minutes} min read`,
            share: 'Share',
            shareTitle: 'Found it useful? Share this article',
            shareBody: 'With a friend who is also building a reading habit.',
            tableOfContents: 'Table of contents',
            inThisArticle: 'In this article',
            related: 'More articles',
            fallback: (requested: PublicLocale, shown: PublicLocale) =>
                `This article is not available in ${enLanguages[requested]} yet. Showing it in ${enLanguages[shown]}.`,
        },
        page: {
            breadcrumb: 'Breadcrumb',
            home: 'Home',
            updated: (date: string) => `Updated ${date}`,
            fallback: (requested: PublicLocale, shown: PublicLocale) =>
                `This page is not available in ${enLanguages[requested]} yet. Showing it in ${enLanguages[shown]}.`,
        },
    },
    ms: {
        index: {
            headTitle: 'Blog',
            eyebrow: 'Blog Readora',
            title: 'Bacaan ringkas untuk pembaca yang sibuk',
            intro: 'Tip membina tabiat, cara memilih buku, dan berita ciri terbaharu Readora.',
            searchLabel: 'Cari artikel',
            searchPlaceholder: 'Cari artikel',
            notFoundTitle: 'Artikel tidak ditemui',
            notFoundBody: 'Cuba kata kunci lain atau bahasa lain.',
            emptyTitle: 'Belum ada artikel',
            emptyBody:
                'Artikel dalam bahasa ini akan dipaparkan di sini selepas diterbitkan.',
            latest: 'Artikel terbaharu',
            availableIn: (count: number) => `Tersedia dalam ${count} bahasa`,
            paginationLabel: 'Halaman artikel',
            previousPage: 'Halaman sebelumnya',
            nextPage: 'Halaman seterusnya',
            pageNumber: (page: number) => `Halaman ${page}`,
        },
        show: {
            breadcrumb: 'Jejak navigasi',
            home: 'Utama',
            blog: 'Blog',
            team: (name: string) => `Pasukan ${name}`,
            readingTime: (minutes: number) => `${minutes} minit baca`,
            share: 'Kongsi',
            shareTitle: 'Bermanfaat? Kongsi artikel ini',
            shareBody: 'Kepada rakan yang juga sedang membina tabiat membaca.',
            tableOfContents: 'Kandungan',
            inThisArticle: 'Dalam artikel ini',
            related: 'Artikel lain',
            fallback: (requested: PublicLocale, shown: PublicLocale) =>
                `Artikel ini belum tersedia dalam ${msLanguages[requested]}. Dipaparkan dalam ${msLanguages[shown]}.`,
        },
        page: {
            breadcrumb: 'Jejak navigasi',
            home: 'Utama',
            updated: (date: string) => `Dikemas kini ${date}`,
            fallback: (requested: PublicLocale, shown: PublicLocale) =>
                `Halaman ini belum tersedia dalam ${msLanguages[requested]}. Dipaparkan dalam ${msLanguages[shown]}.`,
        },
    },
};
