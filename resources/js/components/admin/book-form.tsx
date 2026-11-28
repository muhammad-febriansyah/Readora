import { Form, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, BookOpen, Check, Pencil, Save, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { edit as editAuthor } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { edit, store, update } from '@/actions/App/Http/Controllers/Admin/BookController';
import { destroy as destroyTranslation } from '@/actions/App/Http/Controllers/Admin/BookTranslationController';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { CoverField } from '@/components/admin/cover-field';
import { LocaleFlag } from '@/components/locale-flag';
import { CheckboxField, SelectField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { SlugField } from '@/components/admin/slug-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { ACCESS_LEVEL_LABELS, ADMIN_FIELD_STYLES, BOOK_STATUS_LABELS, TIER_OPTIONS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBook, AdminCategoryOption, AdminLocaleOption, AdminRelatedPreview, ContentLocale } from '@/types';

type BookFormProps = {
    book?: AdminBook;
    relatedPreview?: AdminRelatedPreview;
    categories: AdminCategoryOption[];
    locales: AdminLocaleOption[];
    defaultLocale?: ContentLocale;
};

type FormErrors = Record<string, string | undefined>;

function toOptions(labels: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(labels).map(([value, label]) => ({ value, label }));
}

function AuthorBios({ locale, authors }: { locale: AdminLocaleOption; authors?: AdminBook['author_profiles'] }) {
    return (
        <div className="grid gap-2">
            <p className="text-sm font-medium">Bio penulis</p>
            {!authors || authors.length === 0 ? (
                <p className="rounded-xl bg-background p-3.5 text-xs leading-relaxed text-muted-foreground">Bio diambil dari profil penulis di menu Penulis. Profil dibuat otomatis dari kolom Penulis saat buku disimpan.</p>
            ) : (
                authors.map((author) => {
                    const bio = author.bios[locale.value];

                    return (
                        <div key={author.id} className="grid gap-1 rounded-xl bg-background p-3.5">
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-sm font-semibold">{author.name}</span>
                                <Link href={editAuthor(author.id)} className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline">
                                    <Pencil className="size-3" aria-hidden />
                                    {bio ? 'Edit bio' : 'Isi bio'}
                                </Link>
                            </div>
                            <p className={cn('text-sm leading-relaxed whitespace-pre-line', !bio && 'text-muted-foreground')}>{bio ?? `Belum ada bio dalam bahasa ${locale.label}.`}</p>
                        </div>
                    );
                })
            )}
        </div>
    );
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
            <AuthorBios locale={locale} authors={book?.author_profiles} />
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

const WIZARD_STEPS = [
    { title: 'Info buku', description: 'Penulis, kategori, cover' },
    { title: 'Konten', description: 'Judul dan isi per bahasa' },
    { title: 'Publikasi', description: 'Akses dan label buku' },
    { title: 'Ringkasan & voice', description: 'Manual atau AI' },
] as const;

const INFO_FIELDS = ['author', 'slug', 'category_id', 'sub_category_id', 'rating', 'rating_count', 'cover'];

/** The wizard step that holds the first field with a server error. */
function stepForErrors(errors: FormErrors): number {
    const keys = Object.keys(errors);

    if (keys.some((key) => INFO_FIELDS.includes(key))) {
        return 0;
    }

    if (keys.some((key) => key === 'translations' || key.startsWith('translations.'))) {
        return 1;
    }

    return 2;
}

export function WizardStepper({ current }: { current: number }) {
    return (
        <ol className="grid gap-2 sm:grid-cols-4" aria-label="Langkah membuat buku">
            {WIZARD_STEPS.map((step, index) => {
                const isDone = index < current;
                const isCurrent = index === current;

                return (
                    <li
                        key={step.title}
                        aria-current={isCurrent ? 'step' : undefined}
                        className={cn('flex items-center gap-3 rounded-2xl bg-card p-3.5', isCurrent && 'ring-2 ring-primary')}
                    >
                        <span
                            className={cn(
                                'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                isDone ? 'bg-primary text-primary-foreground' : isCurrent ? 'bg-accent text-accent-foreground' : 'bg-background text-muted-foreground',
                            )}
                        >
                            {isDone ? <Check className="size-4" aria-hidden /> : index + 1}
                        </span>
                        <span className="min-w-0">
                            <span className={cn('block truncate text-sm font-semibold', !isCurrent && !isDone && 'text-muted-foreground')}>{step.title}</span>
                            <span className="block truncate text-xs text-muted-foreground">{step.description}</span>
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}

export function BookForm({ book, relatedPreview, categories, locales, defaultLocale }: BookFormProps) {
    const isWizard = book === undefined;
    const firstLocale: ContentLocale = locales.find((locale) => book?.translations[locale.value])?.value ?? locales[0]?.value ?? 'id';
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(firstLocale);
    const [categoryId, setCategoryId] = useState(book ? String(book.category_id) : '');
    const [subCategoryId, setSubCategoryId] = useState(book?.sub_category_id ? String(book.sub_category_id) : '');
    const [tier, setTier] = useState(book?.tier ?? '');
    const [status, setStatus] = useState<string>(book?.status ?? 'draft');
    const [accessLevel, setAccessLevel] = useState<string>(book?.access_level ?? 'premium');
    const [step, setStep] = useState(0);
    const [stepError, setStepError] = useState<string | null>(null);
    const stepContainer = useRef<HTMLDivElement>(null);

    const [titles, setTitles] = useState<Partial<Record<ContentLocale, string>>>({});
    const slugSource = [defaultLocale, ...locales.map((locale) => locale.value)].map((locale) => (locale ? titles[locale]?.trim() : '')).find(Boolean) ?? '';

    const selectedCategory = categories.find((category) => String(category.id) === categoryId);
    const formDefinition = book ? update.form(book.id) : store.form();

    function canLeaveStep(currentStep: number): boolean {
        if (currentStep === 0) {
            const author = stepContainer.current?.querySelector<HTMLInputElement>('input[name="author"]')?.value.trim() ?? '';

            if (author === '' || categoryId === '') {
                setStepError('Isi penulis dan pilih kategori dulu.');

                return false;
            }
        }

        if (currentStep === 1 && !Object.values(titles).some((title) => title?.trim())) {
            setStepError('Isi judul minimal dalam satu bahasa.');

            return false;
        }

        setStepError(null);

        return true;
    }

    function goTo(nextStep: number): void {
        if (nextStep > step && !canLeaveStep(step)) {
            return;
        }

        setStep(nextStep);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    const stepClass = (index: number) => (isWizard && step !== index ? 'hidden' : undefined);

    return (
        <Form
            {...formDefinition}
            options={{ preserveScroll: true }}
            onError={(errors) => isWizard && setStep(stepForErrors(errors))}
            onKeyDown={(event) => {
                if (isWizard && step < 2 && event.key === 'Enter' && event.target instanceof HTMLInputElement) {
                    event.preventDefault();
                    goTo(step + 1);
                }
            }}
            className={cn('grid min-w-0 gap-5', ADMIN_FIELD_STYLES)}
        >
            {({ processing, errors }) => {
                const infoSection = (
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
                );

                const coverSection = (
                    <section className="rounded-2xl bg-card p-5">
                        <CoverField key={`cover-${book?.cover_url}`} name="cover" label="Cover" currentUrl={book?.cover_url ?? null} accept=".png,.jpg,.jpeg,.webp" error={errors.cover} hint="PNG, JPG, atau WebP. Maksimal 2 MB. Rasio 2:3 paling pas." title={slugSource || book?.title} />
                    </section>
                );

                const contentSection = (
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
                                const isFilled = book?.saved_locales.includes(locale.value) || Boolean(titles[locale.value]?.trim());
                                const isActive = activeLocale === locale.value;

                                return (
                                    <ToggleGroupItem
                                        key={locale.value}
                                        value={locale.value}
                                        className="h-9 flex-none gap-2 rounded-full! bg-background px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                                    >
                                        <LocaleFlag locale={locale.value} />
                                        {locale.label}
                                        {hasError ? (
                                            <span className="size-2 rounded-full bg-destructive" aria-label="Ada kesalahan" />
                                        ) : (
                                            isFilled && <span className={cn('size-2 rounded-full', isActive ? 'bg-primary-foreground' : 'bg-primary')} aria-label="Sudah diisi" />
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
                );

                const relatedSection = (
                    <section className="rounded-2xl bg-card p-5 sm:p-6">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h2 className="text-base font-semibold">Buku terkait</h2>
                                <p className="mt-0.5 text-sm text-muted-foreground">Dipilih otomatis: penulis yang sama, lalu subkategori dan kategori yang sama, diurutkan dari yang paling populer.</p>
                            </div>
                            {relatedPreview?.locale && <LocaleFlag locale={relatedPreview.locale} className="mt-1" />}
                        </div>
                        {relatedPreview && relatedPreview.books.length > 0 ? (
                            <ol className="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                {relatedPreview.books.map((related, index) => (
                                    <li key={related.id}>
                                        <Link href={edit(related.id)} className="flex items-center gap-3 rounded-xl bg-background p-2.5 hover:bg-accent">
                                            <span className="w-4 shrink-0 text-center text-xs font-semibold text-muted-foreground">{index + 1}</span>
                                            <span className="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md bg-card">
                                                {related.cover_url ? <img src={related.cover_url} alt="" className="size-full object-cover" /> : <BookOpen className="size-4 text-muted-foreground" aria-hidden />}
                                            </span>
                                            <span className="min-w-0">
                                                <span className="line-clamp-1 text-sm font-medium">{related.title}</span>
                                                <span className="line-clamp-1 text-xs text-muted-foreground">{related.author ?? 'Tanpa penulis'}</span>
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ol>
                        ) : (
                            <p className="mt-4 rounded-xl bg-background p-3.5 text-sm text-muted-foreground">
                                {isWizard ? 'Daftarnya muncul setelah buku disimpan.' : 'Belum ada buku terbit yang cocok. Daftar terisi otomatis saat buku lain dengan penulis atau kategori yang sama terbit.'}
                            </p>
                        )}
                    </section>
                );

                const publishFields = (
                    <>
                        {isWizard ? (
                            <>
                                <input type="hidden" name="status" value="draft" />
                                <p className="rounded-xl bg-background p-3.5 text-xs leading-relaxed text-muted-foreground">Buku dibuat sebagai draft. Terbitkan setelah minimal satu ringkasan terbit.</p>
                            </>
                        ) : (
                            <SelectField
                                name="status"
                                label="Status"
                                value={status}
                                onValueChange={setStatus}
                                options={toOptions(BOOK_STATUS_LABELS)}
                                placeholder="Pilih status"
                                required
                                error={errors.status}
                                hint={book?.has_published_summary ? undefined : 'Buku baru bisa terbit setelah minimal satu ringkasannya terbit.'}
                            />
                        )}
                        <SelectField name="access_level" label="Akses" value={accessLevel} onValueChange={setAccessLevel} options={toOptions(ACCESS_LEVEL_LABELS)} placeholder="Pilih akses" required error={errors.access_level} />
                        <SelectField name="tier" label="Tier" value={tier} onValueChange={setTier} options={TIER_OPTIONS} emptyLabel="Tanpa tier" error={errors.tier} />
                        <CheckboxField name="is_featured" label="Buku pilihan" checked={book?.is_featured} />
                        <CheckboxField name="is_popular" label="Buku populer" checked={book?.is_popular} />
                    </>
                );

                if (!isWizard) {
                    return (
                        <div className="grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                            <div className="grid min-w-0 gap-5">
                                {infoSection}
                                {contentSection}
                                {relatedSection}
                            </div>

                            <aside className="grid min-w-0 gap-5 lg:sticky lg:top-4">
                                {coverSection}
                                <section className="grid gap-5 rounded-2xl bg-card p-5">
                                    <h2 className="text-base font-semibold">Publikasi</h2>
                                    {publishFields}
                                    <Button type="submit" disabled={processing} className="h-11 w-full rounded-full font-semibold shadow-none" data-test="save-book-button">
                                        {processing ? <Spinner /> : <Save />}
                                        Simpan buku
                                    </Button>
                                </section>
                            </aside>
                        </div>
                    );
                }

                return (
                    <>
                        <WizardStepper current={step} />

                        <div ref={stepContainer} className="grid min-w-0 gap-5">
                            <div className={cn('grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]', stepClass(0))}>
                                {infoSection}
                                {coverSection}
                            </div>

                            <div className={stepClass(1)}>{contentSection}</div>

                            <div className={cn('grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,420px)_minmax(0,1fr)]', stepClass(2))}>
                                <section className="grid gap-5 rounded-2xl bg-card p-5">
                                    <h2 className="text-base font-semibold">Publikasi</h2>
                                    {publishFields}
                                </section>
                                {relatedSection}
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-card p-4">
                            <p className="text-sm text-muted-foreground" role={stepError ? 'alert' : undefined}>
                                {stepError ? <span className="text-destructive">{stepError}</span> : `Langkah ${step + 1} dari ${WIZARD_STEPS.length}`}
                            </p>
                            <div className="flex gap-2">
                                {step > 0 && (
                                    <Button type="button" variant="outline" className="h-11 rounded-full bg-card px-5 shadow-none" onClick={() => goTo(step - 1)}>
                                        <ArrowLeft />
                                        Kembali
                                    </Button>
                                )}
                                {step < 2 ? (
                                    <Button type="button" className="h-11 rounded-full px-6 font-semibold shadow-none" onClick={() => goTo(step + 1)}>
                                        Lanjut
                                        <ArrowRight />
                                    </Button>
                                ) : (
                                    <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none" data-test="save-book-button">
                                        {processing ? <Spinner /> : <Save />}
                                        Buat buku & lanjut ke ringkasan
                                    </Button>
                                )}
                            </div>
                        </div>
                    </>
                );
            }}
        </Form>
    );
}
