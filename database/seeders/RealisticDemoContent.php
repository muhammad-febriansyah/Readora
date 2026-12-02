<?php

namespace Database\Seeders;

/**
 * Text used by RealisticDemoSeeder: names, comments, questions, and marketing copy that read like real data.
 */
trait RealisticDemoContent
{
    /**
     * @var list<string>
     */
    private const array FIRST_NAMES = [
        'Ayu', 'Rizky', 'Dewi', 'Fajar', 'Putri', 'Andi', 'Sinta', 'Bagus', 'Nadia', 'Yoga',
        'Intan', 'Rangga', 'Mega', 'Dimas', 'Laras', 'Hendra', 'Citra', 'Arif', 'Wulan', 'Reza',
        'Anisa', 'Galih', 'Fitri', 'Bima', 'Rina', 'Adit', 'Salsa', 'Ilham', 'Tiara', 'Fikri',
        'Nurul', 'Hafiz', 'Siti', 'Amir', 'Aisyah', 'Haziq', 'Farah', 'Danish', 'Liyana', 'Irfan',
        'Kevin', 'Melati', 'Teguh', 'Ratna', 'Johan', 'Indah', 'Yusuf', 'Sekar', 'Wahyu', 'Kirana',
        'Gilang', 'Annisa', 'Rafi', 'Dinda', 'Eko', 'Vina', 'Agus', 'Maya', 'Bayu', 'Shinta',
    ];

    /**
     * @var list<string>
     */
    private const array LAST_NAMES = [
        'Lestari', 'Pratama', 'Saputra', 'Wulandari', 'Hidayat', 'Kurniawan', 'Permata', 'Santoso', 'Rahmawati', 'Nugroho',
        'Siregar', 'Nasution', 'Sihombing', 'Wijaya', 'Halim', 'Gunawan', 'Setiawan', 'Maharani', 'Firmansyah', 'Utami',
        'Hakim', 'Ramadhan', 'Purnama', 'Anggraini', 'Syahputra', 'Rahman', 'Ismail', 'Abdullah', 'Zainal', 'Osman',
        'Kusuma', 'Hartono', 'Tanjung', 'Pane', 'Lubis', 'Sari', 'Puspita', 'Wibowo', 'Susanto', 'Maulana',
    ];

    /**
     * @var list<string>
     */
    private const array COMMENTS = [
        'Ringkasannya pas banget buat dibaca di KRL. Bab 3 paling kena buat saya.',
        'Baru tahu ternyata intinya sesederhana ini. Habis ini mau baca buku lengkapnya.',
        'Versi audionya enak didengar, suaranya tidak terburu-buru.',
        'Saya pakai ringkasan 5 menit tiap pagi sebelum kerja. Sudah dua minggu jalan.',
        'Contoh di bab dua relevan sama kerjaan saya di kantor. Langsung saya catat.',
        'Ada yang sudah coba latihan di akhir ringkasan? Saya coba tiga hari, lumayan terasa.',
        'Bagian tentang kebiasaan kecil itu bikin saya berhenti menunda-nunda.',
        'Bahasanya ringan, cocok buat yang baru mulai baca buku nonfiksi.',
        'Mantap, akhirnya paham kenapa buku ini sering direkomendasikan.',
        'Saya dengarkan sambil masak. Lumayan dapat satu buku seminggu.',
        'Kalau bisa ditambah versi 10 menit untuk buku ini, pasti makin lengkap.',
        'Flashcard dari sorotan bab ini membantu banget buat diingat.',
        'Anak saya yang SMA juga ikut baca. Katanya lebih gampang dipahami.',
        'Poin tentang dana darurat itu reminder yang saya butuhkan bulan ini.',
        'Sudah baca bukunya dulu, ringkasan ini bagus buat mengingat ulang.',
        'Terima kasih Readora, buku ini mengubah cara saya mengatur waktu.',
        'Bab terakhir agak cepat, tapi secara keseluruhan sangat membantu.',
        'Saya tanya Libbi soal bab 4, jawabannya jelas dan ada sumber babnya.',
        'Cocok dibaca sebelum tidur, tidak terlalu berat.',
        'Langsung saya bagikan ke grup kantor. Banyak yang tertarik.',
        'Recommended buat yang lagi belajar atur keuangan dari nol.',
        'Ringkasannya jujur, tidak dilebih-lebihkan. Suka.',
        'Baca versi bahasa Inggris juga buat latihan, membantu sekali.',
        'Bagian studi kasusnya menarik, jadi pengin cari buku lengkapnya.',
    ];

    /**
     * @var list<array{front: string, back: string}>
     */
    private const array FLASHCARDS = [
        ['front' => 'Apa beda tujuan dan sistem?', 'back' => 'Tujuan adalah hasil yang ingin dicapai. Sistem adalah proses harian yang membawa ke sana.'],
        ['front' => 'Empat langkah membentuk kebiasaan?', 'back' => 'Isyarat, keinginan, respons, dan ganjaran.'],
        ['front' => 'Berapa dana darurat yang disarankan?', 'back' => 'Tiga sampai enam kali pengeluaran bulanan, disimpan terpisah dan mudah dicairkan.'],
        ['front' => 'Apa itu bunga majemuk?', 'back' => 'Bunga yang dihitung dari pokok ditambah bunga sebelumnya, sehingga tumbuh makin cepat.'],
        ['front' => 'Kenapa kebiasaan kecil penting?', 'back' => 'Karena mudah diulang setiap hari, dan hasilnya menumpuk dalam jangka panjang.'],
        ['front' => 'Apa arti deep work?', 'back' => 'Kerja dengan fokus penuh tanpa gangguan pada tugas yang menuntut kemampuan berpikir.'],
        ['front' => 'Dikotomi kendali dalam stoikisme?', 'back' => 'Bedakan hal yang bisa kita kendalikan dari yang tidak, lalu fokus pada yang pertama.'],
        ['front' => 'Apa itu efek lingkungan pada kebiasaan?', 'back' => 'Lingkungan yang dirancang dengan baik membuat kebiasaan baik lebih mudah dilakukan.'],
        ['front' => 'Aturan dua menit?', 'back' => 'Mulai kebiasaan baru dengan versi yang bisa selesai dalam dua menit.'],
        ['front' => 'Apa itu inflasi gaya hidup?', 'back' => 'Pengeluaran yang ikut naik setiap kali penghasilan naik, sehingga tabungan tidak bertambah.'],
    ];

    /**
     * @var list<string>
     */
    private const array NOTES = [
        'Coba terapkan blok fokus 90 menit setiap pagi mulai Senin.',
        'Pisahkan rekening tabungan dan rekening belanja bulan ini.',
        'Diskusikan bab ini dengan tim saat rapat mingguan.',
        'Catat tiga hal yang berjalan baik setiap malam selama seminggu.',
        'Kurangi notifikasi ponsel di jam kerja, mulai dari grup yang tidak penting.',
        'Buat daftar pengeluaran tetap dan tidak tetap, lalu bandingkan bulan depan.',
        'Ide untuk presentasi: pakai contoh cerita dari bab 2.',
        'Baca ulang bagian ini sebelum wawancara kerja.',
    ];

    /**
     * @var list<string>
     */
    private const array PLAYLIST_NAMES = [
        'Teman di KRL', 'Keuangan 2026', 'Sebelum tidur', 'Belajar kepemimpinan', 'Produktif di kantor',
        'Bacaan akhir pekan', 'Mindset bisnis', 'Untuk anak-anak', 'Self-care', 'Wajib baca tahun ini',
    ];

    /**
     * @var list<array{title: string, goal: string}>
     */
    private const array READING_PLANS = [
        ['title' => 'Rapikan keuangan pribadi', 'goal' => 'Punya dana darurat tiga bulan sebelum akhir tahun.'],
        ['title' => 'Jadi pemimpin tim yang lebih baik', 'goal' => 'Lebih percaya diri memimpin rapat dan memberi masukan.'],
        ['title' => 'Bangun kebiasaan pagi', 'goal' => 'Bangun lebih awal dan membaca 10 menit setiap hari.'],
        ['title' => 'Persiapan bisnis sampingan', 'goal' => 'Memahami dasar pemasaran dan validasi ide.'],
        ['title' => 'Kesehatan mental', 'goal' => 'Mengelola stres kerja dan tidur lebih teratur.'],
    ];

    /**
     * @var list<string>
     */
    private const array SEARCH_TERMS = [
        'atomic habits', 'psikologi uang', 'keuangan', 'investasi saham', 'stoik', 'filosofi teras', 'produktif',
        'kebiasaan', 'leadership', 'kepemimpinan', 'bisnis', 'marketing', 'self improvement', 'mindset',
        'deep work', 'ikigai', 'menulis', 'komunikasi', 'parenting', 'kesehatan mental', 'sapiens',
        'rich dad poor dad', 'negosiasi', 'public speaking', 'manajemen waktu', 'fiksi indonesia',
        'biografi', 'startup', 'think and grow rich', 'the power of habit', 'atomik', 'keuanga',
    ];

    /**
     * Questions readers ask Libbi, each with an answer that fits any book.
     *
     * @var list<array{question: string, answer: string}>
     */
    private const array LIBBI_EXCHANGES = [
        ['question' => 'Apa inti buku ini dalam tiga poin?', 'answer' => "Tiga gagasan utama dari :title:\n\n1. Perubahan besar dimulai dari langkah kecil yang konsisten.\n2. Lingkungan dan sistem lebih menentukan daripada motivasi sesaat.\n3. Evaluasi rutin membantu kamu tetap di jalur.\n\nMau saya jelaskan salah satunya lebih dalam?"],
        ['question' => 'Beri satu latihan yang bisa saya coba besok pagi.', 'answer' => 'Coba ini besok pagi: sebelum membuka ponsel, tulis satu prioritas utama hari itu di kertas. Lakukan selama tujuh hari, lalu lihat apakah harimu terasa lebih terarah. Latihan ini sejalan dengan bab tentang memulai dari tindakan kecil di :title:.'],
        ['question' => 'Bagian mana yang paling sering disalahpahami dari buku ini?', 'answer' => 'Banyak pembaca mengira :title: menjanjikan hasil cepat. Padahal penulis menekankan proses yang berulang dan sabar. Hasilnya baru terasa setelah beberapa minggu, bukan beberapa hari.'],
        ['question' => 'Buku apa yang cocok dibaca setelah ini?', 'answer' => 'Kalau kamu suka :title:, coba lanjutkan ke buku dengan tema serupa di kategori yang sama. Saya sudah menandai beberapa judul di rak rekomendasi kamu.'],
        ['question' => 'Jelaskan bab 2 dengan bahasa yang lebih sederhana.', 'answer' => 'Bab 2 :title: pada dasarnya bilang begini: jangan menunggu siap untuk mulai. Mulai dulu dengan versi paling kecil, lalu perbaiki sambil jalan. Contohnya, kalau ingin rutin olahraga, mulai dari jalan kaki lima menit.'],
        ['question' => 'Bagaimana menerapkan buku ini di kantor?', 'answer' => 'Di kantor, gagasan :title: bisa dipakai dengan tiga cara: tetapkan satu target harian yang jelas, kurangi gangguan di jam fokus, dan tutup hari dengan evaluasi singkat. Mulai dari satu cara dulu selama seminggu.'],
    ];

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

    /**
     * @var list<array{name: string, role: array<string, string>, quote: array<string, string>, rating: int}>
     */
    private const array TESTIMONIALS = [
        ['name' => 'Dewi Lestari', 'role' => ['id' => 'Karyawan swasta, Jakarta', 'en' => 'Office worker, Jakarta', 'ms' => 'Pekerja swasta, Jakarta'], 'quote' => ['id' => 'Perjalanan pulang pergi naik KRL sekarang jadi waktu belajar. Sebulan ini sudah delapan buku saya selesaikan.', 'en' => 'My train commute is now study time. I finished eight books this month.', 'ms' => 'Perjalanan dengan kereta api kini menjadi masa belajar. Lapan buku selesai bulan ini.'], 'rating' => 5],
        ['name' => 'Rizky Pratama', 'role' => ['id' => 'Founder UMKM kopi, Bandung', 'en' => 'Coffee business owner, Bandung', 'ms' => 'Pengasas perniagaan kopi, Bandung'], 'quote' => ['id' => 'Saya tidak sempat baca buku bisnis tebal. Ringkasan 10 menit cukup buat dapat ide yang langsung saya coba di usaha.', 'en' => 'I never had time for thick business books. Ten minute summaries give me ideas I try the same week.', 'ms' => 'Ringkasan 10 minit cukup untuk idea yang terus saya cuba dalam perniagaan.'], 'rating' => 5],
        ['name' => 'Nurul Aisyah', 'role' => ['id' => 'Guru SMP, Kuala Lumpur', 'en' => 'Teacher, Kuala Lumpur', 'ms' => 'Guru sekolah menengah, Kuala Lumpur'], 'quote' => ['id' => 'Versi bahasa Melayu sangat membantu. Saya sering memakai ringkasannya sebagai bahan diskusi di kelas.', 'en' => 'The Malay version is a big help. I often use summaries to start class discussions.', 'ms' => 'Versi bahasa Melayu sangat membantu. Saya sering menggunakannya untuk perbincangan di kelas.'], 'rating' => 5],
        ['name' => 'Fajar Nugroho', 'role' => ['id' => 'Mahasiswa, Yogyakarta', 'en' => 'University student, Yogyakarta', 'ms' => 'Pelajar universiti, Yogyakarta'], 'quote' => ['id' => 'Flashcard dari sorotan bikin saya ingat isi buku lebih lama. Libbi juga enak buat tanya bagian yang belum paham.', 'en' => 'Flashcards from my highlights help me remember longer, and Libbi is great for the parts I miss.', 'ms' => 'Kad imbas daripada sorotan membantu saya ingat lebih lama.'], 'rating' => 4],
        ['name' => 'Putri Maharani', 'role' => ['id' => 'Ibu dua anak, Surabaya', 'en' => 'Mother of two, Surabaya', 'ms' => 'Ibu kepada dua anak, Surabaya'], 'quote' => ['id' => 'Paket Keluarga dipakai berempat di rumah. Anak-anak punya rak bacaan sendiri dan kami sering ngobrol soal buku saat makan malam.', 'en' => 'Four of us share the Family plan. The kids have their own shelves and we talk about books at dinner.', 'ms' => 'Pelan Keluarga digunakan berempat. Kami sering berbual tentang buku semasa makan malam.'], 'rating' => 5],
        ['name' => 'Hendra Wijaya', 'role' => ['id' => 'Manajer produk, Tangerang', 'en' => 'Product manager, Tangerang', 'ms' => 'Pengurus produk, Tangerang'], 'quote' => ['id' => 'Saya dengarkan audionya sambil olahraga pagi. Praktis, dan narasinya enak, tidak seperti robot.', 'en' => 'I listen during my morning workout. Practical, and the narration sounds natural.', 'ms' => 'Saya mendengar audio semasa bersenam pagi. Naratifnya kedengaran semula jadi.'], 'rating' => 5],
        ['name' => 'Siti Rahmawati', 'role' => ['id' => 'Perawat, Medan', 'en' => 'Nurse, Medan', 'ms' => 'Jururawat, Medan'], 'quote' => ['id' => 'Jadwal saya berganti-ganti shift. Ringkasan 5 menit pas untuk dibaca saat istirahat.', 'en' => 'My shifts keep changing. Five minute summaries fit my breaks.', 'ms' => 'Ringkasan 5 minit sesuai dibaca semasa rehat syif.'], 'rating' => 4],
        ['name' => 'Danish Haziq', 'role' => ['id' => 'Analis keuangan, Johor Bahru', 'en' => 'Financial analyst, Johor Bahru', 'ms' => 'Penganalisis kewangan, Johor Bahru'], 'quote' => ['id' => 'Kategori keuangannya lengkap. Saya suka bisa membaca versi Inggris dan Melayu dari buku yang sama.', 'en' => 'The finance category is thorough, and I like reading the same book in English and Malay.', 'ms' => 'Kategori kewangan lengkap dan saya suka membaca buku yang sama dalam bahasa Inggeris dan Melayu.'], 'rating' => 5],
    ];
}
