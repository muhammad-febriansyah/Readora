import { Head } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { AuthorForm } from '@/components/admin/author-form';
import { PageHeader } from '@/components/page-header';
import type { AdminLocaleOption } from '@/types';

export default function CreateAuthor({ locales }: { locales: AdminLocaleOption[] }) {
    return (
        <>
            <Head title="Tambah penulis" />

            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Tambah penulis"
                    description="Isi nama, foto, dan bio per bahasa"
                    breadcrumbs={[
                        { title: 'Penulis', href: index() },
                        { title: 'Tambah penulis', href: create() },
                    ]}
                />
                <AuthorForm locales={locales} />
            </div>
        </>
    );
}
