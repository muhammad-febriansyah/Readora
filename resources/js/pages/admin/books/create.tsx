import { Head } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/Admin/BookController';
import { BookForm } from '@/components/admin/book-form';
import { PageHeader } from '@/components/page-header';
import type { AdminCategoryOption, AdminLocaleOption, ContentLocale } from '@/types';

type CreateBookProps = {
    categories: AdminCategoryOption[];
    locales: AdminLocaleOption[];
    defaultLocale: ContentLocale;
};

export default function CreateBook({ categories, locales, defaultLocale }: CreateBookProps) {
    return (
        <>
            <Head title="Tambah buku" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Tambah buku"
                    description="Isi data buku langkah demi langkah, lalu buat ringkasan manual atau dengan AI"
                    breadcrumbs={[
                        { title: 'Buku', href: index() },
                        { title: 'Tambah buku', href: create() },
                    ]}
                />
                <BookForm categories={categories} locales={locales} defaultLocale={defaultLocale} />
            </div>
        </>
    );
}
