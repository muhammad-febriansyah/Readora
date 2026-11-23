import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { BookOpen } from 'lucide-react';
import { edit, index } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { AuthorForm } from '@/components/admin/author-form';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import type { AdminAuthor, AdminLocaleOption } from '@/types';

type AuthorBook = AdminAuthor['books'][number];

const bookColumns: ColumnDef<AuthorBook>[] = [
    {
        id: 'title',
        header: 'Buku',
        meta: { cellClassName: 'min-w-44 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={editBook(original.id)} className="font-semibold hover:text-primary">
                {original.title}
            </Link>
        ),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <StatusBadge status={original.status} />,
    },
];

export default function EditAuthor({ author, locales }: { author: AdminAuthor; locales: AdminLocaleOption[] }) {
    return (
        <>
            <Head title={`Edit ${author.name}`} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={author.name}
                    description="Kelola profil penulis dan lihat bukunya"
                    breadcrumbs={[
                        { title: 'Penulis', href: index() },
                        { title: author.name, href: edit(author.id) },
                    ]}
                />
                <div className="grid min-w-0 items-start gap-5 xl:grid-cols-2">
                    <AuthorForm key={author.id} author={author} locales={locales} />
                    <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
                        <div>
                            <h2 className="text-base font-semibold">Buku</h2>
                            <p className="text-sm text-muted-foreground">
                                {author.books_count.toLocaleString('id-ID')} buku{author.books_count > author.books.length ? `, menampilkan ${author.books.length} pertama` : ''}
                            </p>
                        </div>
                        <DataTable
                            columns={bookColumns}
                            data={author.books}
                            getRowId={(book) => String(book.id)}
                            label="Buku penulis"
                            empty={<EmptyState icon={BookOpen} title="Belum ada buku" description="Penulis ini belum terhubung ke buku." />}
                        />
                    </section>
                </div>
            </div>
        </>
    );
}
