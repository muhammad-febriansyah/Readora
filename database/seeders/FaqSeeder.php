<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * Questions readers ask about Readora, in every content language. Safe in production: it removes
 * the "Pertanyaan contoh?" placeholders and only adds questions that are not there yet, so answers
 * an admin edited stay. Review the answers about payment, refunds, and tokens before going live.
 */
class FaqSeeder extends Seeder
{
    /**
     * @var list<array{category: string, question: array<string, string>, answer: array<string, string>}>
     */
    private const array FAQS = [
        ['category' => 'general', 'question' => ['id' => 'Apa itu Readora?', 'en' => 'What is Readora?', 'ms' => 'Apakah itu Readora?'], 'answer' => ['id' => 'Readora adalah aplikasi ringkasan buku dalam teks dan audio. Kamu bisa memilih durasi 3, 5, atau 10 menit, menyimpan sorotan, dan bertanya ke Libbi tentang isi buku.', 'en' => 'Readora is a book summary app in text and audio. Choose a 3, 5, or 10 minute summary, save highlights, and ask Libbi about the book.', 'ms' => 'Readora ialah aplikasi ringkasan buku dalam teks dan audio. Pilih tempoh 3, 5 atau 10 minit, simpan sorotan dan tanya Libbi tentang isi buku.']],
        ['category' => 'general', 'question' => ['id' => 'Apa bedanya ringkasan 3, 5, dan 10 menit?', 'en' => 'What is the difference between the 3, 5, and 10 minute summaries?', 'ms' => 'Apakah beza ringkasan 3, 5 dan 10 minit?'], 'answer' => ['id' => 'Versi 3 menit berisi gagasan utama. Versi 5 menit menambahkan contoh di setiap bab, dan versi 10 menit membahas bab demi bab lebih dalam.', 'en' => 'The 3 minute version covers the main ideas. The 5 minute version adds examples for each chapter, and the 10 minute version goes chapter by chapter.', 'ms' => 'Versi 3 minit merangkumi idea utama. Versi 5 minit menambah contoh setiap bab dan versi 10 minit membincangkan bab demi bab.']],
        ['category' => 'general', 'question' => ['id' => 'Apakah semua ringkasan ada versi audionya?', 'en' => 'Does every summary have audio?', 'ms' => 'Adakah semua ringkasan mempunyai audio?'], 'answer' => ['id' => 'Ya. Setiap ringkasan yang terbit punya versi audio dengan narasi yang berbeda untuk setiap bahasa, dan posisi terakhir kamu tersimpan otomatis.', 'en' => 'Yes. Every published summary has audio narrated for each language, and your last position is saved automatically.', 'ms' => 'Ya. Setiap ringkasan yang diterbitkan mempunyai audio untuk setiap bahasa dan kedudukan terakhir anda disimpan secara automatik.']],
        ['category' => 'general', 'question' => ['id' => 'Bahasa apa saja yang tersedia?', 'en' => 'Which languages are available?', 'ms' => 'Bahasa apakah yang tersedia?'], 'answer' => ['id' => 'Indonesia, English, dan Melayu. Aplikasi mengikuti bahasa ponsel, dan kamu bisa menggantinya di pengaturan.', 'en' => 'Indonesian, English, and Malay. The app follows your phone language, and you can change it in settings.', 'ms' => 'Bahasa Indonesia, Inggeris dan Melayu. Aplikasi mengikut bahasa telefon dan boleh ditukar dalam tetapan.']],
        ['category' => 'general', 'question' => ['id' => 'Apa itu Libbi?', 'en' => 'What is Libbi?', 'ms' => 'Apakah itu Libbi?'], 'answer' => ['id' => 'Libbi adalah asisten AI yang menjawab pertanyaan berdasarkan isi buku dan menunjukkan bab sumbernya. Member mendapat kuota tanya harian.', 'en' => 'Libbi is an AI assistant that answers from the book and shows the chapter it used. Members get a daily question allowance.', 'ms' => 'Libbi ialah pembantu AI yang menjawab berdasarkan isi buku dan menunjukkan bab sumbernya. Ahli mendapat kuota soalan harian.']],
        ['category' => 'membership', 'question' => ['id' => 'Metode pembayaran apa saja yang bisa dipakai?', 'en' => 'Which payment methods can I use?', 'ms' => 'Kaedah pembayaran apakah yang boleh digunakan?'], 'answer' => ['id' => 'Pembayaran diproses SingaPay. Kamu bisa membayar dengan QRIS, transfer virtual account bank, dan e-wallet yang tersedia di halaman pembayaran.', 'en' => 'Payments are handled by SingaPay. Pay with QRIS, bank virtual accounts, or the e-wallets shown on the payment page.', 'ms' => 'Pembayaran diuruskan oleh SingaPay. Bayar dengan QRIS, akaun maya bank atau e-dompet yang dipaparkan.']],
        ['category' => 'membership', 'question' => ['id' => 'Apakah paket diperpanjang otomatis?', 'en' => 'Does my plan renew automatically?', 'ms' => 'Adakah pelan diperbaharui secara automatik?'], 'answer' => ['id' => 'Tidak. Setiap pembayaran berlaku untuk satu periode. Kami akan mengingatkan sebelum masa aktifmu habis.', 'en' => 'No. Each payment covers one period, and we remind you before it ends.', 'ms' => 'Tidak. Setiap pembayaran untuk satu tempoh dan kami akan mengingatkan sebelum tamat.']],
        ['category' => 'membership', 'question' => ['id' => 'Bagaimana cara mengundang keluarga di paket Keluarga?', 'en' => 'How do I invite my family on the Family plan?', 'ms' => 'Bagaimana menjemput keluarga dalam pelan Keluarga?'], 'answer' => ['id' => 'Buka halaman membership di aplikasi, lalu bagikan kode undangan ke anggota keluarga. Setiap anggota memakai akunnya sendiri dengan progres terpisah.', 'en' => 'Open the membership page in the app and share the invite codes. Each member uses their own account with separate progress.', 'ms' => 'Buka halaman keahlian dalam aplikasi dan kongsi kod jemputan. Setiap ahli menggunakan akaun sendiri.']],
        ['category' => 'membership', 'question' => ['id' => 'Bagaimana kalau saya ingin refund?', 'en' => 'How do I ask for a refund?', 'ms' => 'Bagaimana untuk meminta bayaran balik?'], 'answer' => ['id' => 'Ajukan dari halaman pesanan dalam 7 hari setelah pembayaran. Tim kami meninjau setiap pengajuan dan membalas dalam 2 hari kerja.', 'en' => 'Request it from the order page within 7 days of paying. Our team reviews every request and replies within 2 working days.', 'ms' => 'Mohon dari halaman pesanan dalam masa 7 hari selepas pembayaran. Pasukan kami akan membalas dalam 2 hari bekerja.']],
        ['category' => 'membership', 'question' => ['id' => 'Apa itu token Libbi?', 'en' => 'What are Libbi tokens?', 'ms' => 'Apakah token Libbi?'], 'answer' => ['id' => 'Token dipakai untuk bertanya ke Libbi setelah kuota harian habis. Token bisa dibeli kapan saja dan tidak punya masa berlaku.', 'en' => 'Tokens let you keep asking Libbi after the daily allowance runs out. Buy them any time; they never expire.', 'ms' => 'Token digunakan untuk terus bertanya kepada Libbi selepas kuota harian habis. Token tidak tamat tempoh.']],
    ];

    public function run(): void
    {
        Faq::query()->whereJsonContains('question->id', 'Pertanyaan contoh?')->delete();

        $savedQuestions = Faq::query()->get()->map(fn (Faq $faq): ?string => $faq->question['id'] ?? null)->filter()->all();

        foreach (self::FAQS as $position => $faq) {
            if (in_array($faq['question']['id'], $savedQuestions, true)) {
                continue;
            }

            Faq::query()->create([...$faq, 'is_active' => true, 'sort_order' => $position + 1]);
        }
    }
}
