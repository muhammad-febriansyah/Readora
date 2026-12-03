import type { PublicLocale } from '@/lib/public-locale';

/**
 * Copy of the free sample summary section and its audio player.
 */
const id = {
    eyebrow: 'Coba gratis',
    title: 'Baca bab pertama sekarang, tanpa daftar',
    body: 'Begini rasanya membaca dan mendengarkan ringkasan di Readora.',
    coverAlt: (title: string) => `Sampul ${title}`,
    stats: (minutes: number, words: string, chapters: number) =>
        `Ringkasan ${minutes} menit · ${words} kata · ${chapters} bab`,
    keyPoints: 'Poin penting',
    firstChapter: 'Bab 1',
    cta: 'Lanjutkan bab berikutnya di aplikasi',
    player: {
        play: 'Putar audio',
        pause: 'Jeda audio',
        position: 'Posisi audio',
    },
};

export type SampleCopy = typeof id;

export const sampleCopy: Record<PublicLocale, SampleCopy> = {
    id,
    en: {
        eyebrow: 'Try it free',
        title: 'Read the first chapter now, no sign-up needed',
        body: 'This is what reading and listening to a summary on Readora feels like.',
        coverAlt: (title: string) => `Cover of ${title}`,
        stats: (minutes: number, words: string, chapters: number) =>
            `${minutes}-minute summary · ${words} words · ${chapters} ${chapters === 1 ? 'chapter' : 'chapters'}`,
        keyPoints: 'Key points',
        firstChapter: 'Chapter 1',
        cta: 'Continue to the next chapter in the app',
        player: {
            play: 'Play audio',
            pause: 'Pause audio',
            position: 'Audio position',
        },
    },
    ms: {
        eyebrow: 'Cuba percuma',
        title: 'Baca bab pertama sekarang, tanpa perlu mendaftar',
        body: 'Beginilah rasanya membaca dan mendengar ringkasan di Readora.',
        coverAlt: (title: string) => `Kulit buku ${title}`,
        stats: (minutes: number, words: string, chapters: number) =>
            `Ringkasan ${minutes} minit · ${words} patah perkataan · ${chapters} bab`,
        keyPoints: 'Perkara utama',
        firstChapter: 'Bab 1',
        cta: 'Teruskan ke bab seterusnya dalam aplikasi',
        player: {
            play: 'Main audio',
            pause: 'Jeda audio',
            position: 'Kedudukan audio',
        },
    },
};
