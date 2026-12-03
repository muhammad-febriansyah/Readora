import { Check, Users } from 'lucide-react';
import { useState } from 'react';
import { pricingCopy } from '@/lang/public/pricing';
import type { PricingCopy } from '@/lang/public/pricing';
import { formatRupiah } from '@/lib/admin';
import { useCopy } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import type { PublicPlan } from '@/types';

const DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
const DAYS_PER_MONTH = 30;

/**
 * Percentage saved against the crossed-out price, or null when there is no discount.
 */
export function discountPercent(plan: PublicPlan): number | null {
    if (plan.compare_at_price === null || plan.compare_at_price <= plan.price) {
        return null;
    }

    return Math.round((1 - plan.price / plan.compare_at_price) * 100);
}

/**
 * The plan to open first: the one with the biggest discount, else the middle one.
 */
function defaultPlan(plans: PublicPlan[]): PublicPlan {
    const discounted = [...plans]
        .filter((plan) => discountPercent(plan) !== null)
        .sort(
            (a, b) =>
                (b.compare_at_price ?? 0) -
                b.price -
                ((a.compare_at_price ?? 0) - a.price),
        );

    return discounted[0] ?? plans[Math.floor((plans.length - 1) / 2)];
}

type PickerCopy = PricingCopy['picker'];

function periodLabel(plan: PublicPlan, copy: PickerCopy): string {
    const period = plan.duration_days
        ? copy.perDays(plan.duration_days)
        : copy.oneTimeForever;

    return `${period} · ${copy.accounts(Math.max(1, plan.seats))}`;
}

function roundToHundred(amount: number): number {
    return Math.round(amount / 100) * 100;
}

/**
 * Comparisons worked out from the plans themselves: the monthly equivalent, the saving
 * against paying the shortest single-account plan repeatedly, and the price per account.
 */
function comparisons(
    plan: PublicPlan,
    plans: PublicPlan[],
    copy: PickerCopy,
): string[] {
    const lines: string[] = [];
    const shortest = plans
        .filter(
            (other) =>
                other.seats === 1 &&
                other.duration_days !== null &&
                other.duration_days <= 31,
        )
        .sort((a, b) => a.price - b.price)[0];

    if (plan.duration_days && plan.duration_days > DAYS_PER_MONTH) {
        lines.push(
            copy.perMonth(
                formatRupiah(
                    roundToHundred(
                        (plan.price / plan.duration_days) * DAYS_PER_MONTH,
                    ),
                ),
            ),
        );
    }

    if (
        shortest &&
        shortest.id !== plan.id &&
        plan.duration_days &&
        shortest.duration_days
    ) {
        const times = Math.round(plan.duration_days / shortest.duration_days);
        const saving = shortest.price * times - plan.price;

        if (times > 1 && saving > 0) {
            lines.push(
                copy.savingVersus(formatRupiah(saving), times, shortest.name),
            );
        }
    }

    if (plan.seats > 1) {
        lines.push(
            copy.perAccount(
                formatRupiah(roundToHundred(plan.price / plan.seats)),
            ),
        );
    }

    return lines;
}

function planFeatures(plan: PublicPlan, copy: PickerCopy): string[] {
    const features = copy.features;

    return [
        features.summaries,
        features.askLibbi,
        features.highlights,
        features.deepDive,
        plan.duration_days
            ? features.fullAccess(plan.duration_days)
            : features.noRenewal,
        ...(plan.seats > 1 ? [features.inviteMembers(plan.seats - 1)] : []),
    ];
}

/**
 * A price whose digits roll to their new value when the plan changes.
 */
function RollingPrice({
    amount,
    className,
}: {
    amount: number;
    className?: string;
}) {
    const text = formatRupiah(amount);
    const characters = text.split('');

    return (
        <span
            aria-label={text}
            role="img"
            className={cn('inline-flex leading-[1.25] tabular-nums', className)}
        >
            {characters.map((character, index) => {
                const key = characters.length - index;

                if (!DIGITS.includes(character)) {
                    return (
                        <span key={`c-${key}`} aria-hidden="true">
                            {character}
                        </span>
                    );
                }

                return (
                    <span
                        key={`d-${key}`}
                        aria-hidden="true"
                        className="relative inline-block h-[1.25em] overflow-hidden"
                    >
                        <span
                            className="mk-roll flex flex-col"
                            style={{
                                transform: `translateY(-${Number(character) * 10}%)`,
                            }}
                        >
                            {DIGITS.map((digit) => (
                                <span key={digit} className="block h-[1.25em]">
                                    {digit}
                                </span>
                            ))}
                        </span>
                    </span>
                );
            })}
        </span>
    );
}

/**
 * Plan picker with crossed-out prices and comparisons, after the pricing page the team liked.
 */
export function PlanPicker({
    plans,
    ctaHref,
}: {
    plans: PublicPlan[];
    ctaHref: string;
}) {
    const copy = useCopy(pricingCopy).picker;
    const [selectedId, setSelectedId] = useState(() => defaultPlan(plans).id);
    const selected = plans.find((plan) => plan.id === selectedId) ?? plans[0];
    const bestDiscount = Math.max(
        0,
        ...plans.map((plan) => discountPercent(plan) ?? 0),
    );
    const selectedDiscount = discountPercent(selected);

    return (
        <div className="relative mx-auto max-w-[680px] rounded-[32px] bg-white p-4 shadow-[0_30px_80px_-50px_rgba(1,64,43,0.45)] ring-1 ring-[#e3e8ee] sm:p-6">
            {bestDiscount > 0 && (
                <span className="absolute -top-3.5 left-1/2 -translate-x-1/2 rounded-full bg-[#f5a524] px-3.5 py-1 text-xs font-bold whitespace-nowrap text-[#3a2600] shadow-sm">
                    {copy.saveUpTo(bestDiscount)}
                </span>
            )}

            <div
                role="radiogroup"
                aria-label={copy.choosePlan}
                className={cn(
                    'grid gap-2.5',
                    plans.length >= 3
                        ? 'sm:grid-cols-3'
                        : plans.length === 2 && 'grid-cols-2',
                )}
            >
                {plans.map((plan) => {
                    const isSelected = plan.id === selected.id;
                    const discount = discountPercent(plan);

                    return (
                        <button
                            key={plan.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => setSelectedId(plan.id)}
                            className={cn(
                                'relative flex flex-col items-start gap-0.5 rounded-2xl px-4 py-3.5 text-left transition',
                                isSelected
                                    ? 'bg-white shadow-[inset_0_0_0_2px_#016040]'
                                    : 'bg-[#f7f8fd] hover:bg-[#eef3f0]',
                            )}
                        >
                            {(discount !== null || plan.seats > 1) && (
                                <span
                                    className={cn(
                                        'absolute top-2.5 right-2.5 rounded-md px-1.5 py-0.5 text-[10px] font-bold uppercase',
                                        discount !== null
                                            ? 'bg-[#fff1cc] text-[#6b4500]'
                                            : 'bg-[#e6f2ed] text-primary',
                                    )}
                                >
                                    {discount !== null
                                        ? `-${discount}%`
                                        : copy.accounts(plan.seats)}
                                </span>
                            )}
                            <span className="text-[11px] font-semibold tracking-[0.06em] text-[#56665f] uppercase">
                                {plan.name}
                            </span>
                            <span className="text-[17px] font-bold tabular-nums">
                                {formatRupiah(plan.price)}
                            </span>
                            <span className="text-xs text-[#56665f]">
                                {plan.duration_days
                                    ? copy.days(plan.duration_days)
                                    : copy.forever}
                                {' · '}
                                {copy.accounts(plan.seats)}
                            </span>
                        </button>
                    );
                })}
            </div>

            {selected.seats > 1 && (
                <p className="mt-3 flex items-center justify-end gap-1.5 text-xs text-[#56665f]">
                    <Users className="size-3.5" />
                    {copy.membersNote}
                </p>
            )}

            <div className="mt-5 px-1 sm:px-2">
                <h3 className="text-xl font-bold">{selected.name}</h3>
                {selected.description && (
                    <p className="mt-1 text-[15px] text-[#56665f]">
                        {selected.description}
                    </p>
                )}

                <div className="mt-5">
                    {selectedDiscount !== null && selected.compare_at_price && (
                        <div className="flex items-center gap-2">
                            <s className="text-[15px] text-[#8a9690] tabular-nums">
                                {formatRupiah(selected.compare_at_price)}
                            </s>
                            <span className="rounded-full bg-[#fff1cc] px-2 py-0.5 text-xs font-bold text-[#6b4500]">
                                {copy.save(selectedDiscount)}
                            </span>
                        </div>
                    )}
                    <RollingPrice
                        amount={selected.price}
                        className="mt-1 text-[44px] font-bold tracking-tight sm:text-[52px]"
                    />
                    <p className="mt-2 text-sm text-[#56665f]">
                        {periodLabel(selected, copy)}
                    </p>
                </div>

                {comparisons(selected, plans, copy).length > 0 && (
                    <ul
                        aria-label={copy.comparison}
                        className="mt-4 flex flex-wrap gap-2"
                    >
                        {comparisons(selected, plans, copy).map((line) => (
                            <li
                                key={line}
                                className="rounded-full bg-[#e6f2ed] px-3 py-1.5 text-[13px] font-semibold text-primary"
                            >
                                {line}
                            </li>
                        ))}
                    </ul>
                )}

                <ul className="mt-6 grid gap-3 border-t border-[#e3e8ee] pt-6 text-[15px] sm:grid-cols-2">
                    {planFeatures(selected, copy).map((feature) => (
                        <li key={feature} className="flex items-start gap-2.5">
                            <Check
                                className="mt-1 size-[18px] flex-none text-primary"
                                strokeWidth={2.4}
                            />
                            {feature}
                        </li>
                    ))}
                </ul>

                <a
                    href={ctaHref}
                    className="mk-shimmer mt-7 inline-flex h-[54px] w-full items-center justify-center rounded-full bg-primary text-[15px] font-semibold text-white transition-colors hover:bg-[#01402b]"
                >
                    {copy.choose(selected.name)}
                </a>
                <p className="mt-3 text-center text-[13px] text-[#56665f]">
                    {copy.footnote}
                </p>
            </div>
        </div>
    );
}
