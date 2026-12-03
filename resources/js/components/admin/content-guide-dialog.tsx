import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    AudioLines,
    BookPlus,
    CircleHelp,
    FileText,
    Info,
    Languages,
    Lightbulb,
    ListChecks,
    PenLine,
    Send,
    Sparkles,
    Upload,
    UserRound,
    WandSparkles,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { create as createBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { index as summariesIndex } from '@/actions/App/Http/Controllers/Admin/SummaryLibraryController';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';

type GuideStep = {
    icon: LucideIcon;
    title: string;
    body: ReactNode;
};

type GuideTab = {
    id: 'book' | 'summary' | 'publish';
    label: string;
    icon: LucideIcon;
    intro: string;
    steps: GuideStep[];
    tip: ReactNode;
};

const TABS: GuideTab[] = [
    {
        id: 'book',
        label: 'Buat buku',
        icon: BookPlus,
        intro: 'Buku dibuat lewat wizard 4 langkah. Data bisa diubah kapan saja dari halaman edit buku.',
        steps: [
            {
                icon: BookPlus,
                title: 'Buka Tambah buku',
                body: (
                    <>
                        Klik tombol <strong>Tambah buku</strong> di kanan atas
                        halaman Buku.
                    </>
                ),
            },
            {
                icon: Upload,
                title: 'Langkah 1 — Info buku',
                body: 'Isi penulis dan pilih kategori (wajib). Subkategori, rating, dan slug opsional. Unggah cover rasio 2:3 dengan klik atau tarik gambar ke kotak cover.',
            },
            {
                icon: Languages,
                title: 'Langkah 2 — Konten per bahasa',
                body: 'Isi judul minimal di satu bahasa (bendera di tab menandai bahasanya). Lengkapi ringkasan singkat, "Buku ini untuk kamu yang…", poin belajar, dan tag. Isian ini juga dipakai AI saat menulis ringkasan.',
            },
            {
                icon: ListChecks,
                title: 'Langkah 3 — Publikasi',
                body: 'Pilih akses (gratis/premium), tier, serta tanda buku pilihan atau populer. Buku selalu dibuat sebagai draft dan baru bisa terbit setelah ada ringkasan terbit.',
            },
            {
                icon: UserRound,
                title: 'Bio penulis dan buku terkait otomatis',
                body: 'Bio diambil dari profil penulis di menu Penulis, jadi cukup diisi sekali per penulis. Buku terkait dipilih otomatis dari penulis, subkategori, dan kategori yang sama.',
            },
        ],
        tip: 'Tekan Enter di langkah 1 dan 2 untuk lanjut ke langkah berikutnya. Kalau ada isian yang ditolak, wizard langsung membuka langkah yang perlu diperbaiki.',
    },
    {
        id: 'summary',
        label: 'Buat ringkasan',
        icon: FileText,
        intro: 'Setelah buku disimpan, langkah 4 membuka pilihan ringkasan. Bisa juga dari menu Ringkasan → Buat ringkasan, atau tombol "Buat sekaligus" di halaman buku.',
        steps: [
            {
                icon: ListChecks,
                title: 'Pilih jenis, panjang, dan bahasa',
                body: 'Pilih "Teks saja" (panjang diatur lewat jumlah bab dan kedalaman) atau "Teks + voice" (panjang diatur lewat durasi dengar, lalu pilih suara dan gaya bicara per bahasa). Setelah itu pilih bendera bahasa, boleh lebih dari satu. Kalau judul bahasa itu belum diisi, judul asli dipakai dulu.',
            },
            {
                icon: WandSparkles,
                title: 'Tulis dengan AI',
                body: 'AI menulis draf untuk setiap durasi × bahasa, lalu menyimpannya sebagai ringkasan berstatus draft. Tambahkan catatan (poin penting atau kerangka bab) supaya hasilnya lebih tepat. Ringkasan yang sudah punya teks tidak akan ditimpa.',
            },
            {
                icon: PenLine,
                title: 'Atau tulis manual',
                body: 'Durasi dibuat, lalu editor ringkasan pertama langsung terbuka. Tulis per bab: judul bab dan isinya, dengan target kata di sidebar.',
            },
            {
                icon: Sparkles,
                title: 'Draf AI di editor',
                body: 'Sebelum menulis, AI mencatat apa yang ia ketahui tentang buku itu. Di panel Draf AI, lihat seberapa kenal AI dengan bukunya, lalu buka "Cek fakta" untuk memeriksa nama, angka, dan kisah yang disebut AI. Klik "Pakai draf", periksa, lalu Simpan ringkasan.',
            },
            {
                icon: FileText,
                title: 'Pantau di menu Ringkasan',
                body: 'Semua versi ringkasan dari semua buku ada di satu tabel, lengkap dengan status, voice, dan status AI. Tab "Buku tanpa ringkasan" menunjukkan buku yang belum dikerjakan.',
            },
        ],
        tip: 'Selalu baca ulang hasil AI: cek fakta, nama tokoh, dan angka sebelum menerbitkan. AI diminta tidak mengarang kutipan, tapi tetap bisa keliru.',
    },
    {
        id: 'publish',
        label: 'Voice & terbit',
        icon: Send,
        intro: 'Ringkasan yang sudah ditinjau bisa diberi voice AI lalu diterbitkan agar muncul di aplikasi.',
        steps: [
            {
                icon: AudioLines,
                title: 'Buat voice',
                body: 'Kalau memilih "Teks + voice" dengan AI, voice dibuat otomatis begitu teks jadi, memakai suara dan gaya bicara yang dipilih. Voice juga bisa dibuat dari panel Voice AI di editor ringkasan (teks harus sudah disimpan).',
            },
            {
                icon: Info,
                title: 'Kalau teks diubah',
                body: 'Voice yang sudah jadi ditandai "Perlu dibuat ulang". Buat ulang voice supaya audio sesuai teks terbaru.',
            },
            {
                icon: Send,
                title: 'Terbitkan ringkasan',
                body: 'Ubah status ringkasan ke Terbit lalu simpan. Jika voice diwajibkan di pengaturan, voice harus siap dulu.',
            },
            {
                icon: BookPlus,
                title: 'Terbitkan buku',
                body: 'Buka halaman edit buku, ubah status ke Terbit, lalu Simpan buku. Buku hanya bisa terbit kalau minimal satu ringkasannya sudah terbit.',
            },
            {
                icon: Sparkles,
                title: 'Deep Dive (opsional)',
                body: 'Di halaman buku, bagian Deep Dive AI membuat analisis lanjutan khusus member dari ringkasan yang sudah terbit. Tinjau, lalu terbitkan.',
            },
        ],
        tip: 'Fitur AI (draf, voice, Deep Dive, Libbi) aktif otomatis kalau OPENAI_API_KEY ada di file .env, asalkan queue worker menyala (composer run dev).',
    },
];

export function ContentGuideDialog({
    initialTab = 'book',
}: {
    initialTab?: GuideTab['id'];
}) {
    const [activeTab, setActiveTab] = useState<GuideTab['id']>(initialTab);
    const tab = TABS.find((item) => item.id === activeTab) ?? TABS[0];

    return (
        <Dialog onOpenChange={(open) => open && setActiveTab(initialTab)}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="h-11 rounded-full bg-card px-5 shadow-none"
                >
                    <CircleHelp />
                    Panduan
                </Button>
            </DialogTrigger>
            <DialogContent className="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-4xl">
                <Tabs
                    value={activeTab}
                    onValueChange={(value) =>
                        setActiveTab(value as GuideTab['id'])
                    }
                    className="flex min-h-0 flex-1 flex-col gap-0"
                >
                    <div className="border-b border-border p-6 pb-4">
                        <DialogTitle className="text-lg">
                            Panduan membuat buku dan ringkasan
                        </DialogTitle>
                        <DialogDescription className="mt-1">
                            Alur lengkap dari menambah buku sampai ringkasan
                            terbit dengan voice.
                        </DialogDescription>
                        <TabsList
                            aria-label="Topik panduan"
                            className="mt-4 h-auto! flex-wrap justify-start gap-2 bg-transparent p-0"
                        >
                            {TABS.map((item, index) => (
                                <TabsTrigger
                                    key={item.id}
                                    value={item.id}
                                    className="group/guide h-10 flex-none gap-2 rounded-full border-0 bg-background px-4 text-muted-foreground shadow-none! hover:bg-accent data-[state=active]:bg-primary data-[state=active]:text-primary-foreground dark:data-[state=active]:border-transparent dark:data-[state=active]:bg-primary dark:data-[state=active]:text-primary-foreground"
                                >
                                    <Badge
                                        variant="secondary"
                                        className="size-5 rounded-full bg-card p-0 font-semibold group-data-[state=active]/guide:bg-primary-foreground/20 group-data-[state=active]/guide:text-primary-foreground"
                                    >
                                        {index + 1}
                                    </Badge>
                                    {item.label}
                                </TabsTrigger>
                            ))}
                        </TabsList>
                    </div>

                    {TABS.map((item) => (
                        <TabsContent
                            key={item.id}
                            value={item.id}
                            className="grid min-h-0 gap-5 overflow-y-auto p-6"
                        >
                            <p className="text-sm text-muted-foreground">
                                {item.intro}
                            </p>

                            <ol className="grid gap-3">
                                {item.steps.map((step, index) => (
                                    <li
                                        key={step.title}
                                        className="flex gap-4 rounded-2xl bg-background p-4"
                                    >
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                                            <step.icon
                                                className="size-5"
                                                aria-hidden
                                            />
                                        </span>
                                        <span className="min-w-0">
                                            <span className="flex items-center gap-2 text-sm font-semibold">
                                                <span className="text-xs text-muted-foreground tabular-nums">
                                                    {String(index + 1).padStart(
                                                        2,
                                                        '0',
                                                    )}
                                                </span>
                                                {step.title}
                                            </span>
                                            <span className="mt-1 block text-sm leading-relaxed text-muted-foreground">
                                                {step.body}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ol>

                            <Alert className="rounded-2xl border-amber-200 bg-amber-50 text-amber-900">
                                <Lightbulb />
                                <AlertDescription className="leading-relaxed text-amber-900">
                                    {item.tip}
                                </AlertDescription>
                            </Alert>
                        </TabsContent>
                    ))}

                    <div className="flex flex-wrap items-center justify-end gap-2 border-t border-border p-4">
                        {tab.id === 'summary' ? (
                            <Button
                                asChild
                                className="rounded-full shadow-none"
                            >
                                <Link href={summariesIndex()}>
                                    <FileText />
                                    Buka menu Ringkasan
                                </Link>
                            </Button>
                        ) : (
                            <Button
                                asChild
                                className="rounded-full shadow-none"
                            >
                                <Link href={createBook()}>
                                    <BookPlus />
                                    Mulai tambah buku
                                </Link>
                            </Button>
                        )}
                    </div>
                </Tabs>
            </DialogContent>
        </Dialog>
    );
}
