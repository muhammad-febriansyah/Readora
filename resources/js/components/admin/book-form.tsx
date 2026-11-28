import { Form, router } from '@inertiajs/react';
import { Save, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/BookController';
import { destroy as destroyTranslation } from '@/actions/App/Http/Controllers/Admin/BookTranslationController';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { RelatedBooksField } from '@/components/admin/related-books-field';
import { CheckboxField, ImageField, SelectField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { SlugField } from '@/components/admin/slug-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { ACCESS_LEVEL_LABELS, ADMIN_FIELD_STYLES, BOOK_STATUS_LABELS, TIER_OPTIONS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBook, AdminCategoryOption, AdminLocaleOption, ContentLocale } from '@/types';

/** Mirrors SaveBookRequest::MAX_RELATED_BOOKS. */
const MAX_RELATED_BOOKS = 6;

type BookFormProps = {
    book?: AdminBook;
    categories: AdminCategoryOption[];
    locales: AdminLocaleOption[];
    defaultLocale?: ContentLocale;
};

type FormErrors = Record<string, string | undefined>;

function toOptions(labels: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(labels).map(([value, label]) => ({ value, label }));
}

function LanguagePanel({
    locale,
    book,
    errors,
    active,
    canDelete,
    onTitleChange,
}: {
    locale: AdminLocaleOption;
    book?: AdminBook;
    errors: FormErrors;
    active: boolean;
    canDelete: boolean;
    onTitleChange: (title: string) => void;
}) {
    const translation = book?.translations[locale.value];
    const fieldName = (field: string): string => `translations[${locale.value}][${field}]`;
    const fieldError = (field: string): string | undefined => errors[`translations.${locale.value}.${field}`];

    return (
        <div className={cn('grid gap-5', !active && 'hidden')}>
            <TextField name={fieldName('title')} label={`Judul (${locale.label})`} value={translation?.title} error={fieldError('title')} maxLength={255} markRequired placeholder="Contoh: Atomic Habits" onChange={(event) => onTitleChange(event.target.value)} />
            <TextareaField
                name={fieldName('overview')}
                label="Ringkasan singkat"
                value={translation?.overview}
                error={fieldError('overview')}
                maxLength={2000}
                rows={4}
                placeholder="Gambaran isi buku dalam beberapa kalimat"
            />
            <TextareaField
                name={fieldName('target_readers')}
                label="Buku ini untuk kamu yang…"
                value={translation?.target_readers}
                error={fieldError('target_readers')}
                maxLength={5000}
                rows={4}
                placeholder={'Ingin mengubah kebiasaan tapi sering gagal\nSering merasa jalan di tempat'}
                hint="Satu poin per baris. Tampil di halaman detail buku."
            />
            <TextareaField
                name={fieldName('learning_points')}
                label="Yang akan dipelajari"
                value={translation?.learning_points}
                error={fieldError('learning_points')}
                maxLength={5000}
                rows={5}
                placeholder={'Cara membangun kebiasaan kecil\nCara menjaga konsistensi'}
                hint="Satu poin per baris."
            />
            <TextareaField name={fieldName('author_bio')} label="Bio penulis" value={translation?.author_bio} error={fieldError('author_bio')} maxLength={2000} rows={3} placeholder="Profil singkat penulis buku" />
            <TextField name={fieldName('tags')} label="Tag" value={translation?.tags} error={fieldError('tags')} maxLength={500} placeholder="produktivitas, kebiasaan" hint="Pisahkan dengan koma." />

            {book && canDelete && (
                <div className="flex justify-end">
                    <ConfirmDialog
                        trigger={
                            <Button type="button" variant="ghost" size="sm" className="text-destructive hover:bg-destructive/10 hover:text-destructive">
                                <Trash2 />
                                Hapus bahasa {locale.label}
                            </Button>
                        }
                        title={`Hapus bahasa ${locale.label}?`}
                        description="Konten buku dan semua ringkasan dalam bahasa ini akan terhapus permanen."
                        confirmLabel="Hapus bahasa"
                        onConfirm={() => router.delete(destroyTranslation.url({ book: book.id, locale: locale.value }), { preserveScroll: true })}
                    />
                </div>
            )}
        </div>
    );
}

export function BookForm({ book, categories, locales, defaultLocale }: BookFormProps) {
    const firstLocale: ContentLocale = locales.find((locale) => book?.translations[locale.value])?.value ?? locales[0]?.value ?? 'id';
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(firstLocale);
    const [categoryId, setCategoryId] = useState(book ? String(book.category_id) : '');
    const [subCategoryId, setSubCategoryId] = useState(book?.sub_category_id ? String(book.sub_category_id) : '');
    const [tier, setTier] = useState(book?.tier ?? '');
    const [status, setStatus] = useState<string>(book?.status ?? 'draft');
    const [accessLevel, setAccessLevel] = useState<string>(book?.access_level ?? 'premium');

    const [titles, setTitles] = useState<Partial<Record<ContentLocale, string>>>({});
    const slugSource = [defaultLocale, ...locales.map((locale) => locale.value)].map((locale) => (locale ? titles[locale]?.trim() : '')).find(Boolean) ?? '';

    const selectedCategory = categories.find((category) => String(category.id) === categoryId);
    const formDefinition = book ? update.form(book.id) : store.form();

    return (
        <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]', ADMIN_FIELD_STYLES)}>
            {({ processing, errors }) => (
                <>
                    <div className="grid min-w-0 gap-5">
                        <section className="rounded-2xl bg-card p-5 sm:p-6">
                            <h2 className="mb-5 text-base font-semibold">Info buku</h2>
                            <div className="grid gap-5 md:grid-cols-2">
                                <TextField name="author" label="Penulis" value={book?.author} error={errors.author} required maxLength={255} placeholder="Chip Heath & Dan Heath" hint="Pisahkan beberapa penulis dengan koma atau &." />
                                <SlugField key={book?.slug ?? 'new'} source={slugSource} value={book?.slug} error={errors.slug} maxLength={255} placeholder="atomic-habits" />
                                <SelectField
                                    name="category_id"
                                    label="Kategori"
                                    value={categoryId}
                                    onValueChange={(value) => {
                                        setCategoryId(value);
                                        setSubCategoryId('');
                                    }}
                                    options={categories.map((category) => ({ value: String(category.id), label: category.name }))}
                                    placeholder="Pilih kategori"
                                    required
                                    error={errors.category_id}
                                />
                                <SelectField
                                    name="sub_category_id"
                                    label="Subkategori"
                                    value={subCategoryId}
                                    onValueChange={setSubCategoryId}
                                    options={(selectedCategory?.sub_categories ?? []).map((subCategory) => ({ value: String(subCategory.id), label: subCategory.name }))}
                                    emptyLabel="Tanpa subkategori"
                                    error={errors.sub_category_id}
                                />
                                <TextField name="rating" type="number" step="0.01" min={0} max={5} label="Rating" value={book?.rating} error={errors.rating} placeholder="0 - 5" />
                                <TextField name="rating_count" type="number" min={0} label="Jumlah rating" value={book?.rating_count} error={errors.rating_count} placeholder="0" />
                            </div>
                        </section>

                        <section className="rounded-2xl bg-card p-5 sm:p-6">
                            <h2 className="text-base font-semibold">Konten per bahasa</h2>
                            <p className="mt-0.5 mb-4 text-sm text-muted-foreground">Isi judul pada bahasa yang ingin kamu pakai. Bahasa lain boleh dikosongkan.</p>

                            <ToggleGroup
                                type="single"
                                value={activeLocale}
                                onValueChange={(value) => {
                                    if (value) {
                                        setActiveLocale(value as ContentLocale);
                                    }
                                }}
                                aria-label="Bahasa konten"
                                className="mb-5 flex-wrap justify-start gap-2"
                            >
                                {locales.map((locale) => {
                                    const hasError = Object.keys(errors).some((key) => key.startsWith(`translations.${locale.value}.`));
                                    const isSaved = book?.saved_locales.includes(locale.value);
                                    const isActive = activeLocale === locale.value;

                                    return (
                                        <ToggleGroupItem
                                            key={locale.value}
                                            value={locale.value}
                                            className="h-9 flex-none gap-2 rounded-full! bg-background px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                                        >
                                            {locale.label}
                                            {hasError ? (
                                                <span className="size-2 rounded-full bg-destructive" aria-label="Ada kesalahan" />
                                            ) : (
                                                isSaved && <span className={cn('size-2 rounded-full', isActive ? 'bg-primary-foreground' : 'bg-primary')} aria-label="Sudah diisi" />
                                            )}
                                        </ToggleGroupItem>
                                    );
                                })}
                            </ToggleGroup>

                            <InputError message={errors.translations} className="mb-4" />

                            {locales.map((locale) => (
                                <LanguagePanel
                                    key={locale.value}
                                    locale={locale}
                                    book={book}
                                    errors={errors}
                                    active={activeLocale === locale.value}
                                    canDelete={Boolean(book?.saved_locales.includes(locale.value)) && (book?.saved_locales.length ?? 0) > 1}
                                    onTitleChange={(title) => setTitles((current) => ({ ...current, [locale.value]: title }))}
                                />
                            ))}
                        </section>

                        <section className="rounded-2xl bg-card p-5 sm:p-6">
                            <h2 className="text-base font-semibold">Buku terkait</h2>
                            <p className="mt-0.5 mb-4 text-sm text-muted-foreground">Rekomendasi yang tampil di bawah ringkasan.</p>
                            <RelatedBooksField
                                key={book?.id ?? 'new'}
                                bookId={book?.id}
                                value={book?.related_books ?? []}
                                max={MAX_RELATED_BOOKS}
                                error={errors.related_book_ids ?? Object.entries(errors).find(([key]) => key.startsWith('related_book_ids.'))?.[1]}
                            />
                        </section>
                    </div>

                    <aside className="grid min-w-0 gap-5 lg:sticky lg:top-4">
                        <section className="rounded-2xl bg-card p-5">
                            <ImageField
                                key={`cover-${book?.cover_url}`}
                                name="cover"
                                label="Cover"
                                currentUrl={book?.cover_url ?? null}
                                accept=".png,.jpg,.jpeg,.webp"
                                error={errors.cover}
                                hint="PNG, JPG, atau WebP. Maksimal 2 MB."
                                previewClassName="h-36 w-24"
                            />
                        </section>

                        <section className="grid gap-5 rounded-2xl bg-card p-5">
                            <h2 className="text-base font-semibold">Publikasi</h2>
                            <SelectField name="status" label="Status" value={status} onValueChange={setStatus} options={toOptions(BOOK_STATUS_LABELS)} placeholder="Pilih status" required error={errors.status} />
                            <SelectField name="access_level" label="Akses" value={accessLevel} onValueChange={setAccessLevel} options={toOptions(ACCESS_LEVEL_LABELS)} placeholder="Pilih akses" required error={errors.access_level} />
                            <SelectField name="tier" label="Tier" value={tier} onValueChange={setTier} options={TIER_OPTIONS} emptyLabel="Tanpa tier" error={errors.tier} />
                            <CheckboxField name="is_featured" label="Buku pilihan" checked={book?.is_featured} />
                            <CheckboxField name="is_popular" label="Buku populer" checked={book?.is_popular} />
                            <Button type="submit" disabled={processing} className="h-11 w-full rounded-full font-semibold shadow-none" data-test="save-book-button">
                                {processing ? <Spinner /> : <Save />}
                                {book ? 'Simpan buku' : 'Buat buku'}
                            </Button>
                        </section>
                    </aside>
                </>
            )}
        </Form>
    );
}
