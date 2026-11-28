import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    AudioLines,
    BookOpen,
    Check,
    PenLine,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';
import {
    edit as editBook,
    index as booksIndex,
} from '@/actions/App/Http/Controllers/Admin/BookController';
import {
    show as setup,
    store as storeSetup,
} from '@/actions/App/Http/Controllers/Admin/BookSetupController';
import { WizardStepper } from '@/components/admin/book-form';
import { SelectField } from '@/components/admin/setting-fields';
import InputError from '@/components/input-error';
import { LocaleFlag } from '@/components/locale-flag';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldLabel,
    FieldTitle,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBookSetupProps } from '@/types';

type Method = 'manual' | 'ai';

const MAX_DURATIONS = 6;

function ChoiceCard({
    value,
    isSelected,
    isDisabled = false,
    icon: Icon,
    title,
    description,
}: {
    value: Method;
    isSelected: boolean;
    isDisabled?: boolean;
    icon: typeof PenLine;
    title: string;
    description: string;
}) {
    return (
        <FieldLabel
            htmlFor={`method-${value}`}
            className="w-full rounded-2xl! border-2 border-transparent bg-background transition hover:border-border has-data-[state=checked]:border-primary has-data-[state=checked]:bg-accent/60"
        >
            <Field orientation="horizontal" data-disabled={isDisabled}>
                <span
                    className={cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-xl',
                        isSelected
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-card text-muted-foreground',
                    )}
                >
                    <Icon className="size-5" aria-hidden />
                </span>
                <FieldContent>
                    <FieldTitle className="font-semibold">{title}</FieldTitle>
                    <FieldDescription>{description}</FieldDescription>
                </FieldContent>
                <RadioGroupItem
                    id={`method-${value}`}
                    value={value}
                    disabled={isDisabled}
                />
            </Field>
        </FieldLabel>
    );
}

export default function BookSetup({
    book,
    locales,
    durationOptions,
    existingDurations,
    wordsPerMinute,
    aiReady,
    voiceReady,
    writingStyles,
    defaultWritingStyle,
    chapterLimits,
}: AdminBookSetupProps) {
    const [method, setMethod] = useState<Method>(aiReady ? 'ai' : 'manual');
    const [durations, setDurations] = useState<number[]>(() =>
        existingDurations.length > 0
            ? existingDurations
            : durationOptions.slice(0, 1),
    );
    const [selectedLocales, setSelectedLocales] = useState<string[]>(() => {
        const withTitle = locales
            .filter((locale) => locale.title !== null)
            .map((locale) => locale.value);

        return withTitle.length > 0
            ? withTitle
            : locales.slice(0, 1).map((locale) => locale.value);
    });
    const [customMinutes, setCustomMinutes] = useState('');
    const [autoVoice, setAutoVoice] = useState(voiceReady);
    const [chapterCount, setChapterCount] = useState('');
    const [style, setStyle] = useState(defaultWritingStyle);
    const chapterOptions = Array.from(
        { length: chapterLimits.max - chapterLimits.min + 1 },
        (_, index) => ({
            value: String(chapterLimits.min + index),
            label: `${chapterLimits.min + index} bab`,
        }),
    );
    const maxChaptersFor = (minutes: number) =>
        Math.max(
            chapterLimits.min,
            Math.min(
                chapterLimits.max,
                Math.floor((minutes * wordsPerMinute) / chapterLimits.min_words),
            ),
        );
    const chaptersPerDuration = durations
        .map((minutes) => {
            const wanted =
                chapterCount === ''
                    ? Math.max(
                          chapterLimits.min,
                          Math.min(chapterLimits.max, Math.round(minutes / 2)),
                      )
                    : Number(chapterCount);

            return `${minutes} menit = ${Math.min(wanted, maxChaptersFor(minutes))} bab`;
        })
        .join(', ');
    const isChapterCountLimited =
        chapterCount !== '' &&
        durations.some(
            (minutes) => Number(chapterCount) > maxChaptersFor(minutes),
        );

    const allDurations = [
        ...new Set([...durationOptions, ...existingDurations, ...durations]),
    ].sort((a, b) => a - b);
    const summaryCount = durations.length * selectedLocales.length;

    function changeDurations(values: string[]): void {
        if (values.length <= MAX_DURATIONS) {
            setDurations(values.map(Number).sort((a, b) => a - b));
        }
    }

    function addCustomDuration(): void {
        const minutes = Number(customMinutes);

        if (
            Number.isInteger(minutes) &&
            minutes >= 1 &&
            minutes <= 120 &&
            !durations.includes(minutes) &&
            durations.length < MAX_DURATIONS
        ) {
            setDurations((current) =>
                [...current, minutes].sort((a, b) => a - b),
            );
        }

        setCustomMinutes('');
    }

    return (
        <>
            <Head title={`Ringkasan ${book.title}`} />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Buat ringkasan"
                    description={`Langkah terakhir untuk "${book.title}". Bisa diubah kapan saja dari halaman buku.`}
                    breadcrumbs={[
                        { title: 'Buku', href: booksIndex() },
                        { title: book.title, href: editBook(book.id) },
                        { title: 'Ringkasan', href: setup(book.id) },
                    ]}
                />

                <WizardStepper current={3} />

                <Form
                    {...storeSetup.form(book.id)}
                    options={{ preserveScroll: true }}
                    className={cn(
                        'grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]',
                        ADMIN_FIELD_STYLES,
                    )}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid min-w-0 gap-5">
                                <section className="grid gap-4 rounded-2xl bg-card p-5 sm:p-6">
                                    <div>
                                        <h2 className="text-base font-semibold">
                                            Durasi
                                        </h2>
                                        <p className="mt-0.5 text-sm text-muted-foreground">
                                            Panjang ringkasan dihitung{' '}
                                            {wordsPerMinute} kata per menit.
                                            Maksimal {MAX_DURATIONS} durasi.
                                        </p>
                                    </div>
                                    {durations.map((minutes) => (
                                        <input
                                            key={minutes}
                                            type="hidden"
                                            name="durations[]"
                                            value={minutes}
                                        />
                                    ))}
                                    <div className="flex flex-wrap items-center gap-2">
                                        <ToggleGroup
                                            type="multiple"
                                            value={durations.map(String)}
                                            onValueChange={changeDurations}
                                            aria-label="Pilih durasi"
                                            className="flex-wrap justify-start gap-2"
                                        >
                                            {allDurations.map((minutes) => {
                                                const isSelected =
                                                    durations.includes(minutes);

                                                return (
                                                    <ToggleGroupItem
                                                        key={minutes}
                                                        value={String(minutes)}
                                                        className="group/duration h-11 flex-none gap-2 rounded-full! bg-background px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                                                    >
                                                        {isSelected && (
                                                            <Check />
                                                        )}
                                                        {minutes} menit
                                                        <span className="text-xs text-muted-foreground group-data-[state=on]/duration:text-primary-foreground/75">
                                                            ~
                                                            {(
                                                                minutes *
                                                                wordsPerMinute
                                                            ).toLocaleString(
                                                                'id-ID',
                                                            )}{' '}
                                                            kata
                                                        </span>
                                                    </ToggleGroupItem>
                                                );
                                            })}
                                        </ToggleGroup>
                                        <div className="flex gap-2">
                                            <Input
                                                type="number"
                                                min={1}
                                                max={120}
                                                value={customMinutes}
                                                onChange={(event) =>
                                                    setCustomMinutes(
                                                        event.target.value,
                                                    )
                                                }
                                                onKeyDown={(event) => {
                                                    if (event.key === 'Enter') {
                                                        event.preventDefault();
                                                        addCustomDuration();
                                                    }
                                                }}
                                                placeholder="Menit lain"
                                                aria-label="Durasi lain dalam menit"
                                                className="w-32"
                                            />
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                className="h-11 rounded-full shadow-none"
                                                onClick={addCustomDuration}
                                            >
                                                Tambah
                                            </Button>
                                        </div>
                                    </div>
                                    <InputError
                                        message={
                                            errors.durations ??
                                            Object.entries(errors).find(
                                                ([key]) =>
                                                    key.startsWith(
                                                        'durations.',
                                                    ),
                                            )?.[1]
                                        }
                                    />
                                </section>

                                <section className="grid gap-4 rounded-2xl bg-card p-5 sm:p-6">
                                    <div>
                                        <h2 className="text-base font-semibold">
                                            Bahasa
                                        </h2>
                                        <p className="mt-0.5 text-sm text-muted-foreground">
                                            Pilih satu atau lebih. Setiap bahasa
                                            dibuatkan ringkasannya sendiri dalam
                                            bahasa itu.
                                        </p>
                                    </div>
                                    <div
                                        className="grid gap-3 sm:grid-cols-3"
                                        role="group"
                                        aria-label="Pilih bahasa ringkasan"
                                    >
                                        {locales.map((locale) => {
                                            const isSelected =
                                                selectedLocales.includes(
                                                    locale.value,
                                                );

                                            return (
                                                <FieldLabel
                                                    key={locale.value}
                                                    htmlFor={`locale-${locale.value}`}
                                                    className={cn(
                                                        'w-full rounded-2xl! border-2 bg-background transition',
                                                        isSelected
                                                            ? 'border-primary bg-accent/50'
                                                            : 'border-transparent hover:border-border',
                                                    )}
                                                >
                                                    <Field className="relative items-center gap-2 text-center">
                                                        <Checkbox
                                                            id={`locale-${locale.value}`}
                                                            name="locales[]"
                                                            value={locale.value}
                                                            checked={isSelected}
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                setSelectedLocales(
                                                                    (
                                                                        current,
                                                                    ) =>
                                                                        checked
                                                                            ? [
                                                                                  ...current,
                                                                                  locale.value,
                                                                              ]
                                                                            : current.filter(
                                                                                  (
                                                                                      value,
                                                                                  ) =>
                                                                                      value !==
                                                                                      locale.value,
                                                                              ),
                                                                )
                                                            }
                                                            className="absolute top-3 right-3 w-4!"
                                                        />
                                                        <LocaleFlag
                                                            locale={
                                                                locale.value
                                                            }
                                                            className="h-9 w-13! rounded-md"
                                                        />
                                                        <FieldTitle className="justify-center font-semibold">
                                                            {locale.label}
                                                        </FieldTitle>
                                                        <FieldDescription className="line-clamp-2 text-xs">
                                                            {locale.title ??
                                                                'Judul asli dipakai dulu'}
                                                        </FieldDescription>
                                                    </Field>
                                                </FieldLabel>
                                            );
                                        })}
                                    </div>
                                    <InputError
                                        message={
                                            errors.locales ??
                                            Object.entries(errors).find(
                                                ([key]) =>
                                                    key.startsWith('locales.'),
                                            )?.[1]
                                        }
                                    />
                                </section>

                                <section className="grid gap-4 rounded-2xl bg-card p-5 sm:p-6">
                                    <h2 className="text-base font-semibold">
                                        Cara membuat
                                    </h2>
                                    <input
                                        type="hidden"
                                        name="method"
                                        value={method}
                                    />
                                    <RadioGroup
                                        value={method}
                                        onValueChange={(value) =>
                                            setMethod(value as Method)
                                        }
                                        aria-label="Cara membuat ringkasan"
                                        className="md:grid-cols-2"
                                    >
                                        <ChoiceCard
                                            value="ai"
                                            isSelected={method === 'ai'}
                                            isDisabled={!aiReady}
                                            icon={Sparkles}
                                            title="Tulis dengan AI"
                                            description="AI menulis draf setiap durasi dan bahasa. Kamu tinggal meninjau sebelum terbit."
                                        />
                                        <ChoiceCard
                                            value="manual"
                                            isSelected={method === 'manual'}
                                            icon={PenLine}
                                            title="Tulis manual"
                                            description="Durasi dibuat, lalu editor ringkasan pertama langsung terbuka."
                                        />
                                    </RadioGroup>
                                    {!aiReady && (
                                        <p className="text-xs text-muted-foreground">
                                            Isi OPENAI_API_KEY di file .env
                                            untuk memakai AI.
                                        </p>
                                    )}
                                    <InputError message={errors.method} />

                                    {method === 'ai' && (
                                        <div className="grid gap-4 rounded-xl bg-background p-4">
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <SelectField
                                                    name="chapter_count"
                                                    label="Jumlah bab"
                                                    value={chapterCount}
                                                    onValueChange={
                                                        setChapterCount
                                                    }
                                                    options={chapterOptions}
                                                    emptyLabel="Otomatis sesuai durasi"
                                                    error={errors.chapter_count}
                                                    hint={
                                                        chapterCount === ''
                                                            ? `Otomatis: ${chaptersPerDuration}.`
                                                            : isChapterCountLimited
                                                              ? `Durasi pendek dibatasi agar tiap bab minimal ${chapterLimits.min_words} kata: ${chaptersPerDuration}.`
                                                              : 'Dipakai untuk semua durasi yang dipilih.'
                                                    }
                                                />
                                                <SelectField
                                                    name="style"
                                                    label="Gaya bahasa"
                                                    value={style}
                                                    onValueChange={setStyle}
                                                    options={writingStyles}
                                                    placeholder="Pilih gaya"
                                                    required
                                                    error={errors.style}
                                                />
                                            </div>
                                            <Field
                                                data-invalid={Boolean(
                                                    errors.notes,
                                                )}
                                                className="gap-1.5"
                                            >
                                                <FieldLabel htmlFor="setup-notes">
                                                    Catatan untuk AI (opsional)
                                                </FieldLabel>
                                                <Textarea
                                                    id="setup-notes"
                                                    name="notes"
                                                    rows={4}
                                                    maxLength={20000}
                                                    placeholder="Poin penting, kerangka bab, atau kutipan sumber yang boleh dipakai"
                                                    aria-invalid={Boolean(
                                                        errors.notes,
                                                    )}
                                                    className="bg-card"
                                                />
                                                <FieldDescription className="text-xs">
                                                    AI juga memakai judul,
                                                    ringkasan singkat, poin
                                                    belajar, dan target pembaca
                                                    yang kamu isi di langkah
                                                    Konten.
                                                </FieldDescription>
                                                <InputError
                                                    message={errors.notes}
                                                />
                                            </Field>

                                            <input
                                                type="hidden"
                                                name="auto_voice"
                                                value={
                                                    autoVoice && voiceReady
                                                        ? '1'
                                                        : '0'
                                                }
                                            />
                                            <FieldLabel
                                                htmlFor="setup-auto-voice"
                                                className="w-full rounded-xl bg-card [&>*]:data-[slot=field]:p-3.5"
                                            >
                                                <Field
                                                    orientation="horizontal"
                                                    data-disabled={!voiceReady}
                                                >
                                                    <Checkbox
                                                        id="setup-auto-voice"
                                                        checked={
                                                            autoVoice &&
                                                            voiceReady
                                                        }
                                                        disabled={!voiceReady}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            setAutoVoice(
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                    <FieldContent className="gap-0.5">
                                                        <FieldTitle>
                                                            <AudioLines
                                                                className="size-4"
                                                                aria-hidden
                                                            />
                                                            Buat voice otomatis
                                                            setelah teks jadi
                                                        </FieldTitle>
                                                        <FieldDescription className="text-xs">
                                                            {voiceReady
                                                                ? 'Voice AI dibuat dari teks draf. Kalau teks diubah nanti, voice ditandai perlu dibuat ulang.'
                                                                : 'Isi OPENAI_API_KEY di file .env untuk memakai voice.'}
                                                        </FieldDescription>
                                                    </FieldContent>
                                                </Field>
                                            </FieldLabel>
                                        </div>
                                    )}
                                </section>
                            </div>

                            <aside className="grid min-w-0 gap-4 rounded-2xl bg-card p-5 lg:sticky lg:top-4">
                                <div className="flex items-center gap-3">
                                    <span className="flex h-16 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background shadow-sm">
                                        {book.cover_url ? (
                                            <img
                                                src={book.cover_url}
                                                alt=""
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <BookOpen
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                        )}
                                    </span>
                                    <span className="min-w-0">
                                        <span className="line-clamp-2 font-semibold">
                                            {book.title}
                                        </span>
                                        <span className="block truncate text-xs text-muted-foreground">
                                            {book.author}
                                        </span>
                                    </span>
                                </div>
                                <p className="rounded-xl bg-background p-3.5 text-sm">
                                    <span className="font-semibold">
                                        {summaryCount}
                                    </span>{' '}
                                    ringkasan akan dibuat: {durations.length}{' '}
                                    durasi × {selectedLocales.length} bahasa.
                                    {method === 'ai' &&
                                        ' Ringkasan yang sudah punya teks dilewati.'}
                                </p>
                                <Button
                                    type="submit"
                                    disabled={processing || summaryCount === 0}
                                    className="h-11 w-full rounded-full font-semibold shadow-none"
                                >
                                    {processing ? (
                                        <Spinner />
                                    ) : method === 'ai' ? (
                                        <Sparkles />
                                    ) : (
                                        <ArrowRight />
                                    )}
                                    {method === 'ai'
                                        ? 'Mulai tulis dengan AI'
                                        : 'Buat & mulai menulis'}
                                </Button>
                                <Button
                                    asChild
                                    variant="ghost"
                                    className="w-full"
                                >
                                    <Link href={editBook(book.id)}>
                                        Lewati, atur nanti
                                    </Link>
                                </Button>
                            </aside>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
