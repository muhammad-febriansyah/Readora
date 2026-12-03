<?php

namespace Database\Seeders;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Fifteen blog posts, written in Indonesian with English and Malay versions in
 * database/seeders/blog-posts. Locally, running it again updates them instead of adding copies,
 * and each new post gets a view count so the blog looks visited. With $onlyMissing, as
 * SiteContentSeeder runs it on a live site, posts that exist only get the languages they lack,
 * and new ones start at zero views.
 *
 * Covers are free Unsplash photos (unsplash.com/license), stored in database/seeders/blog-covers so
 * seeding needs no network. The photo id of each one is kept below for credit.
 */
class BlogPostSeeder extends Seeder
{
    /**
     * @var array<string, array<string, array{title: string, excerpt: string, body: string}>>
     */
    private array $versions = [];

    public function run(bool $onlyMissing = false): void
    {
        DB::transaction(function () use ($onlyMissing): void {
            foreach ($this->posts() as $post) {
                $this->savePost($post, $onlyMissing);
            }
        });
    }

    /**
     * @param  array{slug: string, photo: string, days_ago: int, views: int, title: string, excerpt: string, body: string}  $post
     */
    private function savePost(array $post, bool $onlyMissing): void
    {
        $page = ContentPage::query()->firstOrNew(['type' => ContentPageType::Blog, 'slug' => $post['slug']]);
        $isNew = ! $page->exists;

        if ($onlyMissing && ! $isNew) {
            $this->saveOtherLanguages($page, $post['slug'], onlyMissing: true);

            return;
        }

        $coverPath = "content-covers/blog-{$post['slug']}.webp";
        Storage::disk('public')->put($coverPath, (string) file_get_contents(database_path("seeders/blog-covers/{$post['slug']}.webp")));

        $page->fill([
            'cover_image_path' => $coverPath,
            'is_published' => true,
            'published_at' => now()->subDays($post['days_ago'])->setTime(8 + $post['days_ago'] % 9, ($post['days_ago'] * 7) % 60),
        ]);

        if ($isNew && ! $onlyMissing) {
            $page->forceFill(['views_count' => $post['views']]);
        }

        $page->save();

        ContentPageTranslation::query()->updateOrCreate(
            ['content_page_id' => $page->id, 'locale' => ContentLocale::Indonesian],
            ['title' => $post['title'], 'excerpt' => $post['excerpt'], 'body' => $post['body']],
        );

        $this->saveOtherLanguages($page, $post['slug'], $onlyMissing);
    }

    /**
     * The English and Malay versions of a post. On a live site an existing version is kept as it is.
     */
    private function saveOtherLanguages(ContentPage $page, string $slug, bool $onlyMissing): void
    {
        foreach ([ContentLocale::English, ContentLocale::Malay] as $locale) {
            $version = $this->versions($locale)[$slug] ?? null;

            if ($version === null) {
                continue;
            }

            $attributes = ['content_page_id' => $page->id, 'locale' => $locale];
            $onlyMissing
                ? ContentPageTranslation::query()->firstOrCreate($attributes, $version)
                : ContentPageTranslation::query()->updateOrCreate($attributes, $version);
        }
    }

    /**
     * Posts of one language from database/seeders/blog-posts/{locale}.php, keyed by slug.
     *
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private function versions(ContentLocale $locale): array
    {
        $path = database_path("seeders/blog-posts/{$locale->value}.php");

        return $this->versions[$locale->value] ??= is_file($path) ? require $path : [];
    }

    /**
     * @return list<array{slug: string, photo: string, days_ago: int, views: int, title: string, excerpt: string, body: string}>
     */
    private function posts(): array
    {
        return [
            [
                'slug' => 'kebiasaan-membaca-10-menit-sehari',
                'photo' => '1541963463532-d68292c34b19',
                'days_ago' => 1,
                'views' => 1284,
                'title' => 'Cara membangun kebiasaan membaca 10 menit sehari',
                'excerpt' => 'Mulai dari waktu yang paling sulit kamu lewatkan, lalu biarkan satu bab kecil menjadi rutinitas.',
                'body' => <<<'HTML'
<p>Kebanyakan orang tidak berhenti membaca karena malas. Mereka berhenti karena membaca selalu menunggu waktu luang yang panjang, dan waktu seperti itu jarang datang. Solusinya bukan mencari satu jam kosong, melainkan memakai sepuluh menit yang sudah ada.</p>
<h2>Tempelkan pada rutinitas yang sudah pasti</h2>
<p>Kebiasaan paling mudah menempel pada kegiatan yang tidak pernah kamu lewatkan: perjalanan pagi, antre kopi, atau sepuluh menit sebelum tidur. Pilih satu saja, lalu buat aturan sederhana: setiap kali kegiatan itu dimulai, buka satu ringkasan.</p>
<blockquote><p>Sepuluh menit yang rutin lebih berguna daripada satu jam yang terus ditunda.</p></blockquote>
<h2>Selesaikan bab, bukan buku</h2>
<p>Target "menyelesaikan buku" terasa berat dan mudah membuat kita menyerah di tengah jalan. Ganti targetnya menjadi satu bab per hari. Dengan ringkasan 5 menit, satu bab biasanya selesai sebelum kopi kamu dingin.</p>
<h2>Catat satu hal yang ingin dibawa hari itu</h2>
<p>Setelah bab selesai, tulis satu kalimat yang paling mengena. Tidak perlu panjang. Kalimat itu yang akan kamu ingat ketika menghadapi situasi serupa di kantor atau di rumah.</p>
<ul>
<li>Pilih satu waktu yang sudah pasti terjadi setiap hari.</li>
<li>Targetkan satu bab, bukan satu buku.</li>
<li>Simpan satu sorotan sebelum menutup aplikasi.</li>
</ul>
<p>Coba selama tujuh hari. Streak di aplikasi akan menunjukkan hari mana yang terlewat, dan itu cukup untuk membuat kamu kembali besok.</p>
HTML,
            ],
            [
                'slug' => 'baca-atau-dengar-memilih-format-ringkasan',
                'photo' => '1758273706327-8c06d0700cf4',
                'days_ago' => 4,
                'views' => 962,
                'title' => 'Baca atau dengar? Memilih format yang pas untuk harimu',
                'excerpt' => 'Kapan teks lebih cocok, dan kapan audio justru membuatmu lebih fokus.',
                'body' => <<<'HTML'
<p>Setiap ringkasan di Readora tersedia dalam dua bentuk: teks dan audio. Pertanyaan yang sering muncul adalah mana yang lebih baik. Jawabannya tergantung pada apa yang sedang kamu lakukan.</p>
<h2>Pilih teks saat kamu ingin menandai</h2>
<p>Teks unggul ketika kamu duduk dan bisa fokus penuh. Kamu bisa membaca ulang kalimat yang sulit, menyorot bagian penting, dan mengubahnya menjadi flashcard. Untuk buku yang ingin benar-benar kamu kuasai, teks biasanya pilihan pertama.</p>
<h2>Pilih audio saat tangan dan mata sedang sibuk</h2>
<p>Di perjalanan, saat mencuci piring, atau ketika berolahraga ringan, audio membuat waktu yang tadinya terbuang menjadi waktu belajar. Kecepatan bisa diatur, dan posisi bab tersimpan otomatis.</p>
<blockquote><p>Format terbaik adalah format yang membuat kamu benar-benar menyelesaikan bab hari ini.</p></blockquote>
<h2>Gabungkan keduanya</h2>
<p>Banyak pembaca memakai pola sederhana: dengarkan dulu di perjalanan pagi, lalu buka versi teks di malam hari untuk menyorot dua atau tiga kalimat. Cara ini membuat isi buku terdengar dua kali tanpa terasa mengulang.</p>
<ul>
<li>Teks untuk fokus, sorotan, dan catatan.</li>
<li>Audio untuk perjalanan dan pekerjaan rumah.</li>
<li>Keduanya untuk buku yang ingin kamu ingat lama.</li>
</ul>
HTML,
            ],
            [
                'slug' => 'flashcard-untuk-mengingat-isi-buku',
                'photo' => '1551643556-0e32e30fc8e9',
                'days_ago' => 8,
                'views' => 743,
                'title' => 'Mengingat isi buku lebih lama dengan flashcard',
                'excerpt' => 'Tiga jenis pertanyaan yang kami tulis untuk setiap bab yang ingin diingat.',
                'body' => <<<'HTML'
<p>Pernah selesai membaca buku, lalu seminggu kemudian lupa hampir semua isinya? Itu wajar. Ingatan butuh diuji, bukan hanya dibaca ulang. Di sinilah flashcard membantu.</p>
<h2>Tulis pertanyaan, bukan ringkasan</h2>
<p>Flashcard yang baik berisi pertanyaan yang memaksa kamu mengingat. "Apa tiga langkah membangun kebiasaan?" jauh lebih berguna daripada kartu yang hanya berisi kutipan.</p>
<h2>Tiga jenis pertanyaan yang kami pakai</h2>
<ul>
<li><strong>Apa:</strong> gagasan utama bab dalam satu kalimat.</li>
<li><strong>Kenapa:</strong> alasan penulis yang mendukung gagasan itu.</li>
<li><strong>Bagaimana:</strong> satu cara menerapkannya minggu ini.</li>
</ul>
<h2>Ulangi dengan jeda</h2>
<p>Buka kartu yang sama setelah satu hari, tiga hari, lalu seminggu. Jeda yang makin panjang membuat ingatan bertahan lebih lama dengan usaha yang lebih sedikit.</p>
<blockquote><p>Membaca memberi informasi. Mengingat kembali membuatnya menjadi milikmu.</p></blockquote>
<p>Di Readora, setiap sorotan bisa langsung diubah menjadi flashcard. Mulai dari satu kartu per bab, dan lihat berapa banyak yang masih kamu ingat bulan depan.</p>
HTML,
            ],
            [
                'slug' => 'memilih-buku-pertama-saat-rak-terlalu-penuh',
                'photo' => '1513475382585-d06e58bcb0e0',
                'days_ago' => 12,
                'views' => 655,
                'title' => 'Memilih buku pertama ketika rak terasa terlalu penuh',
                'excerpt' => 'Mulai dari satu masalah yang sedang kamu hadapi minggu ini.',
                'body' => <<<'HTML'
<p>Ketika ada ratusan judul di depan mata, memilih satu justru terasa paling sulit. Banyak orang akhirnya hanya menggulir daftar tanpa membaca apa pun.</p>
<h2>Mulai dari masalah, bukan dari daftar terlaris</h2>
<p>Tanyakan pada diri sendiri: apa satu hal yang paling mengganggu minggu ini? Mungkin keuangan yang berantakan, sulit fokus, atau hubungan dengan rekan kerja. Cari buku yang menjawab masalah itu.</p>
<h2>Baca versi 3 menit sebagai uji coba</h2>
<p>Ringkasan singkat berfungsi seperti mencicipi sebelum memesan. Jika gagasannya terasa relevan, lanjutkan ke versi yang lebih panjang. Jika tidak, pindah ke judul lain tanpa merasa bersalah.</p>
<blockquote><p>Buku yang tepat adalah buku yang menjawab pertanyaanmu hari ini.</p></blockquote>
<h2>Batasi pilihan</h2>
<ul>
<li>Pilih satu kategori saja untuk bulan ini.</li>
<li>Simpan maksimal lima judul di daftar baca.</li>
<li>Selesaikan satu sebelum menambah yang baru.</li>
</ul>
<p>Rak yang penuh bukan masalah selama kamu tahu buku mana yang ingin dibuka hari ini.</p>
HTML,
            ],
            [
                'slug' => 'lima-pertanyaan-yang-paling-berguna-untuk-libbi',
                'photo' => '1636390877494-3ba0c41c7e5e',
                'days_ago' => 16,
                'views' => 1876,
                'title' => 'Bertanya ke Libbi: lima pertanyaan yang paling berguna',
                'excerpt' => 'Pertanyaan yang membantu kamu menerapkan isi buku, bukan sekadar merangkum ulang.',
                'body' => <<<'HTML'
<p>Libbi adalah asisten AI di Readora yang menjawab berdasarkan isi buku yang sedang kamu baca. Hasilnya sangat bergantung pada pertanyaan yang kamu ajukan.</p>
<h2>1. "Apa inti bab ini dalam satu kalimat?"</h2>
<p>Pertanyaan ini cocok untuk mengecek pemahaman setelah selesai membaca. Bandingkan jawabannya dengan kalimat yang kamu tulis sendiri.</p>
<h2>2. "Beri satu latihan yang bisa saya coba besok pagi."</h2>
<p>Gagasan baru berguna ketika diterapkan. Minta langkah kecil yang konkret, bukan nasihat umum.</p>
<h2>3. "Apa contoh dari penulis untuk gagasan ini?"</h2>
<p>Contoh membuat konsep abstrak lebih mudah diingat. Libbi akan menunjukkan bab yang membahasnya.</p>
<h2>4. "Bagian mana yang paling sering disalahpahami?"</h2>
<p>Pertanyaan ini membantu kamu menghindari kesimpulan yang terlalu cepat.</p>
<h2>5. "Buku apa yang cocok dibaca setelah ini?"</h2>
<p>Satu buku yang bagus sering membuka pintu ke buku berikutnya. Minta rekomendasi yang melanjutkan topik yang sama.</p>
<blockquote><p>Pertanyaan yang spesifik menghasilkan jawaban yang bisa langsung dipakai.</p></blockquote>
<p>Member mendapat kuota tanya harian, dan token Libbi bisa diisi ulang kapan saja saat butuh lebih banyak percakapan.</p>
HTML,
            ],
            [
                'slug' => 'membaca-bersama-keluarga-dengan-satu-paket',
                'photo' => '1553729784-e91953dec042',
                'days_ago' => 20,
                'views' => 421,
                'title' => 'Membaca bersama keluarga dengan satu paket',
                'excerpt' => 'Cara mengundang anggota keluarga dan menjaga progres masing-masing.',
                'body' => <<<'HTML'
<p>Kebiasaan membaca lebih mudah tumbuh ketika dilakukan bersama. Paket Keluarga Readora dibuat untuk itu: satu pembayaran, beberapa akun, dan progres yang tetap terpisah.</p>
<h2>Undang dari aplikasi</h2>
<p>Setelah pembayaran selesai, pemilik paket bisa mengundang anggota keluarga dari halaman membership. Setiap anggota masuk dengan akunnya sendiri.</p>
<h2>Progres tidak saling tertukar</h2>
<p>Sorotan, catatan, flashcard, dan streak tersimpan di akun masing-masing. Anak yang sedang membaca buku tentang kebiasaan belajar tidak akan mengacaukan daftar baca orang tuanya.</p>
<h2>Jadikan obrolan makan malam</h2>
<p>Satu cara sederhana yang dipakai banyak keluarga: setiap orang menceritakan satu hal menarik dari bab yang mereka baca hari itu. Lima menit cukup, dan sering memicu diskusi yang tidak terduga.</p>
<ul>
<li>Pilih satu buku yang dibaca bersama setiap bulan.</li>
<li>Biarkan setiap anggota memilih durasi ringkasan sendiri.</li>
<li>Rayakan streak terpanjang di akhir bulan.</li>
</ul>
<blockquote><p>Anak meniru kebiasaan yang mereka lihat, bukan yang mereka dengar.</p></blockquote>
HTML,
            ],
            [
                'slug' => 'kenapa-ringkasan-tiga-menit-tetap-layak-dibaca',
                'photo' => '1495446815901-a7297e633e8d',
                'days_ago' => 25,
                'views' => 538,
                'title' => 'Kenapa ringkasan 3 menit tetap layak dibaca',
                'excerpt' => 'Gagasan utama yang dipilih dengan teliti sering cukup untuk memulai perubahan.',
                'body' => <<<'HTML'
<p>Ada anggapan bahwa ringkasan singkat hanya untuk orang yang malas membaca. Kenyataannya, versi 3 menit punya peran yang berbeda dari versi panjang.</p>
<h2>Fungsinya sebagai peta</h2>
<p>Ringkasan 3 menit memberi gambaran utuh tentang isi buku: masalah yang dibahas, gagasan utama, dan arah solusinya. Dengan peta ini, kamu bisa memutuskan apakah buku itu layak dibaca lebih dalam.</p>
<h2>Cukup untuk satu tindakan</h2>
<p>Sering kali satu gagasan yang tepat sudah cukup untuk mengubah cara kerja. Ringkasan singkat membantu kamu menemukan gagasan itu tanpa harus menunggu akhir pekan.</p>
<blockquote><p>Lebih baik memahami satu gagasan hari ini daripada menunda seluruh buku sampai bulan depan.</p></blockquote>
<h2>Kapan perlu versi panjang</h2>
<ul>
<li>Saat kamu ingin memahami alasan di balik gagasan.</li>
<li>Saat butuh contoh dan cerita pendukung.</li>
<li>Saat buku itu akan kamu terapkan dalam pekerjaan.</li>
</ul>
<p>Mulai dari 3 menit, lalu naik ke 5 atau 10 menit ketika kamu ingin menggali lebih dalam.</p>
HTML,
            ],
            [
                'slug' => 'tujuh-buku-keuangan-pribadi-untuk-pemula',
                'photo' => '1610116306796-6fea9f4fae38',
                'days_ago' => 30,
                'views' => 3412,
                'title' => 'Tujuh tema buku keuangan pribadi untuk pemula',
                'excerpt' => 'Dari mencatat pengeluaran sampai memahami investasi, urutan belajar yang tidak membuat pusing.',
                'body' => <<<'HTML'
<p>Belajar keuangan pribadi sering terasa membingungkan karena terlalu banyak istilah sekaligus. Urutan yang tepat membuat semuanya lebih mudah dicerna.</p>
<h2>Mulai dari perilaku</h2>
<p>Buku tentang psikologi uang membantu kamu memahami kenapa kita sering membuat keputusan keuangan yang tidak masuk akal. Ini fondasi sebelum masuk ke angka.</p>
<h2>Urutan yang kami sarankan</h2>
<ul>
<li><strong>Psikologi uang:</strong> memahami kebiasaan dan emosi saat berbelanja.</li>
<li><strong>Anggaran:</strong> mencatat dan membagi penghasilan.</li>
<li><strong>Dana darurat:</strong> berapa yang dibutuhkan dan di mana menyimpannya.</li>
<li><strong>Utang:</strong> membedakan utang produktif dan konsumtif.</li>
<li><strong>Investasi dasar:</strong> bunga majemuk dan diversifikasi.</li>
<li><strong>Pensiun:</strong> merencanakan dari usia muda.</li>
<li><strong>Kebebasan finansial:</strong> menentukan arti "cukup" bagi dirimu.</li>
</ul>
<h2>Satu tema per minggu</h2>
<p>Jangan membaca semuanya sekaligus. Ambil satu tema, terapkan satu langkah kecil, lalu lanjut ke tema berikutnya minggu depan.</p>
<blockquote><p>Keuangan yang sehat dibangun dari kebiasaan kecil yang konsisten, bukan dari satu keputusan besar.</p></blockquote>
<p>Kategori Finance &amp; Investing di Readora berisi ringkasan yang bisa kamu ikuti dengan urutan ini.</p>
HTML,
            ],
            [
                'slug' => 'pelajaran-kebiasaan-kecil-untuk-pekerja-kantoran',
                'photo' => '1506880018603-83d5b814b5a6',
                'days_ago' => 34,
                'views' => 2190,
                'title' => 'Pelajaran tentang kebiasaan kecil untuk pekerja kantoran',
                'excerpt' => 'Mengubah sistem kerja harian alih-alih mengandalkan semangat yang naik turun.',
                'body' => <<<'HTML'
<p>Banyak buku pengembangan diri membahas kebiasaan. Bagi pekerja kantoran dengan jadwal padat, tantangannya bukan memahami teori, melainkan menerapkannya di tengah rapat dan tenggat.</p>
<h2>Perbaiki sistem, bukan semangat</h2>
<p>Semangat naik turun, tetapi sistem bekerja setiap hari. Jika ingin lebih fokus, singkirkan notifikasi di jam pertama kerja. Jika ingin lebih sehat, letakkan botol air di meja sebelum pulang.</p>
<h2>Buat kebiasaan yang terlalu kecil untuk gagal</h2>
<p>Daripada berjanji membaca satu jam setiap hari, mulai dengan satu halaman setelah makan siang. Kebiasaan kecil yang konsisten akan tumbuh dengan sendirinya.</p>
<blockquote><p>Semangat membuatmu mulai. Sistem membuatmu bertahan.</p></blockquote>
<h2>Gunakan pemicu yang sudah ada</h2>
<ul>
<li>Setelah membuka laptop, tulis tiga prioritas hari ini.</li>
<li>Setelah rapat, catat satu keputusan penting.</li>
<li>Sebelum pulang, rapikan meja selama dua menit.</li>
</ul>
<p>Pilih satu saja minggu ini. Setelah terasa otomatis, tambahkan yang berikutnya.</p>
HTML,
            ],
            [
                'slug' => 'cara-membuat-catatan-buku-yang-benar-benar-dipakai',
                'photo' => '1712762056200-50d8f803ba10',
                'days_ago' => 39,
                'views' => 874,
                'title' => 'Cara membuat catatan buku yang benar-benar dipakai',
                'excerpt' => 'Catatan yang baik bukan salinan, tetapi jembatan antara buku dan hidupmu.',
                'body' => <<<'HTML'
<p>Banyak orang rajin mencatat, tetapi jarang membuka catatannya lagi. Masalahnya biasanya bukan kurang disiplin, melainkan catatan yang tidak dirancang untuk dipakai.</p>
<h2>Tulis dengan kata-katamu sendiri</h2>
<p>Menyalin kalimat penulis terasa produktif, tetapi otak tidak banyak bekerja. Tulis ulang gagasan dengan bahasa sendiri, seolah menjelaskannya kepada teman.</p>
<h2>Hubungkan dengan pengalaman</h2>
<p>Tambahkan satu baris: "Ini mengingatkan saya pada..." Hubungan dengan pengalaman pribadi membuat catatan jauh lebih mudah diingat.</p>
<h2>Satu tindakan untuk setiap catatan</h2>
<p>Akhiri catatan dengan satu hal yang akan kamu lakukan. Catatan tanpa tindakan hanya menjadi arsip.</p>
<ul>
<li>Gagasan: apa yang dikatakan penulis.</li>
<li>Hubungan: kapan kamu pernah mengalaminya.</li>
<li>Tindakan: apa yang akan kamu ubah.</li>
</ul>
<blockquote><p>Catatan terbaik adalah catatan yang mengubah apa yang kamu lakukan besok.</p></blockquote>
HTML,
            ],
            [
                'slug' => 'membaca-di-perjalanan-krl-dan-ojek',
                'photo' => '1625786682948-2168238883d2',
                'days_ago' => 44,
                'views' => 1532,
                'title' => 'Membaca di perjalanan: dari KRL sampai ojek online',
                'excerpt' => 'Waktu perjalanan yang tadinya terbuang bisa menjadi waktu belajar paling konsisten.',
                'body' => <<<'HTML'
<p>Pekerja di kota besar bisa menghabiskan satu sampai dua jam sehari di jalan. Jika dihitung, itu ratusan jam dalam setahun yang sering hanya diisi menggulir media sosial.</p>
<h2>Di KRL atau bus: pilih teks</h2>
<p>Jika dapat tempat duduk atau berdiri dengan stabil, versi teks bisa dibaca dengan nyaman. Ringkasan 5 menit pas untuk jarak antara dua sampai tiga stasiun.</p>
<h2>Di ojek atau saat menyetir: hanya audio</h2>
<p>Keselamatan tetap nomor satu. Gunakan audio dengan volume yang tetap memungkinkan kamu mendengar suara sekitar, dan jangan menyentuh ponsel saat berkendara.</p>
<blockquote><p>Perjalanan yang sama setiap hari adalah kelas yang tidak pernah libur.</p></blockquote>
<h2>Siapkan sebelum berangkat</h2>
<ul>
<li>Pilih ringkasan malam sebelumnya.</li>
<li>Gunakan earphone yang nyaman dipakai lama.</li>
<li>Atur kecepatan audio sesuai suasana: lebih lambat saat jalanan ramai.</li>
</ul>
<p>Dalam sebulan, perjalanan pulang pergi bisa menghabiskan belasan ringkasan tanpa mengurangi waktu di rumah.</p>
HTML,
            ],
            [
                'slug' => 'membaca-sebelum-tidur-tanpa-layar-terang',
                'photo' => '1785684190211-6f0843dd6cdf',
                'days_ago' => 50,
                'views' => 689,
                'title' => 'Membaca sebelum tidur tanpa membuat mata terjaga',
                'excerpt' => 'Kebiasaan kecil agar membaca malam terasa menenangkan, bukan malah membuat begadang.',
                'body' => <<<'HTML'
<p>Membaca sebelum tidur adalah kebiasaan yang banyak orang ingin bangun. Sayangnya, membaca di ponsel sering berakhir dengan membuka aplikasi lain sampai larut malam.</p>
<h2>Pilih audio dan matikan layar</h2>
<p>Ringkasan audio memungkinkan kamu "membaca" dengan mata terpejam. Kunci layar setelah memutar, dan biarkan suara menemani sampai bab selesai.</p>
<h2>Pilih topik yang menenangkan</h2>
<p>Malam bukan waktu yang tepat untuk buku tentang strategi bisnis yang membuat pikiran berputar. Pilih tema seperti kesehatan mental, biografi, atau fiksi.</p>
<h2>Tetapkan batas yang jelas</h2>
<ul>
<li>Satu bab saja, lalu tidur.</li>
<li>Letakkan ponsel di luar jangkauan setelahnya.</li>
<li>Gunakan mode gelap jika membaca versi teks.</li>
</ul>
<blockquote><p>Bab terakhir hari ini adalah alasan kecil untuk menunggu esok.</p></blockquote>
HTML,
            ],
            [
                'slug' => 'target-membaca-tahunan-yang-realistis',
                'photo' => '1769794371055-54436b54577e',
                'days_ago' => 57,
                'views' => 1045,
                'title' => 'Membuat target membaca tahunan yang realistis',
                'excerpt' => 'Target yang terlalu besar membuat menyerah di bulan Februari. Ini cara menghitungnya.',
                'body' => <<<'HTML'
<p>Setiap awal tahun, banyak orang menulis target membaca 50 buku. Beberapa minggu kemudian, target itu terlupakan. Masalahnya bukan pada niat, tetapi pada angka yang tidak sesuai dengan waktu yang tersedia.</p>
<h2>Hitung dari waktu, bukan dari jumlah buku</h2>
<p>Jika kamu bisa membaca 10 menit sehari, itu sekitar 60 jam setahun. Dengan ringkasan 10 menit per bab dan rata-rata enam bab per buku, angka itu setara dengan puluhan buku dalam bentuk ringkasan.</p>
<h2>Bagi menjadi target bulanan</h2>
<p>Target tahunan terasa jauh. Target bulanan terasa dekat dan bisa dievaluasi. Mulailah dengan dua atau tiga buku per bulan.</p>
<h2>Sisakan ruang untuk buku yang ingin didalami</h2>
<p>Tidak semua buku harus diselesaikan cepat. Sisihkan satu buku per kuartal untuk dibaca lebih dalam, lengkap dengan catatan dan flashcard.</p>
<ul>
<li>Hitung menit yang benar-benar tersedia setiap hari.</li>
<li>Ubah menjadi target bulanan.</li>
<li>Evaluasi di akhir setiap bulan, bukan di akhir tahun.</li>
</ul>
<blockquote><p>Target yang realistis adalah target yang masih kamu kejar di bulan Desember.</p></blockquote>
HTML,
            ],
            [
                'slug' => 'buku-pengembangan-diri-yang-sering-disalahpahami',
                'photo' => '1524995997946-a1c2e315a42f',
                'days_ago' => 63,
                'views' => 1728,
                'title' => 'Gagasan buku pengembangan diri yang sering disalahpahami',
                'excerpt' => 'Kutipan yang beredar di media sosial sering kehilangan konteks aslinya.',
                'body' => <<<'HTML'
<p>Banyak gagasan dari buku pengembangan diri menyebar lewat kutipan pendek. Sayangnya, kutipan itu sering dipotong sehingga maknanya berubah.</p>
<h2>"Lakukan apa yang kamu cintai"</h2>
<p>Banyak penulis justru menjelaskan bahwa rasa cinta pada pekerjaan sering tumbuh setelah kita menjadi ahli, bukan sebelumnya. Menunggu passion datang bisa membuat kita tidak memulai apa pun.</p>
<h2>"Berpikir positif akan mengubah hidupmu"</h2>
<p>Pikiran positif membantu, tetapi buku-buku yang baik selalu menekankan tindakan. Optimisme tanpa rencana hanya menjadi harapan.</p>
<h2>"Bangun jam lima pagi"</h2>
<p>Inti gagasannya adalah memiliki waktu tenang tanpa gangguan untuk hal penting. Bagi sebagian orang, waktu itu justru ada di malam hari.</p>
<blockquote><p>Kutipan memberi semangat. Konteks memberi arah.</p></blockquote>
<h2>Cara menghindari salah paham</h2>
<ul>
<li>Baca setidaknya ringkasan bab tempat kutipan itu berasal.</li>
<li>Tanyakan: masalah apa yang sedang dijawab penulis?</li>
<li>Uji gagasannya pada situasimu sendiri sebelum menyimpulkan.</li>
</ul>
HTML,
            ],
            [
                'slug' => 'readora-kini-hadir-dalam-tiga-bahasa',
                'photo' => '1457369804613-52c61a468e7d',
                'days_ago' => 70,
                'views' => 2651,
                'title' => 'Readora kini hadir dalam bahasa Indonesia, English, dan Melayu',
                'excerpt' => 'Ringkasan, audio, dan Libbi kini bisa kamu nikmati dalam tiga bahasa.',
                'body' => <<<'HTML'
<p>Sejak awal, kami ingin Readora bisa dinikmati oleh pembaca di seluruh Asia Tenggara. Hari ini, ringkasan buku tersedia dalam tiga bahasa: Indonesia, English, dan Melayu.</p>
<h2>Apa saja yang berubah</h2>
<ul>
<li>Ringkasan teks dan audio tersedia dalam ketiga bahasa untuk buku-buku pilihan.</li>
<li>Narasi audio memakai suara yang berbeda untuk setiap bahasa.</li>
<li>Libbi menjawab dalam bahasa yang sedang kamu pakai.</li>
</ul>
<h2>Belajar bahasa sambil membaca</h2>
<p>Banyak pembaca memakai fitur ini untuk melatih bahasa Inggris: baca versi Indonesia lebih dulu, lalu dengarkan versi English dari bab yang sama. Isinya sudah dipahami, sehingga fokus bisa pada kosakata dan pelafalan.</p>
<h2>Bagaimana mengganti bahasa</h2>
<p>Aplikasi mengikuti bahasa ponsel secara otomatis. Kamu juga bisa menggantinya kapan saja lewat tombol bendera di halaman pengaturan.</p>
<blockquote><p>Gagasan besar, waktu singkat, dalam bahasa yang paling nyaman untukmu.</p></blockquote>
<p>Ketersediaan bahasa bisa berbeda untuk setiap buku, dan kami terus menambah judul setiap minggu.</p>
HTML,
            ],
        ];
    }
}
