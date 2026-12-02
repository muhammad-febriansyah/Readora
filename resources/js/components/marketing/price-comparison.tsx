import { ArrowRight, Check, Crown, Minus, X } from 'lucide-react';
import { Reveal } from '@/components/marketing/reveal';
import { formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type {
    ComparisonFeatures,
    PriceComparison as PriceComparisonData,
} from '@/types';

const FEATURE_ROWS: { key: keyof ComparisonFeatures; label: string }[] = [
    { key: 'indonesian', label: 'Bahasa Indonesia' },
    { key: 'local_content', label: 'Konten lokal' },
    { key: 'audio', label: 'Versi audio' },
    { key: 'one_time', label: 'Bisa sekali bayar' },
];

const longDate = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function periodText(period: string | null): string {
    return period === null ? 'Sekali bayar' : `/${period}`;
}

function FeatureMark({
    value,
    highlighted = false,
}: {
    value: boolean | null;
    highlighted?: boolean;
}) {
    if (value === null) {
        return (
            <>
                <Minus
                    aria-hidden="true"
                    className="mx-auto size-4 text-[#a7b5ae]"
                />
                <span className="sr-only">Tidak diketahui</span>
            </>
        );
    }

    if (!value) {
        return (
            <>
                <X
                    aria-hidden="true"
                    className="mx-auto size-4 text-[#b9c3bf]"
                />
                <span className="sr-only">Tidak</span>
            </>
        );
    }

    return highlighted ? (
        <span className="mx-auto flex size-9 items-center justify-center rounded-full bg-primary text-white">
            <Check aria-hidden="true" className="size-[18px]" strokeWidth={3} />
            <span className="sr-only">Ya</span>
        </span>
    ) : (
        <>
            <Check
                aria-hidden="true"
                className="mx-auto size-5 text-[#0e1b16]"
                strokeWidth={2.4}
            />
            <span className="sr-only">Ya</span>
        </>
    );
}

/**
 * Readora next to other reading services, priced from the active plans and the comparison config.
 */
export function PriceComparison({
    comparison,
    ctaHref,
}: {
    comparison: PriceComparisonData;
    ctaHref: string;
}) {
    const { readora, competitors } = comparison;
    const cheapestOther = Math.min(
        ...competitors.map((competitor) => competitor.price),
    );
    const isCheapest = readora.price < cheapestOther;
    const hasNotes = competitors.some((competitor) => competitor.note);
    const cellClass = 'border-t border-[#e3e8ee] px-4 py-5 text-center';
    const readoraCellClass =
        'border-t border-[#dbe7e1] bg-[#eef6f1] px-5 py-5 text-center';
    const labelCellClass =
        'sticky left-0 z-10 w-[120px] border-t border-[#e3e8ee] bg-white px-4 py-5 text-left text-sm font-normal text-[#56665f] sm:w-[190px] sm:px-6 sm:text-[15px]';

    return (
        <section id="banding" className="scroll-mt-28 pb-[72px] sm:pb-28">
            <Reveal className="mx-auto mb-12 flex max-w-2xl flex-col items-center gap-3.5 text-center">
                <span className="text-[13px] font-semibold tracking-[0.08em] text-primary uppercase">
                    Bandingkan
                </span>
                <h2 className="text-[34px] leading-[1.12] font-bold tracking-tight sm:text-[52px]">
                    Bandingin{' '}
                    <em className="font-['Literata'] font-normal italic">
                        sendiri
                    </em>
                    .
                </h2>
                <p className="text-base text-[#56665f] sm:text-lg">
                    {readora.plan} Readora {formatRupiah(readora.price)}
                    {readora.period
                        ? ` per ${readora.period}`
                        : ' sekali bayar'}
                    , dibanding layanan lain mulai {formatRupiah(cheapestOther)}
                    .
                </p>
            </Reveal>

            <Reveal>
                <p className="mb-3 text-center text-[13px] text-[#56665f] md:hidden">
                    Geser tabel untuk melihat layanan lain.
                </p>
                <div className="overflow-x-auto rounded-[28px] bg-white ring-1 ring-[#e3e8ee]">
                    <table className="w-full min-w-[760px] border-collapse text-[15px] sm:min-w-[860px]">
                        <caption className="sr-only">
                            Perbandingan harga dan fitur Readora dengan layanan
                            lain
                        </caption>
                        <thead>
                            <tr>
                                <th
                                    scope="col"
                                    className="sticky left-0 z-10 w-[120px] bg-white px-4 py-6 sm:w-[190px] sm:px-6"
                                >
                                    <span className="sr-only">Fitur</span>
                                </th>
                                <th
                                    scope="col"
                                    className="w-[220px] bg-[#01402b] px-5 py-6 text-white"
                                >
                                    <span className="flex items-center justify-center gap-2 text-lg font-bold">
                                        <Crown
                                            aria-hidden="true"
                                            className="size-[18px] text-[#f5a524]"
                                        />
                                        Readora
                                    </span>
                                    <span className="mt-1 block text-[11px] font-semibold tracking-[0.12em] text-[#8ee6bd] uppercase">
                                        {isCheapest
                                            ? 'Paling hemat'
                                            : readora.plan}
                                    </span>
                                </th>
                                {competitors.map((competitor) => (
                                    <th
                                        key={competitor.name}
                                        scope="col"
                                        className="px-4 py-6 text-base font-medium text-[#3d4a44]"
                                    >
                                        {competitor.name}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row" className={labelCellClass}>
                                    Harga
                                </th>
                                <td
                                    className={cn(
                                        readoraCellClass,
                                        'text-lg font-bold tabular-nums',
                                    )}
                                >
                                    {formatRupiah(readora.price)}
                                </td>
                                {competitors.map((competitor) => (
                                    <td
                                        key={competitor.name}
                                        className={cn(
                                            cellClass,
                                            'font-medium tabular-nums',
                                        )}
                                    >
                                        {formatRupiah(competitor.price)}
                                    </td>
                                ))}
                            </tr>
                            <tr>
                                <th scope="row" className={labelCellClass}>
                                    Periode
                                </th>
                                <td
                                    className={cn(
                                        readoraCellClass,
                                        'font-semibold',
                                        readora.period === null &&
                                            'tracking-wide uppercase',
                                    )}
                                >
                                    {periodText(readora.period)}
                                </td>
                                {competitors.map((competitor) => (
                                    <td
                                        key={competitor.name}
                                        className={cn(
                                            cellClass,
                                            'text-[#56665f]',
                                        )}
                                    >
                                        {periodText(competitor.period)}
                                    </td>
                                ))}
                            </tr>
                            {FEATURE_ROWS.map((row) => (
                                <tr key={row.key}>
                                    <th scope="row" className={labelCellClass}>
                                        {row.label}
                                    </th>
                                    <td className={readoraCellClass}>
                                        <FeatureMark
                                            value={readora.features[row.key]}
                                            highlighted
                                        />
                                    </td>
                                    {competitors.map((competitor) => (
                                        <td
                                            key={competitor.name}
                                            className={cellClass}
                                        >
                                            <FeatureMark
                                                value={
                                                    competitor.features[
                                                        row.key
                                                    ] ?? null
                                                }
                                            />
                                        </td>
                                    ))}
                                </tr>
                            ))}
                            <tr>
                                <th scope="row" className={labelCellClass}>
                                    <span className="sr-only">Catatan</span>
                                </th>
                                <td className={readoraCellClass}>
                                    <a
                                        href={ctaHref}
                                        className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-full bg-[#01402b] px-5 text-sm font-semibold text-white transition-colors hover:bg-primary"
                                    >
                                        Mulai baca
                                        <ArrowRight className="size-4" />
                                    </a>
                                </td>
                                {competitors.map((competitor) => (
                                    <td
                                        key={competitor.name}
                                        className={cn(
                                            cellClass,
                                            'text-[13px] text-[#56665f]',
                                        )}
                                    >
                                        {hasNotes
                                            ? (competitor.note ?? '')
                                            : ''}
                                    </td>
                                ))}
                            </tr>
                        </tbody>
                    </table>
                </div>
                {comparison.checked_at && (
                    <p className="mt-4 text-center text-[13px] text-[#56665f]">
                        Harga layanan lain dicek per{' '}
                        {longDate.format(new Date(comparison.checked_at))} dan
                        bisa berubah sewaktu-waktu.
                    </p>
                )}
            </Reveal>
        </section>
    );
}
