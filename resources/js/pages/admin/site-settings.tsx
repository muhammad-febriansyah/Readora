import { Form, Head, Link } from '@inertiajs/react';
import {
    BookText,
    Globe,
    ImageIcon,
    Mail,
    Save,
    Search,
    Share2,
    Smartphone,
    type LucideIcon,
} from 'lucide-react';
import { useState } from 'react';
import {
    edit,
    update,
} from '@/actions/App/Http/Controllers/Admin/SiteSettingController';
import {
    CheckboxField,
    ImageField,
    SelectField,
    TextareaField,
    TextField,
} from '@/components/admin/setting-fields';
import { FormLabel } from '@/components/form-label';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import { SETUP_STATE_TONES } from '@/lib/badge-tones';
import type {
    AppsSettings,
    ContactSettings,
    AiSettings,
    ContentLocale,
    ContentSettings,
    GeneralSettings,
    SeoSettings,
    SettingGroupKey,
    SiteBranding,
    SiteSettingsPageProps,
    SocialSettings,
} from '@/types';

type FormErrors = Record<string, string | undefined>;

const GROUPS: {
    key: SettingGroupKey;
    label: string;
    description: string;
    icon: LucideIcon;
}[] = [
    {
        key: 'general',
        label: 'Umum',
        description: 'Identitas situs',
        icon: Globe,
    },
    {
        key: 'contact',
        label: 'Kontak',
        description:
            'Email dan WhatsApp yang dipakai pembaca untuk menghubungi tim',
        icon: Mail,
    },
    {
        key: 'apps',
        label: 'Aplikasi',
        description: 'Link Google Play dan App Store',
        icon: Smartphone,
    },
    {
        key: 'branding',
        label: 'Logo & Favicon',
        description: 'Logo dan ikon situs',
        icon: ImageIcon,
    },
    {
        key: 'seo',
        label: 'SEO',
        description: 'Tampilan di mesin pencari dan saat dibagikan',
        icon: Search,
    },
    {
        key: 'social',
        label: 'Sosial Media',
        description: 'Tautan akun resmi',
        icon: Share2,
    },
    {
        key: 'content',
        label: 'Konten',
        description: 'Bahasa dan durasi ringkasan',
        icon: BookText,
    },
];

const LOCALES: { value: ContentLocale; label: string }[] = [
    { value: 'id', label: 'Indonesia' },
    { value: 'en', label: 'English' },
    { value: 'ms', label: 'Melayu' },
];

const OPENAI_VOICES = [
    'marin',
    'cedar',
    'alloy',
    'ash',
    'ballad',
    'coral',
    'echo',
    'sage',
    'shimmer',
    'verse',
];

/**
 * Lists the OpenAI voices, keeping a saved voice that is no longer in the list selectable.
 */
function voiceOptions(
    currentVoice: string,
): { value: string; label: string }[] {
    const voices =
        currentVoice !== '' && !OPENAI_VOICES.includes(currentVoice)
            ? [currentVoice, ...OPENAI_VOICES]
            : OPENAI_VOICES;

    return voices.map((voice) => ({ value: voice, label: voice }));
}

function GeneralFields({
    settings,
    errors,
}: {
    settings: GeneralSettings;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-5 md:grid-cols-2">
            <TextField
                name="site_name"
                label="Nama situs"
                value={settings.site_name}
                error={errors.site_name}
                required
                maxLength={80}
                placeholder="Readora"
            />
            <TextField
                name="tagline"
                label="Tagline"
                value={settings.tagline}
                error={errors.tagline}
                maxLength={120}
                placeholder="Ringkasan buku terbaik dunia"
            />
            <div className="md:col-span-2">
                <TextareaField
                    name="description"
                    label="Deskripsi"
                    value={settings.description}
                    error={errors.description}
                    maxLength={500}
                    placeholder="Jelaskan singkat tentang situs kamu"
                />
            </div>
            <TextField
                name="contact_phone"
                type="tel"
                label="Telepon kontak"
                value={settings.contact_phone}
                error={errors.contact_phone}
                placeholder="+62 812 3456 7890"
            />
            <div className="md:col-span-2">
                <TextField
                    name="address"
                    label="Alamat"
                    value={settings.address}
                    error={errors.address}
                    maxLength={255}
                    placeholder="Jl. Contoh No. 1, Jakarta"
                />
            </div>
            <div className="md:col-span-2">
                <TextField
                    name="footer_text"
                    label="Teks footer"
                    value={settings.footer_text}
                    error={errors.footer_text}
                    maxLength={160}
                    placeholder="© 2026 Readora. Hak cipta dilindungi."
                />
            </div>
        </div>
    );
}

function BrandingFields({
    settings,
    errors,
}: {
    settings: SiteBranding;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-5 md:grid-cols-2">
            <ImageField
                key={`logo-${settings.logo_url}`}
                name="logo"
                label="Logo"
                currentUrl={settings.logo_url}
                accept=".png,.jpg,.jpeg,.webp"
                error={errors.logo}
                hint="PNG, JPG, atau WebP. Maksimal 2 MB."
            />
            <ImageField
                key={`favicon-${settings.favicon_url}`}
                name="favicon"
                label="Favicon"
                currentUrl={settings.favicon_url}
                accept=".ico,.png"
                error={errors.favicon}
                hint="ICO atau PNG persegi, disarankan 512 x 512 px. Maksimal 512 KB."
            />
        </div>
    );
}

function SeoFields({
    settings,
    errors,
}: {
    settings: SeoSettings;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-5 md:grid-cols-2">
            <div className="md:col-span-2">
                <TextField
                    name="meta_title"
                    label="Judul meta"
                    value={settings.meta_title}
                    error={errors.meta_title}
                    maxLength={70}
                    placeholder="Readora - Ringkasan buku teks dan audio"
                    hint="Maksimal 70 karakter."
                />
            </div>
            <div className="md:col-span-2">
                <TextareaField
                    name="meta_description"
                    label="Deskripsi meta"
                    value={settings.meta_description}
                    error={errors.meta_description}
                    maxLength={160}
                    placeholder="Baca dan dengarkan inti buku terbaik dalam hitungan menit."
                    hint="Maksimal 160 karakter."
                />
            </div>
            <div className="md:col-span-2">
                <TextField
                    name="meta_keywords"
                    label="Kata kunci"
                    value={settings.meta_keywords}
                    error={errors.meta_keywords}
                    maxLength={255}
                    placeholder="ringkasan buku, belajar, audiobook"
                />
            </div>
            <div className="md:col-span-2">
                <ImageField
                    key={`og-${settings.og_image_url}`}
                    name="og_image"
                    label="Gambar saat dibagikan"
                    currentUrl={settings.og_image_url}
                    accept=".png,.jpg,.jpeg,.webp"
                    error={errors.og_image}
                    hint="Disarankan 1200 x 630 px. Maksimal 2 MB."
                    previewClassName="h-24 w-44"
                />
            </div>
            <TextField
                name="google_analytics_id"
                label="ID Google Analytics"
                value={settings.google_analytics_id}
                error={errors.google_analytics_id}
                placeholder="G-XXXXXXXXXX"
            />
            <TextField
                name="google_site_verification"
                label="Kode verifikasi Google"
                value={settings.google_site_verification}
                error={errors.google_site_verification}
                placeholder="Kode dari Google Search Console"
            />
            <div className="md:col-span-2">
                <CheckboxField
                    name="allow_indexing"
                    label="Izinkan mesin pencari mengindeks situs"
                    description="Matikan saat situs masih tahap pengembangan."
                    checked={settings.allow_indexing}
                />
            </div>
        </div>
    );
}

function ContactFields({
    settings,
    errors,
}: {
    settings: ContactSettings;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-5 md:grid-cols-2">
            <TextField
                name="email"
                type="email"
                label="Email kontak"
                value={settings.email}
                error={errors.email}
                placeholder="halo@readora.id"
                hint="Tampil di footer website dan tombol kontak."
            />
            <TextField
                name="whatsapp"
                type="tel"
                label="Nomor WhatsApp"
                value={settings.whatsapp}
                error={errors.whatsapp}
                placeholder="6281234567890"
                hint="Nomor dengan kode negara, tanpa spasi."
            />
        </div>
    );
}

function AppsFields({
    settings,
    errors,
}: {
    settings: AppsSettings;
    errors: FormErrors;
}) {
    return (
        <div className="grid gap-5 md:grid-cols-2">
            <TextField
                name="google_play_url"
                type="url"
                label="Link Google Play"
                value={settings.google_play_url}
                error={errors.google_play_url}
                placeholder="https://play.google.com/store/apps/details?id=id.readora.app"
                hint="Kosongkan selama aplikasi belum rilis; website menampilkan Segera hadir."
            />
            <TextField
                name="app_store_url"
                type="url"
                label="Link App Store"
                value={settings.app_store_url}
                error={errors.app_store_url}
                placeholder="https://apps.apple.com/id/app/readora/id0000000000"
                hint="Kosongkan selama aplikasi belum rilis; website menampilkan Segera hadir."
            />
        </div>
    );
}

function SocialFields({
    settings,
    errors,
}: {
    settings: SocialSettings;
    errors: FormErrors;
}) {
    const links: {
        name: keyof SocialSettings;
        label: string;
        placeholder: string;
    }[] = [
        {
            name: 'instagram',
            label: 'Instagram',
            placeholder: 'https://instagram.com/akun',
        },
        {
            name: 'tiktok',
            label: 'TikTok',
            placeholder: 'https://tiktok.com/@akun',
        },
        {
            name: 'youtube',
            label: 'YouTube',
            placeholder: 'https://youtube.com/@akun',
        },
        {
            name: 'facebook',
            label: 'Facebook',
            placeholder: 'https://facebook.com/akun',
        },
        { name: 'x', label: 'X', placeholder: 'https://x.com/akun' },
        {
            name: 'linkedin',
            label: 'LinkedIn',
            placeholder: 'https://linkedin.com/company/akun',
        },
        {
            name: 'telegram',
            label: 'Telegram',
            placeholder: 'https://t.me/akun',
        },
    ];

    return (
        <div className="grid gap-5 md:grid-cols-2">
            {links.map((link) => (
                <TextField
                    key={link.name}
                    name={link.name}
                    type="url"
                    label={link.label}
                    value={settings[link.name]}
                    error={errors[link.name]}
                    placeholder={link.placeholder}
                />
            ))}
        </div>
    );
}

const WRITING_STYLE_OPTIONS = [
    { value: 'casual', label: 'Santai (pakai "kamu")' },
    { value: 'semi_formal', label: 'Semi-formal' },
    { value: 'formal', label: 'Formal (pakai "Anda")' },
    { value: 'storytelling', label: 'Bercerita' },
    { value: 'inspirational', label: 'Inspiratif' },
];

function AiFields({
    settings,
    errors,
}: {
    settings: AiSettings;
    errors: FormErrors;
}) {
    const [writingStyle, setWritingStyle] = useState<string>(
        settings.writing_style ?? 'casual',
    );
    const [voiceId, setVoiceId] = useState(settings.voice_id);
    const [voiceEn, setVoiceEn] = useState(settings.voice_en);
    const [voiceMs, setVoiceMs] = useState(settings.voice_ms);

    return (
        <div className="grid gap-5 md:grid-cols-2">
            <div className="md:col-span-2">
                <CheckboxField
                    name="voice_enabled"
                    label="Aktifkan pembuatan voice AI"
                    description="Membutuhkan OPENAI_API_KEY di .env."
                    checked={settings.voice_enabled}
                />
            </div>

            <div className="md:col-span-2">
                <div
                    role="status"
                    className="grid gap-1 rounded-xl bg-background p-3.5"
                >
                    <div className="flex items-center justify-between gap-2">
                        <p className="text-sm font-medium">API key OpenAI</p>
                        <Badge
                            variant={
                                SETUP_STATE_TONES[
                                    settings.has_openai_api_key
                                        ? 'ready'
                                        : 'missing'
                                ]
                            }
                            className="rounded-full"
                        >
                            {settings.has_openai_api_key
                                ? `Terpasang, berakhiran ${settings.openai_api_key_hint ?? '****'}`
                                : 'Belum diisi'}
                        </Badge>
                    </div>
                    <p className="text-xs leading-relaxed text-muted-foreground">
                        Dibaca dari{' '}
                        <code className="rounded bg-muted px-1">
                            OPENAI_API_KEY
                        </code>{' '}
                        di file{' '}
                        <code className="rounded bg-muted px-1">.env</code>{' '}
                        server, tidak disimpan di database.
                    </p>
                </div>
                <InputError message={errors.openai_api_key} className="mt-2" />
            </div>

            <TextField
                name="openai_organization"
                label="ID organisasi (opsional)"
                value={settings.openai_organization}
                error={errors.openai_organization}
                placeholder="org-..."
            />
            <TextField
                name="openai_project"
                label="ID project (opsional)"
                value={settings.openai_project}
                error={errors.openai_project}
                placeholder="proj_..."
            />

            <div className="md:col-span-2">
                <TextField
                    name="tts_model"
                    label="Model voice"
                    value={settings.tts_model}
                    error={errors.tts_model}
                    required
                    placeholder="gpt-realtime-2.1-mini"
                    hint="tts-1, tts-1-hd, dan gpt-4o-mini-tts dihentikan OpenAI pada 6 Januari 2027."
                />
            </div>

            <div className="grid gap-5 md:col-span-2 md:grid-cols-3">
                <SelectField
                    name="voice_id"
                    label="Voice Indonesia"
                    value={voiceId}
                    onValueChange={setVoiceId}
                    options={voiceOptions(voiceId)}
                    error={errors.voice_id}
                    required
                    placeholder="Pilih voice"
                />
                <SelectField
                    name="voice_en"
                    label="Voice English"
                    value={voiceEn}
                    onValueChange={setVoiceEn}
                    options={voiceOptions(voiceEn)}
                    error={errors.voice_en}
                    required
                    placeholder="Pilih voice"
                />
                <SelectField
                    name="voice_ms"
                    label="Voice Melayu"
                    value={voiceMs}
                    onValueChange={setVoiceMs}
                    options={voiceOptions(voiceMs)}
                    error={errors.voice_ms}
                    required
                    placeholder="Pilih voice"
                />
            </div>

            <div className="md:col-span-2">
                <TextareaField
                    name="voice_instructions"
                    label="Instruksi gaya bicara"
                    value={settings.voice_instructions}
                    error={errors.voice_instructions}
                    maxLength={1000}
                    placeholder="Bicara hangat, jelas, dan santai seperti teman yang sedang menceritakan isi buku."
                />
            </div>

            <div className="md:col-span-2">
                <CheckboxField
                    name="assistant_enabled"
                    label="Aktifkan asisten Libbi"
                    description="Member bisa bertanya ke AI. Setiap pesan memakai kuota OpenAI."
                    checked={settings.assistant_enabled}
                />
            </div>

            <TextField
                name="text_model"
                label="Model teks"
                value={settings.text_model}
                error={errors.text_model}
                required
                placeholder="gpt-6-luna"
                hint="Dipakai Libbi dan Deep Dive. Model harus mendukung Responses API dan reasoning."
            />
            <TextField
                name="assistant_daily_limit"
                type="number"
                min={1}
                max={200}
                label="Kuota Libbi per member per hari"
                value={settings.assistant_daily_limit}
                error={errors.assistant_daily_limit}
                required
                placeholder="20"
            />

            <div className="grid gap-1 border-t border-border pt-5 md:col-span-2">
                <h3 className="text-sm font-semibold">
                    Penulisan ringkasan dengan AI
                </h3>
                <p className="text-xs text-muted-foreground">
                    Dipakai saat AI menulis draf ringkasan. Gaya bisa diganti
                    per pembuatan.
                </p>
            </div>
            <SelectField
                name="writing_style"
                label="Gaya bahasa default"
                value={writingStyle}
                onValueChange={setWritingStyle}
                options={WRITING_STYLE_OPTIONS}
                placeholder="Pilih gaya"
                required
                error={errors.writing_style}
            />
            <div className="md:col-span-2">
                <TextareaField
                    name="writing_guidelines"
                    label="Panduan gaya rumah"
                    value={settings.writing_guidelines}
                    error={errors.writing_guidelines}
                    maxLength={3000}
                    rows={5}
                    placeholder={
                        'Contoh:\n- Buka tiap bab dengan pertanyaan atau situasi sehari-hari.\n- Tutup ringkasan dengan 1 langkah yang bisa langsung dicoba.\n- Hindari istilah asing kalau ada padanan Indonesia.'
                    }
                    hint="Aturan tambahan untuk semua ringkasan buatan AI. Kosongkan kalau belum perlu."
                />
            </div>
        </div>
    );
}

function ContentFields({
    settings,
    errors,
}: {
    settings: ContentSettings;
    errors: FormErrors;
}) {
    const [defaultLocale, setDefaultLocale] = useState<string>(
        settings.default_locale,
    );
    const languageError =
        errors.languages ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('languages.'),
        )?.[1];

    return (
        <div className="grid gap-5 md:grid-cols-2">
            <div className="grid gap-2 md:col-span-2">
                <FormLabel required>Bahasa aktif</FormLabel>
                <div className="grid gap-3 sm:grid-cols-3">
                    {LOCALES.map((locale) => (
                        <CheckboxField
                            key={locale.value}
                            id={`language-${locale.value}`}
                            name="languages[]"
                            value={locale.value}
                            label={locale.label}
                            checked={settings.languages.includes(locale.value)}
                        />
                    ))}
                </div>
                <InputError message={languageError} />
            </div>

            <SelectField
                name="default_locale"
                label="Bahasa utama"
                value={defaultLocale}
                onValueChange={setDefaultLocale}
                options={LOCALES}
                placeholder="Pilih bahasa utama"
                required
                error={errors.default_locale}
            />

            <TextField
                name="words_per_minute"
                type="number"
                min={80}
                max={250}
                label="Kata per menit"
                value={settings.words_per_minute}
                error={errors.words_per_minute}
                required
                placeholder="150"
                hint="Panduan panjang teks untuk tiap durasi."
            />

            <div className="md:col-span-2">
                <TextField
                    name="summary_durations"
                    label="Pilihan durasi ringkasan (menit)"
                    value={settings.summary_durations}
                    error={errors.summary_durations}
                    required
                    placeholder="3, 5, 10"
                    hint="Pisahkan dengan koma, maksimal 10 pilihan."
                />
            </div>
        </div>
    );
}

function GroupFields({
    page,
    errors,
}: {
    page: SiteSettingsPageProps;
    errors: FormErrors;
}) {
    switch (page.group) {
        case 'general':
            return <GeneralFields settings={page.settings} errors={errors} />;
        case 'contact':
            return <ContactFields settings={page.settings} errors={errors} />;
        case 'apps':
            return <AppsFields settings={page.settings} errors={errors} />;
        case 'branding':
            return <BrandingFields settings={page.settings} errors={errors} />;
        case 'seo':
            return <SeoFields settings={page.settings} errors={errors} />;
        case 'social':
            return <SocialFields settings={page.settings} errors={errors} />;
        case 'ai':
            return <AiFields settings={page.settings} errors={errors} />;
        case 'content':
            return <ContentFields settings={page.settings} errors={errors} />;
    }
}

export default function SiteSettings(page: SiteSettingsPageProps) {
    const activeGroup =
        GROUPS.find((group) => group.key === page.group) ?? GROUPS[0];

    return (
        <>
            <Head title="Pengaturan Situs" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Pengaturan Situs"
                    description="Kelola identitas, SEO, sosial media, dan konten"
                    breadcrumbs={[
                        { title: 'Pengaturan Situs', href: edit('general') },
                        {
                            title: activeGroup.label,
                            href: edit(activeGroup.key),
                        },
                    ]}
                />

                <div className="grid min-w-0 items-start gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
                    <nav
                        aria-label="Grup pengaturan"
                        className="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0"
                    >
                        <ul className="flex gap-2 lg:flex-col lg:gap-1">
                            {GROUPS.map((group) => {
                                const isActive = group.key === page.group;

                                return (
                                    <li key={group.key} className="shrink-0">
                                        <Button
                                            asChild
                                            variant={
                                                isActive ? 'default' : 'ghost'
                                            }
                                            className={cn(
                                                'h-10 w-full justify-start gap-2.5 rounded-xl px-3.5 shadow-none',
                                                !isActive &&
                                                    'bg-card text-muted-foreground lg:bg-transparent',
                                            )}
                                        >
                                            <Link
                                                href={edit(group.key)}
                                                preserveScroll
                                                aria-current={
                                                    isActive
                                                        ? 'page'
                                                        : undefined
                                                }
                                            >
                                                <group.icon aria-hidden="true" />
                                                {group.label}
                                            </Link>
                                        </Button>
                                    </li>
                                );
                            })}
                        </ul>
                    </nav>

                    <section
                        className={cn(
                            'min-w-0 rounded-2xl bg-card p-5 sm:p-6',
                            ADMIN_FIELD_STYLES,
                        )}
                    >
                        <div className="mb-6">
                            <h2 className="text-lg font-semibold tracking-tight">
                                {activeGroup.label}
                            </h2>
                            <p className="mt-0.5 text-sm text-muted-foreground">
                                {activeGroup.description}
                            </p>
                        </div>

                        <Form
                            key={page.group}
                            {...update.form(page.group)}
                            options={{ preserveScroll: true }}
                            className="flex flex-col gap-6"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <GroupFields page={page} errors={errors} />

                                    <div className="flex justify-end">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                            className="h-11 rounded-full px-6 font-semibold shadow-none"
                                            data-test="save-settings-button"
                                        >
                                            {processing ? (
                                                <Spinner />
                                            ) : (
                                                <Save />
                                            )}
                                            Simpan
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </section>
                </div>
            </div>
        </>
    );
}
