import { Head } from '@inertiajs/react';
import { edit, index } from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { CategoryForm } from '@/components/admin/category-form';
import { SubCategoryManager } from '@/components/admin/sub-category-manager';
import { PageHeader } from '@/components/page-header';
import type { AdminCategoryEditProps } from '@/types';

export default function EditCategory({ category, subCategories, locales }: AdminCategoryEditProps) {
    return (
        <>
            <Head title={`Edit ${category.name}`} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={category.name}
                    description="Kelola nama, terjemahan, dan subkategori"
                    breadcrumbs={[
                        { title: 'Kategori', href: index() },
                        { title: category.name, href: edit(category.id) },
                    ]}
                />
                <div className="grid min-w-0 items-start gap-5 xl:grid-cols-2">
                    <CategoryForm key={category.id} category={category} locales={locales} />
                    <SubCategoryManager category={category} subCategories={subCategories} locales={locales} />
                </div>
            </div>
        </>
    );
}
