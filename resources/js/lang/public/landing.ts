import type { PublicLocale } from '@/lib/public-locale';

const id = {
    head: {
        title: 'Ringkasan buku dalam teks dan audio',
    },
    hero: {
        badge: 'Baru',
        badgeText: 'Tanya isi buku ke Libbi, asisten AI Readora',
        headline: ['Inti', 'buku', 'terbaik,', 'cukup', 'sambil'],
        rotatingWords: ['membaca.', 'mendengar.', 'bertanya.'],
        lastListSeparator: ', atau ',
        lead: (durations: string) =>
            `Ringkasan buku dalam ${durations} menit. Baca teksnya, dengarkan narasinya, lalu simpan gagasan yang ingin kamu ingat.`,
        download: 'Unduh gratis',
        seePlans: 'Lihat paket member',
        durationLabel: 'Durasi',
        durationNote: 'pilihan durasi per buku',
        formatLabel: 'Format',
        formatValue: 'Teks + audio',
        formatNote: 'untuk setiap ringkasan',
        languageLabel: 'Bahasa',
        languageValue: '3 bahasa',
        languageNote: 'Indonesia, English, Melayu',
        playingTitle: (title: string) =>
            `Aplikasi Readora sedang memutar ringkasan ${title}`,
        playingFallback: 'Aplikasi Readora sedang memutar ringkasan audio',
        fallbackTitle: 'Ringkasan pilihan',
        summaryLength: (minutes: number) => `ringkasan ${minutes} menit`,
        chapter: 'Bab 2',
        minutes: (minutes: number) => `${minutes} menit`,
        words: (count: string) => `± ${count} kata`,
        streakTitle: 'Streak 12 hari',
        streakNote: 'baca setiap pagi',
        askTitle: 'Tanya Libbi',
        askNote: 'Apa inti bab 2?',
    },
    shelf: {
        ariaLabel: 'Contoh buku di Readora',
        caption: 'Pilih dari rak yang terus bertambah setiap minggu',
    },
    categories: {
        kicker: 'Kategori',
        title: 'Jelajahi rak sesuai minatmu',
        body: 'Dari karier dan keuangan sampai kesehatan dan fiksi, pilih topik yang sedang kamu butuhkan.',
        summaries: (_count: number, formatted: string) =>
            `${formatted} ringkasan`,
    },
    forWhom: {
        kicker: 'Untuk siapa',
        title: 'Dibuat untuk yang ingin terus belajar, walau sibuk',
        audiences: {
            commuters: {
                title: 'Pekerja yang sering di jalan',
                body: 'Dengarkan ringkasan di KRL, bus, atau ojek. Waktu perjalanan berubah jadi waktu belajar.',
                tag: 'Audio 5 menit',
            },
            students: {
                title: 'Mahasiswa dan pelajar',
                body: 'Pahami gagasan banyak buku dengan cepat, lalu simpan sorotan dan flashcard untuk diulang.',
                tag: 'Sorotan & flashcard',
            },
            families: {
                title: 'Orang tua dan keluarga',
                body: 'Satu paket Keluarga untuk 4 akun, dengan rak dan progres masing-masing.',
                tag: 'Paket Keluarga',
            },
        },
    },
    features: {
        kicker: 'Fitur',
        title: 'Satu buku, tiga cara untuk memahaminya',
        body: 'Readora menyesuaikan ringkasan dengan waktu yang kamu punya, lalu membantu kamu mengingatnya.',
        duration: {
            title: 'Pilih durasi sesuai waktumu',
            body: 'Versi singkat untuk gagasan utama, versi panjang untuk contoh di setiap bab.',
            groupLabel: 'Durasi ringkasan',
            option: (minutes: number) => `${minutes} menit`,
            wordsFor: (minutes: number) => `kata untuk ${minutes} menit`,
        },
        libbi: {
            title: 'Tanya Libbi tentang bukunya',
            body: 'Asisten AI yang menjawab dari isi ringkasan dan menunjukkan babnya.',
            chatLabel: 'Contoh percakapan dengan Libbi',
            question: 'Apa inti bab 2 buku ini?',
            answer: 'Bab 2 mengajak kamu memperlambat napas sebelum memutuskan sesuatu, supaya reaksi tidak mendahului pikiran.',
            source: 'Sumber: Bab 2',
            followUp: 'Beri satu latihan untuk besok pagi.',
        },
        audio: {
            title: 'Dengarkan di perjalanan',
            body: 'Setiap durasi punya narasi audio dengan suara yang berbeda tiap bahasa.',
        },
        languages: {
            title: 'Tiga bahasa',
        },
        highlight: {
            title: 'Sorot yang penting',
            quoteStart: 'Kebiasaan kecil yang diulang',
            quoteMarked: 'lebih kuat dari niat besar',
            quoteEnd: 'yang ditunda.',
            note: 'Sorotan tersimpan sebagai catatan dan flashcard.',
        },
        rhythm: {
            title: 'Jaga ritme membaca',
            body: 'Streak harian, rencana baca, dan riwayat aktivitas membantu kamu kembali setiap hari.',
            streakLabel: 'Contoh streak 5 dari 7 hari',
            days: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
        },
        deepDive: {
            title: 'Deep Dive',
            body: 'Analisis lebih dalam untuk buku pilihan: konteks, kritik, dan cara menerapkannya.',
            cta: 'Khusus member',
        },
    },
    appPreview: {
        kicker: 'Lihat aplikasinya',
        title: 'Begini rasanya membaca di Readora',
        body: 'Tampilan asli aplikasi: dari memilih buku, mendengarkan, sampai bertanya ke Libbi.',
        screenshotAlt: (title: string) => `Tampilan aplikasi Readora: ${title}`,
    },
    steps: {
        kicker: 'Cara kerja',
        title: 'Dari judul buku ke gagasan yang menempel',
        items: [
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
        ],
    },
    pricing: {
        kicker: 'Paket member',
        title: 'Pilih paket, bandingkan harganya',
        body: 'Semua paket membuka ringkasan, audio, dan Libbi. Bedanya hanya lama akses dan jumlah akun.',
        trustPoints: {
            refund: 'Garansi refund 7 hari',
            payment: 'Pembayaran aman lewat SingaPay',
            noAutoRenew: 'Tanpa perpanjangan otomatis',
            tokens: 'Token Libbi tanpa masa berlaku',
        },
    },
    testimonials: {
        ariaLabel: 'Testimoni pembaca',
        kicker: 'Kata pembaca',
        title: 'Dibaca di sela rutinitas',
    },
    posts: {
        kicker: 'Dari blog',
        title: 'Bacaan pendek tentang kebiasaan membaca',
        allArticles: 'Semua artikel',
    },
    faq: {
        kicker: 'FAQ',
        title: 'Yang sering ditanyakan',
        body: 'Belum terjawab? Hubungi kami lewat kontak di aplikasi.',
    },
    download: {
        kicker: 'Mulai hari ini',
        title: 'Satu buku baru, setiap perjalanan pulang',
        body: 'Unduh Readora dan baca ringkasan pertamamu gratis.',
        qrHint: 'Buka dari laptop? Pindai dengan kamera HP.',
        qrAlt: (store: string) => `Kode QR untuk mengunduh Readora di ${store}`,
    },
    affiliate: {
        kicker: 'Program afiliasi',
        title: (commission: number) =>
            `Ajak teman membaca, dapat komisi ${commission}%`,
        body: (commission: number) =>
            `Setiap teman yang membeli paket lewat kodemu memberimu komisi ${commission}% dari harga yang dibayar.`,
        cta: 'Gabung dari aplikasi',
        steps: [
            'Daftar afiliasi dari menu Profil di aplikasi',
            'Bagikan kode atau tautan referral kamu',
            'Komisi bisa ditarik setelah 7 hari',
        ],
    },
};

export type LandingCopy = typeof id;

export const landingCopy: Record<PublicLocale, LandingCopy> = {
    id,
    en: {
        head: {
            title: 'Book summaries in text and audio',
        },
        hero: {
            badge: 'New',
            badgeText: "Ask Libbi, Readora's AI assistant, about any book",
            headline: ['The', 'best', 'books,', 'distilled.', 'Just'],
            rotatingWords: ['read.', 'listen.', 'ask.'],
            lastListSeparator: ', or ',
            lead: (durations: string) =>
                `Book summaries in ${durations} minutes. Read the text, listen to the narration, then save the ideas you want to remember.`,
            download: 'Download free',
            seePlans: 'See membership plans',
            durationLabel: 'Length',
            durationNote: 'length options per book',
            formatLabel: 'Format',
            formatValue: 'Text + audio',
            formatNote: 'for every summary',
            languageLabel: 'Languages',
            languageValue: '3 languages',
            languageNote: 'Indonesia, English, Melayu',
            playingTitle: (title: string) =>
                `The Readora app playing the summary of ${title}`,
            playingFallback: 'The Readora app playing an audio summary',
            fallbackTitle: 'Featured summary',
            summaryLength: (minutes: number) => `${minutes}-minute summary`,
            chapter: 'Chapter 2',
            minutes: (minutes: number) => `${minutes} minutes`,
            words: (count: string) => `± ${count} words`,
            streakTitle: '12-day streak',
            streakNote: 'reading every morning',
            askTitle: 'Ask Libbi',
            askNote: "What's the key idea of chapter 2?",
        },
        shelf: {
            ariaLabel: 'Sample books on Readora',
            caption: 'Choose from a shelf that grows every week',
        },
        categories: {
            kicker: 'Categories',
            title: 'Explore shelves that match your interests',
            body: 'From careers and finance to health and fiction, pick the topic you need right now.',
            summaries: (count: number, formatted: string) =>
                count === 1 ? `${formatted} summary` : `${formatted} summaries`,
        },
        forWhom: {
            kicker: "Who it's for",
            title: 'Made for people who keep learning, however busy they are',
            audiences: {
                commuters: {
                    title: 'Professionals on the move',
                    body: 'Listen to summaries on the train, the bus, or a ride home. Travel time becomes learning time.',
                    tag: '5-minute audio',
                },
                students: {
                    title: 'University and school students',
                    body: 'Grasp the ideas of many books quickly, then save highlights and flashcards to review.',
                    tag: 'Highlights & flashcards',
                },
                families: {
                    title: 'Parents and families',
                    body: 'One Family plan for 4 accounts, each with its own shelf and progress.',
                    tag: 'Family plan',
                },
            },
        },
        features: {
            kicker: 'Features',
            title: 'One book, three ways to understand it',
            body: 'Readora fits each summary to the time you have, then helps you remember it.',
            duration: {
                title: 'Pick a length that fits your time',
                body: 'A short version for the main ideas, a longer one for examples from every chapter.',
                groupLabel: 'Summary length',
                option: (minutes: number) => `${minutes} min`,
                wordsFor: (minutes: number) => `words for ${minutes} minutes`,
            },
            libbi: {
                title: 'Ask Libbi about the book',
                body: 'An AI assistant that answers from the summary and shows you the chapter.',
                chatLabel: 'Sample conversation with Libbi',
                question: "What's the key idea of chapter 2 of this book?",
                answer: "Chapter 2 asks you to slow your breathing before you decide anything, so your reaction doesn't get ahead of your thinking.",
                source: 'Source: Chapter 2',
                followUp: 'Give me one exercise for tomorrow morning.',
            },
            audio: {
                title: 'Listen on the go',
                body: 'Every length comes with audio narration, in a different voice for each language.',
            },
            languages: {
                title: 'Three languages',
            },
            highlight: {
                title: 'Highlight what matters',
                quoteStart: 'Small habits, repeated, are',
                quoteMarked: 'stronger than big intentions',
                quoteEnd: 'that keep getting put off.',
                note: 'Highlights are saved as notes and flashcards.',
            },
            rhythm: {
                title: 'Keep your reading rhythm',
                body: 'Daily streaks, reading plans, and activity history help you come back every day.',
                streakLabel: 'Sample streak of 5 out of 7 days',
                days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            },
            deepDive: {
                title: 'Deep Dive',
                body: 'Deeper analysis of selected books: context, critique, and how to put them into practice.',
                cta: 'Members only',
            },
        },
        appPreview: {
            kicker: 'See the app',
            title: 'This is what reading on Readora feels like',
            body: 'Real screens from the app: from picking a book and listening to asking Libbi.',
            screenshotAlt: (title: string) => `Readora app screen: ${title}`,
        },
        steps: {
            kicker: 'How it works',
            title: 'From a book title to ideas that stick',
            items: [
                {
                    title: 'Pick a book',
                    body: 'Search by title, author, or the category you need right now.',
                },
                {
                    title: 'Read or listen',
                    body: 'Choose a summary length, then pick up in the same chapter anytime.',
                },
                {
                    title: 'Save and review',
                    body: "Highlight sentences, make flashcards, and ask Libbi when something isn't clear.",
                },
            ],
        },
        pricing: {
            kicker: 'Membership plans',
            title: 'Pick a plan, compare the prices',
            body: 'Every plan unlocks summaries, audio, and Libbi. The only differences are how long you get access and how many accounts.',
            trustPoints: {
                refund: '7-day refund guarantee',
                payment: 'Secure payment via SingaPay',
                noAutoRenew: 'No automatic renewal',
                tokens: 'Libbi tokens never expire',
            },
        },
        testimonials: {
            ariaLabel: 'Reader testimonials',
            kicker: 'What readers say',
            title: 'Read in the gaps of a busy day',
        },
        posts: {
            kicker: 'From the blog',
            title: 'Short reads on reading habits',
            allArticles: 'All articles',
        },
        faq: {
            kicker: 'FAQ',
            title: 'Frequently asked questions',
            body: 'Still have a question? Contact us through the app.',
        },
        download: {
            kicker: 'Start today',
            title: 'A new book on every ride home',
            body: 'Download Readora and read your first summary for free.',
            qrHint: 'On a laptop? Scan with your phone camera.',
            qrAlt: (store: string) => `QR code to download Readora on ${store}`,
        },
        affiliate: {
            kicker: 'Affiliate program',
            title: (commission: number) =>
                `Invite friends to read, earn ${commission}% commission`,
            body: (commission: number) =>
                `Every friend who buys a plan with your code earns you ${commission}% of the price they pay.`,
            cta: 'Join from the app',
            steps: [
                'Sign up as an affiliate from the Profile menu in the app',
                'Share your referral code or link',
                'Withdraw your commission after 7 days',
            ],
        },
    },
    ms: {
        head: {
            title: 'Ringkasan buku dalam teks dan audio',
        },
        hero: {
            badge: 'Baharu',
            badgeText: 'Tanya isi buku kepada Libbi, pembantu AI Readora',
            headline: ['Intipati', 'buku', 'terbaik,', 'hanya', 'dengan'],
            rotatingWords: ['membaca.', 'mendengar.', 'bertanya.'],
            lastListSeparator: ' atau ',
            lead: (durations: string) =>
                `Ringkasan buku dalam ${durations} minit. Baca teksnya, dengar naratifnya, kemudian simpan idea yang ingin anda ingat.`,
            download: 'Muat turun percuma',
            seePlans: 'Lihat pakej keahlian',
            durationLabel: 'Tempoh',
            durationNote: 'pilihan tempoh bagi setiap buku',
            formatLabel: 'Format',
            formatValue: 'Teks + audio',
            formatNote: 'untuk setiap ringkasan',
            languageLabel: 'Bahasa',
            languageValue: '3 bahasa',
            languageNote: 'Indonesia, English, Melayu',
            playingTitle: (title: string) =>
                `Aplikasi Readora sedang memainkan ringkasan ${title}`,
            playingFallback:
                'Aplikasi Readora sedang memainkan ringkasan audio',
            fallbackTitle: 'Ringkasan pilihan',
            summaryLength: (minutes: number) => `ringkasan ${minutes} minit`,
            chapter: 'Bab 2',
            minutes: (minutes: number) => `${minutes} minit`,
            words: (count: string) => `± ${count} perkataan`,
            streakTitle: 'Streak 12 hari',
            streakNote: 'membaca setiap pagi',
            askTitle: 'Tanya Libbi',
            askNote: 'Apakah inti bab 2?',
        },
        shelf: {
            ariaLabel: 'Contoh buku di Readora',
            caption: 'Pilih daripada rak yang terus bertambah setiap minggu',
        },
        categories: {
            kicker: 'Kategori',
            title: 'Terokai rak mengikut minat anda',
            body: 'Daripada kerjaya dan kewangan hingga kesihatan dan fiksyen, pilih topik yang anda perlukan.',
            summaries: (_count: number, formatted: string) =>
                `${formatted} ringkasan`,
        },
        forWhom: {
            kicker: 'Untuk siapa',
            title: 'Dibina untuk mereka yang mahu terus belajar, walaupun sibuk',
            audiences: {
                commuters: {
                    title: 'Pekerja yang kerap dalam perjalanan',
                    body: 'Dengar ringkasan dalam LRT, bas atau e-hailing. Masa perjalanan bertukar menjadi masa belajar.',
                    tag: 'Audio 5 minit',
                },
                students: {
                    title: 'Pelajar universiti dan sekolah',
                    body: 'Fahami idea daripada banyak buku dengan pantas, kemudian simpan sorotan dan kad imbas untuk diulang kaji.',
                    tag: 'Sorotan & kad imbas',
                },
                families: {
                    title: 'Ibu bapa dan keluarga',
                    body: 'Satu pakej Keluarga untuk 4 akaun, dengan rak dan kemajuan masing-masing.',
                    tag: 'Pakej Keluarga',
                },
            },
        },
        features: {
            kicker: 'Ciri',
            title: 'Satu buku, tiga cara untuk memahaminya',
            body: 'Readora menyesuaikan ringkasan dengan masa yang anda ada, kemudian membantu anda mengingatinya.',
            duration: {
                title: 'Pilih tempoh mengikut masa anda',
                body: 'Versi ringkas untuk idea utama, versi panjang untuk contoh dalam setiap bab.',
                groupLabel: 'Tempoh ringkasan',
                option: (minutes: number) => `${minutes} minit`,
                wordsFor: (minutes: number) =>
                    `perkataan untuk ${minutes} minit`,
            },
            libbi: {
                title: 'Tanya Libbi tentang buku itu',
                body: 'Pembantu AI yang menjawab berdasarkan isi ringkasan dan menunjukkan babnya.',
                chatLabel: 'Contoh perbualan dengan Libbi',
                question: 'Apakah inti bab 2 buku ini?',
                answer: 'Bab 2 mengajak anda memperlahankan nafas sebelum membuat keputusan, supaya reaksi tidak mendahului fikiran.',
                source: 'Sumber: Bab 2',
                followUp: 'Beri satu latihan untuk esok pagi.',
            },
            audio: {
                title: 'Dengar semasa dalam perjalanan',
                body: 'Setiap tempoh mempunyai naratif audio dengan suara yang berbeza bagi setiap bahasa.',
            },
            languages: {
                title: 'Tiga bahasa',
            },
            highlight: {
                title: 'Sorot perkara penting',
                quoteStart: 'Tabiat kecil yang diulang',
                quoteMarked: 'lebih kuat daripada niat besar',
                quoteEnd: 'yang ditangguhkan.',
                note: 'Sorotan disimpan sebagai nota dan kad imbas.',
            },
            rhythm: {
                title: 'Kekalkan rentak membaca',
                body: 'Streak harian, rancangan bacaan dan sejarah aktiviti membantu anda kembali setiap hari.',
                streakLabel: 'Contoh streak 5 daripada 7 hari',
                days: ['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Ahd'],
            },
            deepDive: {
                title: 'Deep Dive',
                body: 'Analisis lebih mendalam untuk buku pilihan: konteks, kritikan dan cara mengamalkannya.',
                cta: 'Khas untuk ahli',
            },
        },
        appPreview: {
            kicker: 'Lihat aplikasinya',
            title: 'Beginilah rasanya membaca di Readora',
            body: 'Paparan sebenar aplikasi: daripada memilih buku, mendengar, hingga bertanya kepada Libbi.',
            screenshotAlt: (title: string) =>
                `Paparan aplikasi Readora: ${title}`,
        },
        steps: {
            kicker: 'Cara ia berfungsi',
            title: 'Daripada judul buku kepada idea yang melekat',
            items: [
                {
                    title: 'Pilih buku',
                    body: 'Cari mengikut judul, penulis atau kategori yang anda perlukan.',
                },
                {
                    title: 'Baca atau dengar',
                    body: 'Pilih tempoh ringkasan, kemudian sambung di bab yang sama bila-bila masa.',
                },
                {
                    title: 'Simpan dan ulang kaji',
                    body: 'Sorot ayat, buat kad imbas dan tanya Libbi apabila ada yang kurang jelas.',
                },
            ],
        },
        pricing: {
            kicker: 'Pakej keahlian',
            title: 'Pilih pakej, bandingkan harganya',
            body: 'Semua pakej membuka akses kepada ringkasan, audio dan Libbi. Bezanya hanya tempoh akses dan bilangan akaun.',
            trustPoints: {
                refund: 'Jaminan bayaran balik 7 hari',
                payment: 'Pembayaran selamat melalui SingaPay',
                noAutoRenew: 'Tiada pembaharuan automatik',
                tokens: 'Token Libbi tiada tarikh luput',
            },
        },
        testimonials: {
            ariaLabel: 'Testimoni pembaca',
            kicker: 'Kata pembaca',
            title: 'Dibaca di celah-celah rutin harian',
        },
        posts: {
            kicker: 'Dari blog',
            title: 'Bacaan ringkas tentang tabiat membaca',
            allArticles: 'Semua artikel',
        },
        faq: {
            kicker: 'Soalan Lazim',
            title: 'Soalan yang kerap ditanya',
            body: 'Belum terjawab? Hubungi kami melalui aplikasi.',
        },
        download: {
            kicker: 'Mulakan hari ini',
            title: 'Satu buku baharu, setiap perjalanan pulang',
            body: 'Muat turun Readora dan baca ringkasan pertama anda secara percuma.',
            qrHint: 'Buka dari komputer riba? Imbas dengan kamera telefon.',
            qrAlt: (store: string) =>
                `Kod QR untuk memuat turun Readora di ${store}`,
        },
        affiliate: {
            kicker: 'Program afiliasi',
            title: (commission: number) =>
                `Ajak rakan membaca, dapatkan komisen ${commission}%`,
            body: (commission: number) =>
                `Setiap rakan yang membeli pakej melalui kod anda memberi anda komisen ${commission}% daripada harga yang dibayar.`,
            cta: 'Sertai melalui aplikasi',
            steps: [
                'Daftar sebagai afiliasi melalui menu Profil dalam aplikasi',
                'Kongsi kod atau pautan rujukan anda',
                'Komisen boleh dikeluarkan selepas 7 hari',
            ],
        },
    },
};
