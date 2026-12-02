import { Head, Link } from '@inertiajs/react';
import {
    Bell,
    BookOpen,
    Brain,
    Check,
    Briefcase,
    Clock,
    Coins,
    Download,
    FlaskConical,
    GraduationCap,
    HeartPulse,
    Infinity as InfinityIcon,
    Landmark,
    Leaf,
    Library,
    Lock,
    MessageSquare,
    Pause,
    Plus,
    RefreshCwOff,
    ShieldCheck,
    SkipBack,
    SkipForward,
    Sparkles,
    UserRound,
    Users,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { CSSProperties, ReactNode } from 'react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { LocaleFlag } from '@/components/locale-flag';
import { PlanPicker } from '@/components/marketing/plan-picker';
import { PriceComparison } from '@/components/marketing/price-comparison';
import { PostCard } from '@/components/marketing/post-card';
import { Reveal } from '@/components/marketing/reveal';
import { SampleSummarySection } from '@/components/marketing/sample-summary';
import { FloatingActions } from '@/components/marketing/floating-actions';
import { SiteFooter } from '@/components/marketing/site-footer';
import { SiteHeader, siteNavLinks } from '@/components/marketing/site-header';
import { StoreBadges } from '@/components/marketing/store-badges';
import { useSmoothAnchors } from '@/hooks/use-smooth-anchors';
import { cn } from '@/lib/utils';
import blog from '@/routes/blog';
import type {
    LandingCategory,
    PublicAppScreenshot,
    PostCard as PostCardData,
    PriceComparison as PriceComparisonData,
    PublicFaq,
    PublicPlan,
    PublicTestimonial,
    SampleSummary,
    ShelfBook,
    StoreQrCodes,
} from '@/types';

type LandingProps = {
    shelf: ShelfBook[];
    durations: number[];
    wordsPerMinute: number;
    plans: PublicPlan[];
    comparison: PriceComparisonData | null;
    testimonials: PublicTestimonial[];
    faqs: PublicFaq[];
    posts: PostCardData[];
    categories: LandingCategory[];
    screenshots: PublicAppScreenshot[];
    sample: SampleSummary | null;
    affiliateCommission: number;
    storeQrCodes: StoreQrCodes;
};

/** Heights of the audio bars, in percent, so the waveform looks the same on every render. */
const BAR_HEIGHTS = [
    30, 55, 80, 45, 95, 60, 35, 70, 100, 50, 75, 40, 85, 65, 30, 90, 55, 70, 40,
    80, 60, 95, 45, 35,
];
const LINE_WIDTHS = [
    '92%',
    '78%',
    '86%',
    '64%',
    '90%',
    '72%',
    '83%',
    '58%',
    '88%',
];
const WEEK = [
    { day: 'Sen', read: true },
    { day: 'Sel', read: true },
    { day: 'Rab', read: true },
    { day: 'Kam', read: false },
    { day: 'Jum', read: true },
    { day: 'Sab', read: true },
    { day: 'Min', read: false },
];
const LANGUAGES = [
    { code: 'id', label: 'Indonesia' },
    { code: 'en', label: 'English' },
    { code: 'ms', label: 'Melayu' },
];
const STEPS = [
    {
        title: 'Pilih buku',
        body: 'Cari berdasarkan judul, penulis, atau kategori yang sedang kamu butuhkan.',
    },
    {
        title: 'Baca atau dengarkan',
        body: 'Pilih durasi ringkasan, lalu lanjutkan di bab yang sama kapan saja.',
    },
    {
        title: 'Simpan dan ulangi',
        body: 'Sorot kalimat, buat flashcard, dan tanya Libbi saat ada yang belum jelas.',
    },
];
const HEADLINE = ['Inti', 'buku', 'terbaik,', 'cukup', 'sambil'];
const ROTATING_WORDS = ['membaca.', 'mendengar.', 'bertanya.'];
const wordNumber = new Intl.NumberFormat('id-ID');

export default function Landing({
    shelf,
    durations,
    wordsPerMinute,
    plans,
    comparison,
    testimonials,
    faqs,
    posts,
    categories,
    screenshots,
    sample,
    affiliateCommission,
    storeQrCodes,
}: LandingProps) {
    useSmoothAnchors();
    const minuteOptions = durations.length > 0 ? durations : [3, 5, 10];
    const nowPlaying = shelf[0] ?? null;
    const links = siteNavLinks({
        onLanding: true,
        hasPlans: plans.length > 0,
        hasFaqs: faqs.length > 0,
    });

    return (
        <>
            <Head title="Ringkasan buku dalam teks dan audio" />
            <div className="min-h-screen overflow-x-clip bg-[#f7f8fd] text-[#0e1b16]">
                <SiteHeader links={links} downloadHref="#unduh" />
                <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                    <Hero
                        minuteOptions={minuteOptions}
                        wordsPerMinute={wordsPerMinute}
                        nowPlaying={nowPlaying}
                    />
                </div>

                {shelf.length >= 6 && <Shelf books={shelf} />}

                <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                    {categories.length > 0 && (
                        <Categories categories={categories} />
                    )}
                    <ForWhom />
                    <Features
                        minuteOptions={minuteOptions}
                        wordsPerMinute={wordsPerMinute}
                    />
                    {screenshots.length > 0 && (
                        <AppPreview screenshots={screenshots} />
                    )}
                    <Steps />
                    {sample && (
                        <SampleSummarySection
                            sample={sample}
                            ctaHref="#unduh"
                        />
                    )}
                </div>

                {testimonials.length > 0 && (
                    <Testimonials testimonials={testimonials} />
                )}

                <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                    {plans.length > 0 && <Pricing plans={plans} />}
                    {comparison && (
                        <PriceComparison
                            comparison={comparison}
                            ctaHref="#unduh"
                        />
                    )}
                    {faqs.length > 0 && <Faqs faqs={faqs} />}
                    {posts.length > 0 && <LatestPosts posts={posts} />}
                    <AffiliateBand commission={affiliateCommission} />
                    <FinalCta qrCodes={storeQrCodes} />
                </div>
                <SiteFooter faqHref={faqs.length > 0 ? '#faq' : undefined} />
                <FloatingActions />
            </div>
        </>
    );
}

function SectionHead({
    kicker,
    title,
    children,
    className,
}: {
    kicker: string;
    title: string;
    children?: ReactNode;
    className?: string;
}) {
    return (
        <Reveal
            className={cn('mb-12 flex max-w-2xl flex-col gap-3.5', className)}
        >
            <span className="text-[13px] font-semibold tracking-[0.08em] text-primary uppercase">
                {kicker}
            </span>
            <h2 className="text-[32px] leading-[1.12] font-bold tracking-tight text-balance sm:text-[44px]">
                {title}
            </h2>
            {children && (
                <p className="text-base text-[#56665f] sm:text-lg">
                    {children}
                </p>
            )}
        </Reveal>
    );
}

function Waveform({ className }: { className?: string }) {
    return (
        <div
            aria-hidden="true"
            className={cn('flex h-[46px] items-center gap-[3px]', className)}
        >
            {BAR_HEIGHTS.map((height, index) => (
                <i
                    key={index}
                    className="mk-eq block w-1 rounded bg-primary"
                    style={{
                        height: `${height}%`,
                        animationDelay: `${(index * 0.07).toFixed(2)}s`,
                    }}
                />
            ))}
        </div>
    );
}

function Hero({
    minuteOptions,
    wordsPerMinute,
    nowPlaying,
}: {
    minuteOptions: number[];
    wordsPerMinute: number;
    nowPlaying: ShelfBook | null;
}) {
    const longest = Math.max(...minuteOptions);

    return (
        <section className="relative pt-12 pb-14 sm:pt-[72px]">
            <div
                aria-hidden="true"
                className="mk-dot-pattern pointer-events-none absolute inset-x-0 -top-32 bottom-0"
            />
            <div
                aria-hidden="true"
                className="mk-drift pointer-events-none absolute -top-52 -right-44 size-[760px] rounded-full bg-[radial-gradient(circle,rgba(1,96,64,0.22),rgba(245,165,36,0.12)_45%,transparent_68%)] blur-xl"
            />
            <div className="relative grid items-center gap-10 lg:grid-cols-[1.08fr_0.92fr] lg:gap-14">
                <div>
                    <span className="inline-flex items-center gap-2 rounded-full bg-white py-1.5 pr-3.5 pl-1.5 text-[13px] font-medium text-[#56665f]">
                        <b className="rounded-full bg-[#e6f2ed] px-2.5 py-0.5 text-xs font-semibold text-primary">
                            Baru
                        </b>
                        Tanya isi buku ke Libbi, asisten AI Readora
                    </span>
                    <h1 className="mt-5 text-[44px] leading-[1.04] font-bold tracking-[-0.035em] text-balance sm:text-[56px] lg:text-[68px]">
                        {HEADLINE.map((word, index) => (
                            <span key={word}>
                                <span
                                    className="mk-blur-in"
                                    style={{
                                        animationDelay: `${index * 0.08}s`,
                                    }}
                                >
                                    {word}
                                </span>{' '}
                            </span>
                        ))}
                        <RotatingWord words={ROTATING_WORDS} />
                    </h1>
                    <p className="mt-6 max-w-[520px] text-[17px] text-[#56665f] sm:text-[19px]">
                        Ringkasan buku dalam{' '}
                        {minuteOptions
                            .join(', ')
                            .replace(/, (\d+)$/, ', atau $1')}{' '}
                        menit. Baca teksnya, dengarkan narasinya, lalu simpan
                        gagasan yang ingin kamu ingat.
                    </p>
                    <div className="mt-8 flex flex-wrap gap-3">
                        <a
                            href="#unduh"
                            className="mk-shimmer inline-flex h-[52px] flex-1 items-center justify-center gap-2.5 rounded-full bg-primary px-7 text-[15px] font-semibold text-white transition-colors hover:bg-[#01402b] sm:flex-none"
                        >
                            <Download className="size-[18px]" />
                            Unduh gratis
                        </a>
                        <a
                            href="#harga"
                            className="inline-flex h-[52px] flex-1 items-center justify-center rounded-full bg-white px-7 text-[15px] font-semibold transition-colors hover:text-primary sm:flex-none"
                        >
                            Lihat paket member
                        </a>
                    </div>
                    <dl className="mt-10 flex flex-wrap gap-x-7 gap-y-4 border-t border-[#e3e8ee] pt-7">
                        <div>
                            <dt className="sr-only">Durasi</dt>
                            <dd className="text-[22px] leading-tight font-bold tabular-nums sm:text-[26px]">
                                {minuteOptions.join(' · ')}
                            </dd>
                            <dd className="text-sm text-[#56665f]">
                                pilihan durasi per buku
                            </dd>
                        </div>
                        <div>
                            <dt className="sr-only">Format</dt>
                            <dd className="text-[22px] leading-tight font-bold sm:text-[26px]">
                                Teks + audio
                            </dd>
                            <dd className="text-sm text-[#56665f]">
                                untuk setiap ringkasan
                            </dd>
                        </div>
                        <div>
                            <dt className="sr-only">Bahasa</dt>
                            <dd className="text-[22px] leading-tight font-bold sm:text-[26px]">
                                3 bahasa
                            </dd>
                            <dd className="text-sm text-[#56665f]">
                                Indonesia, English, Melayu
                            </dd>
                        </div>
                    </dl>
                </div>

                <div className="relative flex justify-center py-2.5">
                    <div
                        role="img"
                        aria-label={
                            nowPlaying
                                ? `Aplikasi Readora sedang memutar ringkasan ${nowPlaying.title}`
                                : 'Aplikasi Readora sedang memutar ringkasan audio'
                        }
                        className="mk-float relative h-[600px] w-[296px] rounded-[52px] bg-[#0e1b16] p-3 sm:h-[640px] sm:w-[316px]"
                    >
                        <div className="relative flex h-full flex-col gap-3.5 overflow-hidden rounded-[42px] bg-gradient-to-b from-[#e6f2ed] to-white to-[46%] px-[22px] pt-14 pb-[22px]">
                            <span className="absolute top-3 left-1/2 h-8 w-[108px] -translate-x-1/2 rounded-[20px] bg-[#0e1b16]" />
                            {nowPlaying ? (
                                <img
                                    src={nowPlaying.cover_url}
                                    alt=""
                                    className="h-[240px] w-[160px] self-center rounded-[14px] object-cover shadow-[0_24px_48px_-18px_rgba(1,64,43,0.5)] sm:h-[264px] sm:w-[176px]"
                                />
                            ) : (
                                <div className="mk-art-1 relative h-[240px] w-[160px] self-center rounded-[14px] sm:h-[264px] sm:w-[176px]" />
                            )}
                            <div className="text-center">
                                <b className="line-clamp-2 block text-[19px] leading-snug">
                                    {nowPlaying?.title ?? 'Ringkasan pilihan'}
                                </b>
                                <span className="text-[13px] text-[#56665f]">
                                    {nowPlaying?.author
                                        ? `${nowPlaying.author} · `
                                        : ''}
                                    ringkasan {longest} menit
                                </span>
                            </div>
                            <span className="self-center rounded-full bg-[#e6f2ed] px-3 py-1 text-xs font-semibold text-primary">
                                Bab 2
                            </span>
                            <Waveform className="justify-center" />
                            <div>
                                <div className="h-[5px] overflow-hidden rounded bg-[#dbe7e1]">
                                    <i className="block h-full w-[41%] rounded bg-primary" />
                                </div>
                                <div className="mt-1.5 flex justify-between text-xs text-[#56665f] tabular-nums">
                                    <span>
                                        {formatClock(longest * 60 * 0.41)}
                                    </span>
                                    <span>{formatClock(longest * 60)}</span>
                                </div>
                            </div>
                            <div
                                aria-hidden="true"
                                className="flex items-center justify-center gap-6"
                            >
                                <SkipBack className="size-6" />
                                <span className="flex size-[62px] items-center justify-center rounded-full bg-primary text-white">
                                    <Pause className="size-6 fill-current" />
                                </span>
                                <SkipForward className="size-6" />
                            </div>
                        </div>
                    </div>
                    <FloatingChip
                        className="top-[110px] left-0 sm:-left-1.5"
                        icon={<Clock className="size-[18px]" />}
                        title={`${longest} menit`}
                    >
                        ± {wordNumber.format(longest * wordsPerMinute)} kata
                    </FloatingChip>
                    <FloatingChip
                        className="top-[300px] right-0 sm:-right-3.5"
                        icon={<Bell className="size-[18px]" />}
                        title="Streak 12 hari"
                        delay={-2}
                    >
                        baca setiap pagi
                    </FloatingChip>
                    <FloatingChip
                        className="-bottom-10 left-0 hidden sm:flex"
                        icon={<MessageSquare className="size-[18px]" />}
                        title="Tanya Libbi"
                        delay={-4}
                    >
                        &ldquo;Apa inti bab 2?&rdquo;
                    </FloatingChip>
                </div>
            </div>
        </section>
    );
}

/**
 * Swaps the last word of the headline every few seconds. Visitors who ask for reduced motion keep the first word.
 */
function RotatingWord({ words }: { words: string[] }) {
    const [index, setIndex] = useState(0);

    useEffect(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const timer = window.setInterval(
            () => setIndex((current) => (current + 1) % words.length),
            3000,
        );

        return () => window.clearInterval(timer);
    }, [words.length]);

    return (
        <span className="text-primary">
            <span className="sr-only">{words[0]}</span>
            <span key={index} aria-hidden="true" className="mk-blur-in">
                {words[index]}
            </span>
        </span>
    );
}

function formatClock(seconds: number): string {
    const whole = Math.round(seconds);

    return `${String(Math.floor(whole / 60)).padStart(2, '0')}:${String(whole % 60).padStart(2, '0')}`;
}

function FloatingChip({
    className,
    icon,
    title,
    delay = 0,
    children,
}: {
    className?: string;
    icon: ReactNode;
    title: string;
    delay?: number;
    children: ReactNode;
}) {
    return (
        <div
            aria-hidden="true"
            className={cn(
                'mk-float absolute flex items-center gap-2.5 rounded-[18px] bg-white px-4 py-3 text-sm font-semibold shadow-[0_18px_40px_-22px_rgba(14,27,22,0.35)]',
                className,
            )}
            style={{ animationDelay: `${delay}s`, animationDuration: '6s' }}
        >
            <span className="flex size-9 flex-none items-center justify-center rounded-xl bg-[#e6f2ed] text-primary">
                {icon}
            </span>
            <span>
                {title}
                <small className="block text-xs font-medium text-[#56665f]">
                    {children}
                </small>
            </span>
        </div>
    );
}

function Shelf({ books }: { books: ShelfBook[] }) {
    const half = Math.floor(books.length / 2);
    const rows = [books, books.slice(half).concat(books.slice(0, half))];

    return (
        <section
            aria-label="Contoh buku di Readora"
            className="mk-pause-on-hover py-10 pb-6"
        >
            <p className="mb-6 text-center text-sm text-[#56665f]">
                Pilih dari rak yang terus bertambah setiap minggu
            </p>
            <div className="mk-fade-edges flex flex-col gap-[18px]">
                {rows.map((row, rowIndex) => (
                    <div
                        key={rowIndex}
                        className={cn(
                            'mk-marquee gap-[18px]',
                            rowIndex === 1 && 'mk-marquee-reverse',
                        )}
                        style={
                            {
                                '--mk-duration': rowIndex === 1 ? '54s' : '46s',
                            } as CSSProperties
                        }
                    >
                        {[...row, ...row].map((book, index) => (
                            <img
                                key={`${book.cover_url}-${index}`}
                                src={book.cover_url}
                                alt={index < row.length ? book.title : ''}
                                aria-hidden={index >= row.length}
                                loading="lazy"
                                className="h-[156px] w-[104px] flex-none rounded-xl object-cover transition-transform duration-300 hover:-translate-y-1.5 hover:-rotate-[1.5deg] sm:h-[198px] sm:w-[132px]"
                            />
                        ))}
                    </div>
                ))}
            </div>
        </section>
    );
}

function BentoCard({
    className,
    style,
    children,
}: {
    className?: string;
    style?: CSSProperties;
    children: ReactNode;
}) {
    return (
        <Reveal
            className={cn(
                'relative flex flex-col gap-3 overflow-hidden rounded-3xl bg-white p-7 transition-shadow hover:shadow-[inset_0_0_0_2px_#016040] sm:p-[30px]',
                className,
            )}
            style={style}
        >
            {children}
        </Reveal>
    );
}

/**
 * An icon for a category name, matched on keywords so new categories still get one.
 */
function categoryIcon(name: string): LucideIcon {
    const lower = name.toLowerCase();
    const icons: [string, LucideIcon][] = [
        ['finance', Wallet],
        ['money', Coins],
        ['career', Briefcase],
        ['business', Briefcase],
        ['mindset', Brain],
        ['meditation', Leaf],
        ['health', HeartPulse],
        ['relationship', Users],
        ['family', Users],
        ['science', FlaskConical],
        ['technology', FlaskConical],
        ['biography', UserRound],
        ['memoir', UserRound],
        ['inspiration', Sparkles],
        ['culture', Landmark],
        ['classic', Library],
    ];

    return icons.find(([keyword]) => lower.includes(keyword))?.[1] ?? BookOpen;
}

function Categories({ categories }: { categories: LandingCategory[] }) {
    return (
        <section className="pt-14 sm:pt-20">
            <SectionHead kicker="Kategori" title="Jelajahi rak sesuai minatmu">
                Dari karier dan keuangan sampai kesehatan dan fiksi, pilih topik
                yang sedang kamu butuhkan.
            </SectionHead>
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {categories.map((category, index) => {
                    const Icon = categoryIcon(category.name);

                    return (
                        <Reveal
                            key={category.name}
                            delay={(index % 4) * 0.05}
                            className="flex items-center gap-3 rounded-2xl bg-white p-4 transition-shadow hover:shadow-[inset_0_0_0_2px_#016040]"
                        >
                            <span className="flex size-11 flex-none items-center justify-center rounded-xl bg-[#e6f2ed] text-primary">
                                <Icon className="size-5" />
                            </span>
                            <span className="min-w-0">
                                <b className="block text-[15px] leading-snug">
                                    {category.name}
                                </b>
                                {category.count > 0 && (
                                    <span className="text-[13px] text-[#56665f]">
                                        {category.count.toLocaleString('id-ID')}{' '}
                                        ringkasan
                                    </span>
                                )}
                            </span>
                        </Reveal>
                    );
                })}
            </div>
        </section>
    );
}

const AUDIENCES: {
    icon: LucideIcon;
    title: string;
    body: string;
    tag: string;
}[] = [
    {
        icon: Briefcase,
        title: 'Pekerja yang sering di jalan',
        body: 'Dengarkan ringkasan di KRL, bus, atau ojek. Waktu perjalanan berubah jadi waktu belajar.',
        tag: 'Audio 5 menit',
    },
    {
        icon: GraduationCap,
        title: 'Mahasiswa dan pelajar',
        body: 'Pahami gagasan banyak buku dengan cepat, lalu simpan sorotan dan flashcard untuk diulang.',
        tag: 'Sorotan & flashcard',
    },
    {
        icon: Users,
        title: 'Orang tua dan keluarga',
        body: 'Satu paket Keluarga untuk 4 akun, dengan rak dan progres masing-masing.',
        tag: 'Paket Keluarga',
    },
];

function ForWhom() {
    return (
        <section className="pt-[72px] sm:pt-28">
            <SectionHead
                kicker="Untuk siapa"
                title="Dibuat untuk yang ingin terus belajar, walau sibuk"
            />
            <div className="grid gap-5 md:grid-cols-3">
                {AUDIENCES.map((audience, index) => (
                    <Reveal
                        key={audience.title}
                        delay={index * 0.08}
                        className="flex flex-col gap-3 rounded-3xl bg-white p-7"
                    >
                        <span className="flex size-12 items-center justify-center rounded-2xl bg-primary text-white">
                            <audience.icon className="size-6" />
                        </span>
                        <h3 className="text-xl font-semibold">
                            {audience.title}
                        </h3>
                        <p className="text-[15px] text-[#56665f]">
                            {audience.body}
                        </p>
                        <span className="mt-auto self-start rounded-full bg-[#e6f2ed] px-3 py-1 text-xs font-semibold text-primary">
                            {audience.tag}
                        </span>
                    </Reveal>
                ))}
            </div>
        </section>
    );
}

const TRUST_POINTS: { icon: LucideIcon; label: string }[] = [
    { icon: ShieldCheck, label: 'Garansi refund 7 hari' },
    { icon: Lock, label: 'Pembayaran aman lewat SingaPay' },
    { icon: RefreshCwOff, label: 'Tanpa perpanjangan otomatis' },
    { icon: InfinityIcon, label: 'Token Libbi tanpa masa berlaku' },
];

function Features({
    minuteOptions,
    wordsPerMinute,
}: {
    minuteOptions: number[];
    wordsPerMinute: number;
}) {
    const [minutes, setMinutes] = useState(
        minuteOptions[Math.floor(minuteOptions.length / 2)] ?? minuteOptions[0],
    );
    const lineCount = Math.min(
        LINE_WIDTHS.length,
        Math.max(3, Math.round(minutes * 0.9)),
    );

    return (
        <section id="fitur" className="scroll-mt-28 py-[72px] sm:py-28">
            <SectionHead
                kicker="Fitur"
                title="Satu buku, tiga cara untuk memahaminya"
            >
                Readora menyesuaikan ringkasan dengan waktu yang kamu punya,
                lalu membantu kamu mengingatnya.
            </SectionHead>
            <div className="grid gap-[18px] lg:grid-cols-6">
                <BentoCard className="lg:col-span-3">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Pilih durasi sesuai waktumu
                    </h3>
                    <p className="text-[15px] text-[#56665f]">
                        Versi singkat untuk gagasan utama, versi panjang untuk
                        contoh di setiap bab.
                    </p>
                    <div
                        role="group"
                        aria-label="Durasi ringkasan"
                        className="mt-2 inline-flex gap-1.5 self-start rounded-full bg-[#f7f8fd] p-1.5"
                    >
                        {minuteOptions.map((option) => (
                            <button
                                key={option}
                                type="button"
                                aria-pressed={option === minutes}
                                onClick={() => setMinutes(option)}
                                className={cn(
                                    'h-10 rounded-full px-[18px] text-sm font-semibold transition-colors',
                                    option === minutes
                                        ? 'bg-primary text-white'
                                        : 'text-[#56665f] hover:text-[#0e1b16]',
                                )}
                            >
                                {option} menit
                            </button>
                        ))}
                    </div>
                    <div
                        className="mt-1 flex items-baseline gap-2"
                        aria-live="polite"
                    >
                        <b className="text-[34px] font-bold text-primary tabular-nums">
                            ± {wordNumber.format(minutes * wordsPerMinute)}
                        </b>
                        <span className="text-[#56665f]">
                            kata untuk {minutes} menit
                        </span>
                    </div>
                    <div
                        aria-hidden="true"
                        className="mt-2.5 flex flex-col gap-[9px]"
                    >
                        {LINE_WIDTHS.slice(0, lineCount).map((width, index) => (
                            <i
                                key={index}
                                className={cn(
                                    'block h-2.5 rounded-md transition-all',
                                    index % 3 === 0
                                        ? 'bg-[#e6f2ed]'
                                        : 'bg-[#edf1f4]',
                                )}
                                style={{ width }}
                            />
                        ))}
                    </div>
                </BentoCard>

                <BentoCard className="lg:col-span-3">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Tanya Libbi tentang bukunya
                    </h3>
                    <p className="text-[15px] text-[#56665f]">
                        Asisten AI yang menjawab dari isi ringkasan dan
                        menunjukkan babnya.
                    </p>
                    <div
                        className="mt-2 flex flex-col gap-2.5"
                        aria-label="Contoh percakapan dengan Libbi"
                    >
                        <div className="mk-pop max-w-[88%] self-end rounded-[18px] rounded-br-md bg-primary px-4 py-3 text-sm text-white">
                            Apa inti bab 2 buku ini?
                        </div>
                        <div
                            className="mk-pop max-w-[88%] rounded-[18px] rounded-bl-md bg-[#f7f8fd] px-4 py-3 text-sm"
                            style={{ animationDelay: '0.9s' }}
                        >
                            Bab 2 mengajak kamu memperlambat napas sebelum
                            memutuskan sesuatu, supaya reaksi tidak mendahului
                            pikiran.
                            <br />
                            <small className="mt-1.5 inline-block rounded-full bg-[#e6f2ed] px-2 py-0.5 text-[11px] font-semibold text-primary">
                                Sumber: Bab 2
                            </small>
                        </div>
                        <div
                            className="mk-pop max-w-[88%] self-end rounded-[18px] rounded-br-md bg-primary px-4 py-3 text-sm text-white"
                            style={{ animationDelay: '1.8s' }}
                        >
                            Beri satu latihan untuk besok pagi.
                        </div>
                    </div>
                </BentoCard>

                <BentoCard className="lg:col-span-2">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Dengarkan di perjalanan
                    </h3>
                    <p className="text-[15px] text-[#56665f]">
                        Setiap durasi punya narasi audio dengan suara yang
                        berbeda tiap bahasa.
                    </p>
                    <Waveform className="mt-auto pt-4" />
                </BentoCard>

                <BentoCard className="lg:col-span-2">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Tiga bahasa
                    </h3>
                    <div className="flex flex-wrap gap-2">
                        {LANGUAGES.map((language) => (
                            <span
                                key={language.code}
                                className="inline-flex h-9 items-center gap-2 rounded-full bg-[#f7f8fd] px-3.5 text-[13px] font-semibold"
                            >
                                <LocaleFlag locale={language.code} />
                                {language.label}
                            </span>
                        ))}
                    </div>
                    <div
                        className="mk-fade-rotator mt-2 min-h-[50px] text-lg leading-snug font-semibold"
                        aria-hidden="true"
                    >
                        <span>Gagasan besar, waktu singkat.</span>
                        <span>Big ideas, little time.</span>
                        <span>Idea besar, masa yang singkat.</span>
                    </div>
                </BentoCard>

                <BentoCard className="lg:col-span-2">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Sorot yang penting
                    </h3>
                    <p className="mt-1.5 text-[17px] leading-relaxed">
                        &ldquo;Kebiasaan kecil yang diulang{' '}
                        <span className="mk-mark">
                            lebih kuat dari niat besar
                        </span>{' '}
                        yang ditunda.&rdquo;
                    </p>
                    <p className="text-[13px] text-[#56665f]">
                        Sorotan tersimpan sebagai catatan dan flashcard.
                    </p>
                </BentoCard>

                <BentoCard className="lg:col-span-4">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Jaga ritme membaca
                    </h3>
                    <p className="text-[15px] text-[#56665f]">
                        Streak harian, rencana baca, dan riwayat aktivitas
                        membantu kamu kembali setiap hari.
                    </p>
                    <div
                        className="mt-2.5 grid grid-cols-7 gap-2"
                        aria-label="Contoh streak 5 dari 7 hari"
                    >
                        {WEEK.map((day) => (
                            <div
                                key={day.day}
                                className="flex flex-col items-center gap-1.5 text-xs text-[#56665f]"
                            >
                                <span
                                    className={cn(
                                        'flex aspect-square w-full max-w-11 items-center justify-center rounded-xl',
                                        day.read
                                            ? 'mk-pulse bg-primary text-white'
                                            : 'bg-[#f7f8fd]',
                                    )}
                                >
                                    {day.read && (
                                        <Check
                                            aria-hidden="true"
                                            className="size-1/2"
                                            strokeWidth={3}
                                        />
                                    )}
                                </span>
                                {day.day}
                            </div>
                        ))}
                    </div>
                </BentoCard>

                <BentoCard className="bg-primary text-white lg:col-span-2">
                    <h3 className="text-[22px] leading-tight font-semibold">
                        Deep Dive
                    </h3>
                    <p className="text-[15px] text-white/80">
                        Analisis lebih dalam untuk buku pilihan: konteks,
                        kritik, dan cara menerapkannya.
                    </p>
                    <a
                        href="#harga"
                        className="mt-auto inline-flex h-11 items-center self-start rounded-full bg-white px-5 text-sm font-semibold text-primary"
                    >
                        Khusus member
                    </a>
                </BentoCard>
            </div>
        </section>
    );
}

/**
 * Real screens of the app in phone frames, scrolling sideways when there are many.
 */
function AppPreview({ screenshots }: { screenshots: PublicAppScreenshot[] }) {
    return (
        <section id="aplikasi" className="scroll-mt-28 pb-[72px] sm:pb-28">
            <SectionHead
                kicker="Lihat aplikasinya"
                title="Begini rasanya membaca di Readora"
            >
                Tampilan asli aplikasi: dari memilih buku, mendengarkan, sampai
                bertanya ke Libbi.
            </SectionHead>
            <div className="-mx-5 [scrollbar-width:none] overflow-x-auto px-5 pb-4 sm:-mx-8 sm:px-8 [&::-webkit-scrollbar]:hidden">
                <ul
                    className={cn(
                        'flex snap-x snap-mandatory gap-6',
                        screenshots.length <= 4 && 'lg:justify-center',
                    )}
                >
                    {screenshots.map((screenshot, index) => (
                        <li
                            key={screenshot.id}
                            className={cn(
                                'w-[220px] flex-none snap-start sm:w-[240px]',
                                index % 2 === 1 && 'lg:mt-10',
                            )}
                        >
                            <Reveal delay={(index % 4) * 0.08}>
                                <figure className="m-0">
                                    <div className="rounded-[38px] bg-[#0e1b16] p-2 shadow-[0_30px_60px_-30px_rgba(14,27,22,0.55)]">
                                        <img
                                            src={screenshot.image_url}
                                            alt={`Tampilan aplikasi Readora: ${screenshot.title}`}
                                            loading="lazy"
                                            className="aspect-[9/19.5] w-full rounded-[30px] bg-white object-cover object-top"
                                        />
                                    </div>
                                    <figcaption className="mt-4 px-1">
                                        <b className="block text-base">
                                            {screenshot.title}
                                        </b>
                                        {screenshot.caption && (
                                            <span className="mt-1 block text-sm text-[#56665f]">
                                                {screenshot.caption}
                                            </span>
                                        )}
                                    </figcaption>
                                </figure>
                            </Reveal>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function Steps() {
    return (
        <section id="cara" className="scroll-mt-28 pb-[72px] sm:pb-28">
            <SectionHead
                kicker="Cara kerja"
                title="Dari judul buku ke gagasan yang menempel"
            />
            <div className="relative grid gap-6 lg:grid-cols-3">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute top-[58px] right-[12%] left-[12%] hidden h-0.5 lg:block"
                >
                    <svg
                        viewBox="0 0 100 2"
                        preserveAspectRatio="none"
                        className="h-0.5 w-full overflow-visible"
                    >
                        <line
                            x1="0"
                            y1="1"
                            x2="100"
                            y2="1"
                            stroke="#cfe3d9"
                            strokeWidth="2"
                        />
                        <line
                            x1="0"
                            y1="1"
                            x2="100"
                            y2="1"
                            stroke="#016040"
                            strokeWidth="2"
                            strokeDasharray="14 186"
                            className="mk-dash"
                        />
                    </svg>
                </div>
                {STEPS.map((step, index) => (
                    <Reveal
                        key={step.title}
                        delay={index * 0.1}
                        className="relative flex flex-col items-start gap-3 rounded-3xl bg-white p-[30px]"
                    >
                        <span className="flex size-[58px] items-center justify-center rounded-[18px] bg-[#e6f2ed] text-[22px] font-bold text-primary">
                            {index + 1}
                        </span>
                        <h3 className="text-[21px] font-semibold">
                            {step.title}
                        </h3>
                        <p className="text-[15px] text-[#56665f]">
                            {step.body}
                        </p>
                    </Reveal>
                ))}
            </div>
        </section>
    );
}

function Pricing({ plans }: { plans: PublicPlan[] }) {
    return (
        <section id="harga" className="scroll-mt-28 pb-[72px] sm:pb-28">
            <SectionHead
                kicker="Paket member"
                title="Pilih paket, bandingkan harganya"
                className="mx-auto items-center text-center"
            >
                Semua paket membuka ringkasan, audio, dan Libbi. Bedanya hanya
                lama akses dan jumlah akun.
            </SectionHead>
            <Reveal>
                <PlanPicker plans={plans} ctaHref="#unduh" />
            </Reveal>
            <ul className="mx-auto mt-6 grid max-w-[680px] gap-3 text-sm text-[#3d4a44] sm:grid-cols-2">
                {TRUST_POINTS.map((point) => (
                    <li
                        key={point.label}
                        className="flex items-center gap-3 rounded-2xl bg-white px-4 py-3 ring-1 ring-[#e3e8ee]"
                    >
                        <span className="flex size-9 flex-none items-center justify-center rounded-xl bg-[#e6f2ed] text-primary">
                            <point.icon className="size-[18px]" />
                        </span>
                        {point.label}
                    </li>
                ))}
            </ul>
        </section>
    );
}

function TestimonialCard({
    testimonial,
    hidden = false,
}: {
    testimonial: PublicTestimonial;
    hidden?: boolean;
}) {
    return (
        <figure
            aria-hidden={hidden || undefined}
            className="m-0 flex w-[300px] flex-none flex-col gap-4 rounded-3xl bg-white p-7 sm:w-[380px]"
        >
            <blockquote className="text-base leading-relaxed">
                &ldquo;{testimonial.quote}&rdquo;
            </blockquote>
            <figcaption className="mt-auto flex items-center gap-3 text-sm">
                {testimonial.avatar_url ? (
                    <img
                        src={testimonial.avatar_url}
                        alt=""
                        className="size-[42px] flex-none rounded-full object-cover"
                    />
                ) : (
                    <span className="flex size-[42px] flex-none items-center justify-center rounded-full bg-[#e6f2ed] font-semibold text-primary">
                        {testimonial.name.charAt(0).toUpperCase()}
                    </span>
                )}
                <div>
                    <b>{testimonial.name}</b>
                    {testimonial.role && (
                        <span className="block text-[13px] text-[#56665f]">
                            {testimonial.role}
                        </span>
                    )}
                </div>
            </figcaption>
        </figure>
    );
}

/**
 * Enough cards to fill a wide screen, so a marquee row never shows a gap before it loops.
 */
function fillRow(items: PublicTestimonial[], minimum = 6): PublicTestimonial[] {
    const row = [...items];

    while (row.length > 0 && row.length < minimum) {
        row.push(...items);
    }

    return row;
}

function TestimonialRow({
    testimonials,
    reverse = false,
    duplicate = false,
}: {
    testimonials: PublicTestimonial[];
    reverse?: boolean;
    duplicate?: boolean;
}) {
    const row = fillRow(testimonials);

    return (
        <div
            className={cn(
                'mk-marquee gap-[18px]',
                reverse && 'mk-marquee-reverse',
            )}
            style={
                {
                    '--mk-duration': `${row.length * (reverse ? 9 : 8)}s`,
                } as CSSProperties
            }
        >
            {[...row, ...row].map((testimonial, index) => (
                <TestimonialCard
                    key={`${testimonial.id}-${index}`}
                    testimonial={testimonial}
                    hidden={duplicate || index >= testimonials.length}
                />
            ))}
        </div>
    );
}

function Testimonials({ testimonials }: { testimonials: PublicTestimonial[] }) {
    const moving = testimonials.length >= 3;
    const half = Math.ceil(testimonials.length / 2);
    const rows =
        testimonials.length >= 6
            ? [testimonials.slice(0, half), testimonials.slice(half)]
            : [
                  testimonials,
                  [...testimonials.slice(half), ...testimonials.slice(0, half)],
              ];

    return (
        <section aria-label="Testimoni pembaca" className="pb-[72px] sm:pb-28">
            <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                <SectionHead
                    kicker="Kata pembaca"
                    title="Dibaca di sela rutinitas"
                />
            </div>
            {moving ? (
                <div className="mk-fade-edges mk-pause-on-hover flex flex-col gap-[18px]">
                    <TestimonialRow testimonials={rows[0]} />
                    <TestimonialRow
                        testimonials={rows[1]}
                        reverse
                        duplicate={testimonials.length < 6}
                    />
                </div>
            ) : (
                <div className="mx-auto flex max-w-[1200px] flex-wrap gap-[18px] px-5 sm:px-8">
                    {testimonials.map((testimonial) => (
                        <TestimonialCard
                            key={testimonial.id}
                            testimonial={testimonial}
                        />
                    ))}
                </div>
            )}
        </section>
    );
}

function LatestPosts({ posts }: { posts: PostCardData[] }) {
    return (
        <section className="pb-[72px] sm:pb-28">
            <div className="mb-10 flex flex-wrap items-end justify-between gap-5">
                <SectionHead
                    kicker="Dari blog"
                    title="Bacaan pendek tentang kebiasaan membaca"
                    className="mb-0"
                />
                <Link
                    href={blog.index()}
                    className="inline-flex h-[52px] items-center rounded-full bg-white px-7 text-[15px] font-semibold transition-colors hover:text-primary"
                >
                    Semua artikel
                </Link>
            </div>
            <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                {posts.map((post, index) => (
                    <Reveal key={post.slug} delay={index * 0.08}>
                        <PostCard post={post} index={index} locale="id" />
                    </Reveal>
                ))}
            </div>
        </section>
    );
}

function Faqs({ faqs }: { faqs: PublicFaq[] }) {
    const [openId, setOpenId] = useState<number | null>(faqs[0]?.id ?? null);

    return (
        <section
            id="faq"
            className="grid scroll-mt-28 items-start gap-8 pb-[72px] sm:pb-28 lg:grid-cols-[0.8fr_1.2fr] lg:gap-14"
        >
            <SectionHead
                kicker="FAQ"
                title="Yang sering ditanyakan"
                className="mb-0"
            >
                Belum terjawab? Hubungi kami lewat kontak di aplikasi.
            </SectionHead>
            <div className="flex flex-col gap-3">
                {faqs.map((faq) => (
                    <Collapsible
                        key={faq.id}
                        open={openId === faq.id}
                        onOpenChange={(open) => setOpenId(open ? faq.id : null)}
                        className="group overflow-hidden rounded-[20px] bg-white"
                    >
                        <CollapsibleTrigger className="flex w-full items-center justify-between gap-4 px-6 py-5 text-left text-[17px] leading-snug font-semibold sm:px-[26px]">
                            {faq.question}
                            <Plus className="size-5 flex-none transition-transform duration-300 group-data-[state=open]:rotate-45" />
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <p className="px-6 pb-5 text-[15px] whitespace-pre-line text-[#56665f] sm:px-[26px]">
                                {faq.answer}
                            </p>
                        </CollapsibleContent>
                    </Collapsible>
                ))}
            </div>
        </section>
    );
}

function FinalCta({ qrCodes }: { qrCodes: StoreQrCodes }) {
    const codes = [
        { label: 'App Store', src: qrCodes.ios },
        { label: 'Google Play', src: qrCodes.android },
    ].filter(
        (code): code is { label: string; src: string } => code.src !== null,
    );

    return (
        <section id="unduh" className="scroll-mt-28">
            <Reveal className="mk-lamp relative flex flex-col items-center gap-5 overflow-hidden rounded-[28px] bg-[#01402b] px-6 py-14 text-center text-white sm:rounded-[36px] sm:px-16 sm:py-[88px]">
                <span className="relative text-[13px] font-semibold tracking-[0.08em] text-[#8ee6bd] uppercase">
                    Mulai hari ini
                </span>
                <h2 className="relative max-w-[760px] text-[34px] leading-[1.08] font-bold tracking-[-0.03em] text-balance sm:text-[52px]">
                    Satu buku baru, setiap perjalanan pulang
                </h2>
                <p className="relative max-w-[560px] text-lg text-white/80">
                    Unduh Readora dan baca ringkasan pertamamu gratis.
                </p>
                <StoreBadges className="relative mt-2.5" />
                {codes.length > 0 && (
                    <div className="relative mt-4 hidden flex-col items-center gap-3 lg:flex">
                        <span className="text-sm text-white/70">
                            Buka dari laptop? Pindai dengan kamera HP.
                        </span>
                        <div className="flex gap-4">
                            {codes.map((code) => (
                                <figure
                                    key={code.label}
                                    className="m-0 flex flex-col items-center gap-2 rounded-2xl bg-white p-3 text-[#01402b]"
                                >
                                    <img
                                        src={code.src}
                                        alt={`Kode QR untuk mengunduh Readora di ${code.label}`}
                                        className="size-28"
                                    />
                                    <figcaption className="text-xs font-semibold">
                                        {code.label}
                                    </figcaption>
                                </figure>
                            ))}
                        </div>
                    </div>
                )}
            </Reveal>
        </section>
    );
}

const AFFILIATE_STEPS = [
    'Daftar afiliasi dari menu Profil di aplikasi',
    'Bagikan kode atau tautan referral kamu',
    'Komisi bisa ditarik setelah 7 hari',
];

function AffiliateBand({ commission }: { commission: number }) {
    return (
        <section id="afiliasi" className="scroll-mt-28 pb-[72px] sm:pb-28">
            <Reveal className="grid items-center gap-8 overflow-hidden rounded-[28px] bg-gradient-to-br from-white to-[#e6f2ed] p-7 ring-1 ring-[#dbe7e1] sm:rounded-[32px] sm:p-12 lg:grid-cols-[1.1fr_0.9fr]">
                <div>
                    <span className="text-[13px] font-semibold tracking-[0.08em] text-primary uppercase">
                        Program afiliasi
                    </span>
                    <h2 className="mt-3 text-[28px] leading-[1.12] font-bold tracking-tight text-balance sm:text-[38px]">
                        Ajak teman membaca, dapat komisi {commission}%
                    </h2>
                    <p className="mt-3 text-[#56665f] sm:text-lg">
                        Setiap teman yang membeli paket lewat kodemu memberimu
                        komisi {commission}% dari harga yang dibayar.
                    </p>
                    <a
                        href="#unduh"
                        className="mt-6 inline-flex h-12 items-center rounded-full bg-primary px-6 text-[15px] font-semibold text-white transition-colors hover:bg-[#01402b]"
                    >
                        Gabung dari aplikasi
                    </a>
                </div>
                <ol className="flex flex-col gap-3">
                    {AFFILIATE_STEPS.map((step, index) => (
                        <li
                            key={step}
                            className="flex items-center gap-4 rounded-2xl bg-white p-4 shadow-[0_10px_30px_-24px_rgba(1,64,43,0.6)]"
                        >
                            <span className="flex size-10 flex-none items-center justify-center rounded-xl bg-primary font-bold text-white">
                                {index + 1}
                            </span>
                            <span className="text-[15px] font-medium">
                                {step}
                            </span>
                        </li>
                    ))}
                </ol>
            </Reveal>
        </section>
    );
}
