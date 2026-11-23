import { Head } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { CategoryForm } from '@/components/admin/category-form';
import { PageHeader } from '@/components/page-header';
import type { AdminLocaleOption } from '@/types';

export default function CreateCategory({ locales }: { locales: AdminLocaleOption[] }) {
    return (
        <>
            <Head title="Tambah kategori" />

            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Tambah kategori"
                    description="Setelah dibuat, kamu bisa menambahkan subkategori"
                    breadcrumbs={[
                        { title: 'Kategori', href: index() },
                        { title: 'Tambah kategori', href: create() },
                    ]}
                />
                <CategoryForm locales={locales} />
            </div>
        </>
    );
}
