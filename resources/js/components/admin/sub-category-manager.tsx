import { Form, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { FolderTree, Pencil, Plus, Save, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { destroy, store, update } from '@/actions/App/Http/Controllers/Admin/SubCategoryController';
import { LocaleBadge } from '@/components/admin/locale-badge';
import { NamedTranslationFields } from '@/components/admin/named-translation-fields';
import { RowActions } from '@/components/admin/row-actions';
import { TextField } from '@/components/admin/setting-fields';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCategory, AdminLocaleOption, AdminSubCategory } from '@/types';

type SubCategoryDialogContentProps = {
    category: AdminCategory;
    subCategory?: AdminSubCategory;
    locales: AdminLocaleOption[];
    onDone: () => void;
};

const SUB_CATEGORY_DIALOG_STYLES = 'max-h-[90svh] overflow-y-auto';

function SubCategoryDialogContent({ category, subCategory, locales, onDone }: SubCategoryDialogContentProps) {
    const formDefinition = subCategory
        ? update.form({ category: category.id, sub_category: subCategory.id })
        : store.form(category.id);

    return (
        <>
            <DialogTitle>{subCategory ? 'Edit subkategori' : 'Tambah subkategori'}</DialogTitle>
            <DialogDescription>Subkategori untuk {category.name}.</DialogDescription>
            <Form {...formDefinition} options={{ preserveScroll: true }} onSuccess={onDone} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                {({ processing, errors }) => (
                    <>
                        <TextField name="name" label="Nama subkategori" value={subCategory?.name} error={errors.name} required maxLength={255} placeholder="Contoh: Strategi" />
                        <NamedTranslationFields locales={locales} translations={subCategory?.translations} errors={errors} namePlaceholder="Nama subkategori di bahasa ini" descriptionPlaceholder="Penjelasan singkat subkategori" />
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    <X />
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : <Save />}
                                Simpan
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}

function AddSubCategoryDialog({ category, locales }: { category: AdminCategory; locales: AdminLocaleOption[] }) {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button type="button" className="h-10 rounded-full shadow-none">
                    <Plus />
                    Tambah
                </Button>
            </DialogTrigger>
            <DialogContent className={SUB_CATEGORY_DIALOG_STYLES}>
                <SubCategoryDialogContent category={category} locales={locales} onDone={() => setIsOpen(false)} />
            </DialogContent>
        </Dialog>
    );
}

export function SubCategoryManager({ category, subCategories, locales }: { category: AdminCategory; subCategories: AdminSubCategory[]; locales: AdminLocaleOption[] }) {
    const columns: ColumnDef<AdminSubCategory>[] = [
        {
            id: 'name',
            header: 'Subkategori',
            meta: { cellClassName: 'min-w-40 font-semibold whitespace-normal' },
            cell: ({ row: { original } }) => original.name,
        },
        {
            id: 'locales',
            header: 'Bahasa',
            meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden sm:table-cell' },
            cell: ({ row: { original } }) => {
                const savedLocales = Object.keys(original.translations);

                return savedLocales.length === 0 ? (
                    <span className="text-xs text-muted-foreground">Belum ada</span>
                ) : (
                    <span className="flex gap-1">
                        {savedLocales.map((locale) => (
                            <LocaleBadge key={locale} locale={locale} />
                        ))}
                    </span>
                );
            },
        },
        {
            id: 'books_count',
            header: 'Buku',
            meta: { cellClassName: 'text-muted-foreground tabular-nums' },
            cell: ({ row: { original } }) => original.books_count.toLocaleString('id-ID'),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { cellClassName: 'w-px' },
            cell: ({ row: { original } }) => (
                <RowActions
                    label={`Aksi ${original.name}`}
                    actions={[
                        {
                            label: 'Edit',
                            icon: Pencil,
                            dialogClassName: SUB_CATEGORY_DIALOG_STYLES,
                            dialog: (close) => <SubCategoryDialogContent category={category} subCategory={original} locales={locales} onDone={close} />,
                        },
                        {
                            label: 'Hapus',
                            icon: Trash2,
                            isDestructive: true,
                            confirm: {
                                title: 'Hapus subkategori ini?',
                                description: `"${original.name}" akan dihapus. Subkategori yang masih dipakai buku tidak bisa dihapus.`,
                                confirmLabel: 'Hapus',
                                onConfirm: () => router.delete(destroy.url({ category: category.id, sub_category: original.id }), { preserveScroll: true }),
                            },
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-base font-semibold">Subkategori</h2>
                    <p className="text-sm text-muted-foreground">{subCategories.length} subkategori</p>
                </div>
                <AddSubCategoryDialog category={category} locales={locales} />
            </div>
            <DataTable
                columns={columns}
                data={subCategories}
                getRowId={(subCategory) => String(subCategory.id)}
                label="Daftar subkategori"
                empty={<EmptyState icon={FolderTree} title="Belum ada subkategori" description="Tambahkan subkategori untuk kategori ini." />}
            />
        </section>
    );
}
