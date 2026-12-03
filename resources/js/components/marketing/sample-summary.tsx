import { BookOpen, Check, Pause, Play } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Reveal } from '@/components/marketing/reveal';
import { sampleCopy } from '@/lang/public/sample';
import { intlLocale, usePublicLocale, useCopy } from '@/lib/public-locale';
import type { SampleSummary as SampleSummaryData } from '@/types';

function clock(seconds: number): string {
    const whole = Math.max(0, Math.round(seconds));

    return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`;
}

/**
 * A small player for the sample's audio: play, pause, and seek.
 */
function SamplePlayer({
    url,
    durationSeconds,
}: {
    url: string;
    durationSeconds: number | null;
}) {
    const copy = useCopy(sampleCopy).player;
    const audioRef = useRef<HTMLAudioElement>(null);
    const [playing, setPlaying] = useState(false);
    const [current, setCurrent] = useState(0);
    const [duration, setDuration] = useState(durationSeconds ?? 0);

    useEffect(() => {
        const audio = audioRef.current;

        if (!audio) {
            return;
        }

        const onTime = () => setCurrent(audio.currentTime);
        const onMeta = () =>
            setDuration(audio.duration || durationSeconds || 0);
        const onEnd = () => setPlaying(false);

        audio.addEventListener('timeupdate', onTime);
        audio.addEventListener('loadedmetadata', onMeta);
        audio.addEventListener('ended', onEnd);

        return () => {
            audio.removeEventListener('timeupdate', onTime);
            audio.removeEventListener('loadedmetadata', onMeta);
            audio.removeEventListener('ended', onEnd);
        };
    }, [durationSeconds]);

    function toggle(): void {
        const audio = audioRef.current;

        if (!audio) {
            return;
        }

        if (audio.paused) {
            void audio.play().then(() => setPlaying(true));
        } else {
            audio.pause();
            setPlaying(false);
        }
    }

    return (
        <div className="flex items-center gap-4 rounded-2xl bg-[#f7f8fd] p-3 pr-5">
            <audio ref={audioRef} src={url} preload="metadata" />
            <button
                type="button"
                onClick={toggle}
                aria-label={playing ? copy.pause : copy.play}
                className="flex size-12 flex-none items-center justify-center rounded-full bg-primary text-white transition-transform hover:scale-105"
            >
                {playing ? (
                    <Pause className="size-5 fill-current" />
                ) : (
                    <Play className="ml-0.5 size-5 fill-current" />
                )}
            </button>
            <div className="min-w-0 flex-1">
                <input
                    type="range"
                    min={0}
                    max={duration || 1}
                    step={1}
                    value={current}
                    onChange={(event) => {
                        if (audioRef.current) {
                            audioRef.current.currentTime = Number(
                                event.target.value,
                            );
                        }
                    }}
                    aria-label={copy.position}
                    className="w-full accent-[#016040]"
                />
                <div className="flex justify-between text-xs text-[#56665f] tabular-nums">
                    <span>{clock(current)}</span>
                    <span>{clock(duration)}</span>
                </div>
            </div>
        </div>
    );
}

/**
 * The first chapter of a free summary, with its key points and audio, so visitors can try Readora.
 */
export function SampleSummarySection({
    sample,
    ctaHref,
}: {
    sample: SampleSummaryData;
    ctaHref: string;
}) {
    const locale = usePublicLocale();
    const copy = sampleCopy[locale];
    const wordNumber = new Intl.NumberFormat(intlLocale(locale));

    return (
        <section id="contoh" className="scroll-mt-28 pb-[72px] sm:pb-28">
            <Reveal className="mb-12 flex max-w-2xl flex-col gap-3.5">
                <span className="text-[13px] font-semibold tracking-[0.08em] text-primary uppercase">
                    {copy.eyebrow}
                </span>
                <h2 className="text-[32px] leading-[1.12] font-bold tracking-tight text-balance sm:text-[44px]">
                    {copy.title}
                </h2>
                <p className="text-base text-[#56665f] sm:text-lg">
                    {copy.body}
                </p>
            </Reveal>
            <Reveal className="grid gap-6 rounded-[32px] bg-white p-5 sm:p-8 lg:grid-cols-[280px_minmax(0,1fr)] lg:gap-10">
                <div className="flex flex-col gap-5">
                    {sample.book.cover_url ? (
                        <img
                            src={sample.book.cover_url}
                            alt={copy.coverAlt(sample.book.title)}
                            loading="lazy"
                            className="mx-auto aspect-[2/3] w-44 rounded-2xl object-cover shadow-[0_24px_48px_-24px_rgba(1,64,43,0.55)] lg:w-full"
                        />
                    ) : (
                        <div className="mk-art-1 relative mx-auto aspect-[2/3] w-44 rounded-2xl lg:w-full" />
                    )}
                    <div>
                        <h3 className="text-xl leading-snug font-bold">
                            {sample.book.title}
                        </h3>
                        {sample.book.author && (
                            <p className="text-sm text-[#56665f]">
                                {sample.book.author}
                            </p>
                        )}
                        <p className="mt-2 text-[13px] text-[#56665f]">
                            {copy.stats(
                                sample.duration_minutes,
                                wordNumber.format(sample.word_count),
                                sample.chapter_count,
                            )}
                        </p>
                    </div>
                    {sample.audio && (
                        <SamplePlayer
                            url={sample.audio.url}
                            durationSeconds={sample.audio.duration_seconds}
                        />
                    )}
                </div>
                <div className="min-w-0">
                    {sample.key_points.length > 0 && (
                        <div className="mb-6 rounded-2xl bg-[#e6f2ed] p-5">
                            <b className="text-sm text-primary">
                                {copy.keyPoints}
                            </b>
                            <ul className="mt-3 flex flex-col gap-2 text-[15px]">
                                {sample.key_points.map((point) => (
                                    <li key={point} className="flex gap-2.5">
                                        <Check
                                            className="mt-1 size-4 flex-none text-primary"
                                            strokeWidth={2.6}
                                        />
                                        <span
                                            dangerouslySetInnerHTML={{
                                                __html: point,
                                            }}
                                        />
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <span className="inline-flex items-center gap-2 text-[13px] font-semibold text-primary">
                        <BookOpen className="size-4" />
                        {copy.firstChapter}
                    </span>
                    <h3 className="mt-1 text-2xl font-bold">
                        {sample.chapter.title}
                    </h3>
                    <div className="relative mt-4 max-h-[420px] overflow-hidden">
                        <div
                            className="article-body text-lg"
                            dangerouslySetInnerHTML={{
                                __html: sample.chapter.content,
                            }}
                        />
                        <div className="pointer-events-none absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-white to-transparent" />
                    </div>
                    <a
                        href={ctaHref}
                        className="mt-4 inline-flex h-12 items-center rounded-full bg-primary px-6 text-[15px] font-semibold text-white transition-colors hover:bg-[#01402b]"
                    >
                        {copy.cta}
                    </a>
                </div>
            </Reveal>
        </section>
    );
}
