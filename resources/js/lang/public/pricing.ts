import type { PublicLocale } from '@/lib/public-locale';
import type { ComparisonFeatures } from '@/types';

/**
 * Copy of the plan picker and the price comparison table. Amounts arrive already formatted as Rupiah.
 */
const id = {
    picker: {
        perDays: (days: number) => `Per ${days} hari`,
        oneTimeForever: 'Bayar sekali · akses selamanya',
        accounts: (count: number) => `${count} akun`,
        perMonth: (amount: string) => `Setara ${amount} per bulan`,
        savingVersus: (amount: string, times: number, plan: string) =>
            `Hemat ${amount} dibanding ${times}× ${plan}`,
        perAccount: (amount: string) => `${amount} per akun`,
        features: {
            summaries: 'Semua ringkasan teks dan audio',
            askLibbi: 'Tanya Libbi setiap hari',
            highlights: 'Sorotan, catatan, dan flashcard',
            deepDive: 'Deep Dive untuk buku pilihan',
            fullAccess: (days: number) => `Akses penuh selama ${days} hari`,
            noRenewal: 'Bayar sekali, tanpa perpanjangan',
            inviteMembers: (count: number) =>
                `Undang ${count} anggota, progres masing-masing terpisah`,
        },
        saveUpTo: (percent: number) => `Hemat sampai ${percent}%`,
        choosePlan: 'Pilih paket',
        days: (count: number) => `${count} hari`,
        forever: 'Selamanya',
        membersNote: 'Anggota diundang dari aplikasi setelah pembayaran.',
        save: (percent: number) => `Hemat ${percent}%`,
        comparison: 'Perbandingan harga',
        choose: (plan: string) => `Pilih ${plan}`,
        footnote:
            'Beli di aplikasi, pembayaran diproses lewat SingaPay. Token Libbi bisa diisi ulang kapan saja.',
    },
    comparison: {
        eyebrow: 'Bandingkan',
        headingStart: 'Bandingin',
        headingEmphasis: 'sendiri',
        headingEnd: '.',
        intro: (
            plan: string,
            price: string,
            period: string | null,
            cheapest: string,
        ) =>
            `${plan} Readora ${price}${period ? ` per ${period}` : ' sekali bayar'}, dibanding layanan lain mulai ${cheapest}.`,
        swipeHint: 'Geser tabel untuk melihat layanan lain.',
        caption: 'Perbandingan harga dan fitur Readora dengan layanan lain',
        feature: 'Fitur',
        cheapest: 'Paling hemat',
        price: 'Harga',
        period: 'Periode',
        oneTime: 'Sekali bayar',
        features: {
            indonesian: 'Bahasa Indonesia',
            local_content: 'Konten lokal',
            audio: 'Versi audio',
            one_time: 'Bisa sekali bayar',
        } satisfies Record<keyof ComparisonFeatures, string>,
        unknown: 'Tidak diketahui',
        no: 'Tidak',
        yes: 'Ya',
        notes: 'Catatan',
        cta: 'Mulai baca',
        checkedAt: (date: string) =>
            `Harga layanan lain dicek per ${date} dan bisa berubah sewaktu-waktu.`,
    },
};

export type PricingCopy = typeof id;

export const pricingCopy: Record<PublicLocale, PricingCopy> = {
    id,
    en: {
        picker: {
            perDays: (days: number) => `Per ${days} days`,
            oneTimeForever: 'One-time payment · lifetime access',
            accounts: (count: number) =>
                count === 1 ? '1 account' : `${count} accounts`,
            perMonth: (amount: string) => `Works out to ${amount} a month`,
            savingVersus: (amount: string, times: number, plan: string) =>
                `Save ${amount} vs ${times}× ${plan}`,
            perAccount: (amount: string) => `${amount} per account`,
            features: {
                summaries: 'All text and audio summaries',
                askLibbi: 'Ask Libbi every day',
                highlights: 'Highlights, notes, and flashcards',
                deepDive: 'Deep Dive for selected books',
                fullAccess: (days: number) => `Full access for ${days} days`,
                noRenewal: 'Pay once, no renewals',
                inviteMembers: (count: number) =>
                    `Invite ${count} ${count === 1 ? 'member' : 'members'}, each with their own progress`,
            },
            saveUpTo: (percent: number) => `Save up to ${percent}%`,
            choosePlan: 'Choose a plan',
            days: (count: number) => (count === 1 ? '1 day' : `${count} days`),
            forever: 'Lifetime',
            membersNote: 'Members are invited from the app after payment.',
            save: (percent: number) => `Save ${percent}%`,
            comparison: 'Price comparison',
            choose: (plan: string) => `Choose ${plan}`,
            footnote:
                'Buy in the app; payments are processed by SingaPay. Libbi tokens can be topped up anytime.',
        },
        comparison: {
            eyebrow: 'Compare',
            headingStart: 'See for',
            headingEmphasis: 'yourself',
            headingEnd: '.',
            intro: (
                plan: string,
                price: string,
                period: string | null,
                cheapest: string,
            ) =>
                `Readora ${plan} is ${price}${period ? ` per ${period}` : ', paid once'}, while other services start at ${cheapest}.`,
            swipeHint: 'Swipe the table to see other services.',
            caption:
                'Price and feature comparison of Readora and other services',
            feature: 'Feature',
            cheapest: 'Best value',
            price: 'Price',
            period: 'Period',
            oneTime: 'One-time',
            features: {
                indonesian: 'Indonesian language',
                local_content: 'Local content',
                audio: 'Audio version',
                one_time: 'One-time payment option',
            },
            unknown: 'Unknown',
            no: 'No',
            yes: 'Yes',
            notes: 'Notes',
            cta: 'Start reading',
            checkedAt: (date: string) =>
                `Other services' prices were checked on ${date} and may change at any time.`,
        },
    },
    ms: {
        picker: {
            perDays: (days: number) => `Untuk ${days} hari`,
            oneTimeForever: 'Bayar sekali · akses selama-lamanya',
            accounts: (count: number) => `${count} akaun`,
            perMonth: (amount: string) => `Bersamaan ${amount} sebulan`,
            savingVersus: (amount: string, times: number, plan: string) =>
                `Jimat ${amount} berbanding ${times}× ${plan}`,
            perAccount: (amount: string) => `${amount} setiap akaun`,
            features: {
                summaries: 'Semua ringkasan teks dan audio',
                askLibbi: 'Tanya Libbi setiap hari',
                highlights: 'Serlahan, nota dan kad imbas',
                deepDive: 'Deep Dive untuk buku terpilih',
                fullAccess: (days: number) => `Akses penuh selama ${days} hari`,
                noRenewal: 'Bayar sekali, tanpa pembaharuan',
                inviteMembers: (count: number) =>
                    `Jemput ${count} ahli, kemajuan setiap ahli berasingan`,
            },
            saveUpTo: (percent: number) => `Jimat sehingga ${percent}%`,
            choosePlan: 'Pilih pelan',
            days: (count: number) => `${count} hari`,
            forever: 'Selama-lamanya',
            membersNote: 'Ahli dijemput melalui aplikasi selepas pembayaran.',
            save: (percent: number) => `Jimat ${percent}%`,
            comparison: 'Perbandingan harga',
            choose: (plan: string) => `Pilih ${plan}`,
            footnote:
                'Beli dalam aplikasi, pembayaran diproses melalui SingaPay. Token Libbi boleh ditambah nilai pada bila-bila masa.',
        },
        comparison: {
            eyebrow: 'Bandingkan',
            headingStart: 'Bandingkan',
            headingEmphasis: 'sendiri',
            headingEnd: '.',
            intro: (
                plan: string,
                price: string,
                period: string | null,
                cheapest: string,
            ) =>
                `${plan} Readora ${price}${period ? ` setiap ${period}` : ' sekali bayar'}, berbanding perkhidmatan lain bermula ${cheapest}.`,
            swipeHint: 'Leret jadual untuk melihat perkhidmatan lain.',
            caption:
                'Perbandingan harga dan ciri Readora dengan perkhidmatan lain',
            feature: 'Ciri',
            cheapest: 'Paling jimat',
            price: 'Harga',
            period: 'Tempoh',
            oneTime: 'Sekali bayar',
            features: {
                indonesian: 'Bahasa Indonesia',
                local_content: 'Kandungan tempatan',
                audio: 'Versi audio',
                one_time: 'Boleh bayar sekali',
            },
            unknown: 'Tidak diketahui',
            no: 'Tidak',
            yes: 'Ya',
            notes: 'Catatan',
            cta: 'Mula membaca',
            checkedAt: (date: string) =>
                `Harga perkhidmatan lain disemak pada ${date} dan boleh berubah pada bila-bila masa.`,
        },
    },
};
