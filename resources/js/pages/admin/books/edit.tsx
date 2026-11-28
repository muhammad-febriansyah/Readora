import { Head } from '@inertiajs/react';
import { edit, index } from '@/actions/App/Http/Controllers/Admin/BookController';
import { BookForm } from '@/components/admin/book-form';
import { DeepDivePanel } from '@/components/admin/deep-dive-panel';
import { SummaryMatrix } from '@/components/admin/summary-matrix';
import { PageHeader } from '@/components/page-header';
import type { AdminBook, AdminCategoryOption, AdminDeepDive, AdminLocaleOption, AdminRelatedPreview, AdminSummaryRow } from '@/types';

type EditBookProps = {
    book: AdminBook;
    summaries: AdminSummaryRow[];
    categories: AdminCategoryOption[];
    locales: AdminLocaleOption[];
    durationOptions: number[];
    deepDives: Partial<Record<AdminLocaleOption['value'], AdminDeepDive>>;
    relatedPreview: AdminRelatedPreview;
};

export default function EditBook({ book, summaries, categories, locales, durationOptions, deepDives, relatedPreview }: EditBookProps) {
    return (
        <>
            <Head title={`Edit ${book.title}`} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={book.title}
                    description="Kelola info buku, konten per bahasa, dan ringkasan"
                    breadcrumbs={[
                        { title: 'Buku', href: index() },
                        { title: book.title, href: edit(book.id) },
                    ]}
                />
                <SummaryMatrix book={book} summaries={summaries} locales={locales} durationOptions={durationOptions} />
                <DeepDivePanel bookId={book.id} locales={locales} deepDives={deepDives} />
                <BookForm key={book.id} book={book} relatedPreview={relatedPreview} categories={categories} locales={locales} />
            </div>
        </>
    );
}
