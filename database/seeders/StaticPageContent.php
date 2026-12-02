<?php

namespace Database\Seeders;

/**
 * The static pages of the website (privacy, terms, refund, about) in every content language.
 * A lawyer should review the legal pages before the site goes live.
 */
trait StaticPageContent
{
    /**
     * How each seeded body starts, per page and locale, so a later run can tell
     * a seeded page (safe to update) from one an admin wrote.
     *
     * @var array<string, array<string, string>>
     */
    private const array PAGE_OPENINGS = [
        'privacy' => ['id' => '<p>Kebijakan ini menjelaskan bagaimana Readora', 'en' => '<p>This policy explains how Readora', 'ms' => '<p>Dasar ini menerangkan bagaimana Readora'],
        'terms' => ['id' => '<p>Dengan membuat akun atau memakai Readora', 'en' => '<p>By creating an account or using Readora', 'ms' => '<p>Dengan membuat akaun atau menggunakan Readora'],
        'refund' => ['id' => '<p>Kami ingin kamu puas dengan Readora', 'en' => '<p>We want you to be happy with Readora', 'ms' => '<p>Kami mahu anda berpuas hati dengan Readora'],
        'tentang' => ['id' => '<p>Readora lahir dari satu pertanyaan sederhana', 'en' => '<p>Readora started with a simple question', 'ms' => '<p>Readora bermula daripada satu soalan mudah'],
    ];

    /**
     * @return array<string, array<string, array{title: string, excerpt: string, body: string}>>
     */
    private function staticPages(): array
    {
        return [
            'privacy' => [
                'id' => [
                    'title' => 'Kebijakan Privasi',
                    'excerpt' => 'Data apa yang kami kumpulkan, untuk apa, berapa lama disimpan, dan bagaimana kamu mengaturnya.',
                    'body' => '<p>Kebijakan ini menjelaskan bagaimana Readora mengumpulkan, memakai, menyimpan, dan melindungi data pribadimu saat memakai aplikasi Readora dan situs readora.id. Dengan memakai Readora, kamu memahami praktik yang dijelaskan di sini.</p>'
                        .'<h2>Data yang kami kumpulkan</h2><ul><li><strong>Data akun:</strong> nama, alamat email, kata sandi terenkripsi, nomor telepon dan foto profil jika kamu mengisinya.</li><li><strong>Data penggunaan:</strong> buku yang dibuka, durasi dan bahasa yang dipilih, progres baca dan dengar, sorotan, catatan, flashcard, playlist, rencana baca, streak, komentar, dan percakapan dengan Libbi.</li><li><strong>Data transaksi:</strong> paket atau token yang dibeli, nominal, kupon, dan status pembayaran. Data kartu, rekening, atau e-wallet tidak kami simpan karena pembayaran diproses oleh SingaPay.</li><li><strong>Data afiliasi:</strong> kode referral, komisi, serta nama bank, nomor rekening, dan nama pemilik rekening saat kamu menarik komisi. Nomor dan nama rekening disimpan terenkripsi.</li><li><strong>Data perangkat:</strong> jenis perangkat, sistem operasi, versi aplikasi, bahasa, zona waktu, dan token notifikasi.</li></ul>'
                        .'<h2>Untuk apa data dipakai</h2><ul><li>Menjalankan layanan: menyimpan progres dan menyinkronkannya antarperangkat.</li><li>Memberi rekomendasi buku sesuai minat dan riwayat baca.</li><li>Memproses pembayaran, refund, dan komisi afiliasi.</li><li>Menjawab pertanyaan ke Libbi. Pertanyaan dan potongan isi ringkasan dikirim ke penyedia model AI hanya untuk membuat jawaban dan tidak dipakai untuk melatih model.</li><li>Mengirim notifikasi yang kamu izinkan, misalnya pengingat streak.</li><li>Menjaga keamanan akun dan mencegah penyalahgunaan.</li></ul>'
                        .'<h2>Berbagi data</h2><p>Kami tidak menjual data pribadi. Data hanya dibagikan sebatas yang diperlukan kepada penyedia layanan yang membantu menjalankan Readora: penyedia pembayaran, hosting dan penyimpanan, pengiriman email dan notifikasi, serta model AI. Kami juga dapat membagikan data jika diwajibkan oleh hukum yang berlaku di Indonesia.</p>'
                        .'<h2>Penyimpanan dan keamanan</h2><p>Data disimpan di server dengan koneksi terenkripsi. Kata sandi disimpan dalam bentuk hash. Data akun disimpan selama akun aktif. Data transaksi disimpan sesuai kewajiban pencatatan keuangan. Saat akun dihapus, data pribadi dihapus atau dianonimkan, kecuali catatan transaksi yang wajib disimpan.</p>'
                        .'<h2>Hak kamu</h2><ul><li>Melihat dan memperbarui data profil kapan saja dari aplikasi.</li><li>Menghapus akun beserta datanya dari menu Profil.</li><li>Menolak notifikasi dari pengaturan perangkat.</li><li>Meminta salinan data atau mengajukan pertanyaan melalui kontak di bawah.</li></ul>'
                        .'<h2>Anak-anak</h2><p>Readora ditujukan untuk pengguna berusia 13 tahun ke atas. Anak di bawah usia tersebut sebaiknya memakai Readora melalui paket Keluarga dengan pendampingan orang tua.</p>'
                        .'<h2>Perubahan kebijakan</h2><p>Kami dapat memperbarui kebijakan ini. Perubahan penting akan diberitahukan melalui aplikasi atau email sebelum berlaku.</p>'
                        .'<h2>Hubungi kami</h2><p>Pertanyaan tentang privasi dapat dikirim ke halo@readora.id atau melalui menu Bantuan di aplikasi.</p>',
                ],
                'en' => [
                    'title' => 'Privacy Policy',
                    'excerpt' => 'What data we collect, why, how long we keep it, and how you control it.',
                    'body' => '<p>This policy explains how Readora collects, uses, stores, and protects your personal data when you use the Readora app and readora.id.</p>'
                        .'<h2>Data we collect</h2><ul><li><strong>Account data:</strong> name, email, hashed password, and the phone number and photo you choose to add.</li><li><strong>Usage data:</strong> books opened, chosen length and language, reading and listening progress, highlights, notes, flashcards, playlists, reading plans, streaks, comments, and Libbi chats.</li><li><strong>Transaction data:</strong> plans or tokens bought, amounts, coupons, and payment status. Card, bank, and e-wallet details stay with SingaPay, our payment provider.</li><li><strong>Affiliate data:</strong> referral code, commissions, and the bank details you give for a payout, stored encrypted.</li><li><strong>Device data:</strong> device type, operating system, app version, language, time zone, and notification token.</li></ul>'
                        .'<h2>How we use it</h2><ul><li>To run the service and sync your progress across devices.</li><li>To recommend books that fit your interests.</li><li>To process payments, refunds, and affiliate commissions.</li><li>To answer your questions to Libbi. Questions and summary excerpts go to our AI provider only to write the answer and are not used to train models.</li><li>To send notifications you allowed, and to keep accounts secure.</li></ul>'
                        .'<h2>Sharing</h2><p>We never sell personal data. We share only what is needed with providers that help run Readora (payments, hosting, email, notifications, and AI), or when the law requires it.</p>'
                        .'<h2>Storage and security</h2><p>Data travels over encrypted connections and passwords are hashed. We keep account data while your account is active and transaction records as financial rules require. Deleting your account removes or anonymises your personal data.</p>'
                        .'<h2>Your rights</h2><p>You can view and update your profile, delete your account from the Profile menu, turn off notifications, and ask for a copy of your data.</p>'
                        .'<h2>Contact</h2><p>Send privacy questions to halo@readora.id or through Help in the app.</p>',
                ],
                'ms' => [
                    'title' => 'Dasar Privasi',
                    'excerpt' => 'Data yang kami kumpul, tujuannya, tempoh simpanan, dan cara anda mengawalnya.',
                    'body' => '<p>Dasar ini menerangkan bagaimana Readora mengumpul, menggunakan, menyimpan dan melindungi data peribadi anda semasa menggunakan aplikasi Readora dan readora.id.</p>'
                        .'<h2>Data yang dikumpul</h2><ul><li><strong>Data akaun:</strong> nama, e-mel, kata laluan yang disulitkan, serta nombor telefon dan foto jika diisi.</li><li><strong>Data penggunaan:</strong> buku yang dibuka, tempoh dan bahasa, kemajuan membaca, sorotan, nota, kad imbas, komen dan perbualan dengan Libbi.</li><li><strong>Data transaksi:</strong> pelan atau token yang dibeli, jumlah dan status pembayaran. Butiran kad dan bank kekal dengan SingaPay.</li><li><strong>Data peranti:</strong> jenis peranti, versi aplikasi, bahasa dan token pemberitahuan.</li></ul>'
                        .'<h2>Tujuan penggunaan</h2><ul><li>Menjalankan perkhidmatan dan menyegerakkan kemajuan anda.</li><li>Mencadangkan buku mengikut minat.</li><li>Memproses pembayaran, bayaran balik dan komisen afiliasi.</li><li>Menjawab soalan kepada Libbi tanpa menggunakan data anda untuk melatih model.</li></ul>'
                        .'<h2>Perkongsian</h2><p>Kami tidak menjual data peribadi. Data hanya dikongsi dengan penyedia yang membantu menjalankan Readora atau apabila dikehendaki undang-undang.</p>'
                        .'<h2>Hak anda</h2><p>Anda boleh mengemas kini profil, memadam akaun dari menu Profil dan meminta salinan data anda.</p>'
                        .'<h2>Hubungi kami</h2><p>Hantar soalan privasi ke halo@readora.id.</p>',
                ],
            ],
            'terms' => [
                'id' => [
                    'title' => 'Syarat Layanan',
                    'excerpt' => 'Ketentuan memakai Readora: akun, paket member, token Libbi, afiliasi, dan konten.',
                    'body' => '<p>Dengan membuat akun atau memakai Readora, kamu menyetujui syarat layanan berikut. Mohon baca dengan saksama.</p>'
                        .'<h2>1. Akun</h2><ul><li>Kamu harus berusia minimal 13 tahun atau memakai Readora dengan izin orang tua.</li><li>Data yang kamu berikan harus benar, dan kamu bertanggung jawab menjaga kerahasiaan kata sandi.</li><li>Satu akun untuk satu orang. Paket Keluarga memakai kode undangan agar setiap anggota punya akun sendiri.</li></ul>'
                        .'<h2>2. Paket member</h2><ul><li>Paket berlaku sesuai durasi dan jumlah akun yang tertera saat pembelian.</li><li>Paket tidak diperpanjang otomatis. Kami akan mengingatkan sebelum masa aktif berakhir.</li><li>Perubahan harga tidak memengaruhi paket yang sudah dibayar.</li><li>Pembayaran diproses oleh SingaPay. Order yang tidak dibayar dalam 24 jam akan kedaluwarsa.</li></ul>'
                        .'<h2>3. Token Libbi</h2><p>Token dipakai untuk bertanya ke Libbi setelah kuota harian habis. Token tidak memiliki masa berlaku, tidak dapat ditukar dengan uang, dan tidak dapat dipindahkan ke akun lain.</p>'
                        .'<h2>4. Program afiliasi</h2><ul><li>Afiliasi wajib menyebutkan bahwa mereka mendapat komisi saat membagikan kode.</li><li>Komisi dapat ditarik setelah masa refund 7 hari berakhir. Komisi dari order yang di-refund dibatalkan.</li><li>Kami dapat menangguhkan afiliasi yang memakai spam, iklan menyesatkan, atau membeli dengan kodenya sendiri.</li></ul>'
                        .'<h2>5. Konten</h2><p>Ringkasan di Readora ditulis untuk membantu memahami gagasan utama buku dan tidak menggantikan buku aslinya. Seluruh ringkasan, audio, dan desain adalah milik Readora atau pemberi lisensinya dan tidak boleh disalin, dijual kembali, atau disebarluaskan tanpa izin tertulis.</p>'
                        .'<h2>6. Komunitas</h2><p>Komentar dan foto harus sopan dan tidak mengandung promosi, ujaran kebencian, konten dewasa, atau bocoran isi tanpa peringatan. Kami dapat menyembunyikan konten yang melanggar dan membatasi akun yang berulang kali melanggar.</p>'
                        .'<h2>7. Libbi</h2><p>Jawaban Libbi dibuat oleh AI berdasarkan isi ringkasan dan dapat keliru. Gunakan dengan pertimbanganmu sendiri, terutama untuk keputusan keuangan, hukum, atau kesehatan.</p>'
                        .'<h2>8. Batasan tanggung jawab</h2><p>Readora disediakan sebagaimana adanya. Kami berusaha menjaga layanan tetap tersedia, tetapi tidak menjamin layanan bebas gangguan. Tanggung jawab kami terbatas pada nilai paket yang kamu bayar dalam 12 bulan terakhir.</p>'
                        .'<h2>9. Perubahan dan hukum yang berlaku</h2><p>Kami dapat memperbarui syarat ini dan akan memberi tahu perubahan penting melalui aplikasi. Syarat ini tunduk pada hukum Republik Indonesia.</p>'
                        .'<h2>10. Kontak</h2><p>Pertanyaan tentang syarat layanan dapat dikirim ke halo@readora.id.</p>',
                ],
                'en' => [
                    'title' => 'Terms of Service',
                    'excerpt' => 'The rules for using Readora: accounts, plans, Libbi tokens, affiliates, and content.',
                    'body' => '<p>By creating an account or using Readora, you agree to these terms.</p>'
                        .'<h2>1. Accounts</h2><p>You must be at least 13 or use Readora with a parent\'s permission. Keep your password safe. One account per person; the Family plan uses invite codes so each member has their own account.</p>'
                        .'<h2>2. Plans</h2><p>Plans last for the length and number of accounts shown at purchase and do not renew automatically. Price changes never affect a plan you already paid for. Unpaid orders expire after 24 hours.</p>'
                        .'<h2>3. Libbi tokens</h2><p>Tokens let you keep asking Libbi after the daily allowance. They never expire, cannot be exchanged for money, and cannot move to another account.</p>'
                        .'<h2>4. Affiliates</h2><p>Affiliates must disclose that they earn a commission. Commissions can be withdrawn after the 7 day refund window and are cancelled when an order is refunded. Spam or self-referrals lead to suspension.</p>'
                        .'<h2>5. Content</h2><p>Summaries help you understand a book\'s main ideas and do not replace the book. All summaries, audio, and design belong to Readora or its licensors and may not be copied or resold.</p>'
                        .'<h2>6. Community and Libbi</h2><p>Keep comments respectful and free of spam or spoilers. Libbi\'s answers are written by AI and can be wrong; use your own judgement.</p>'
                        .'<h2>7. Liability and law</h2><p>Readora is provided as is. Our liability is limited to what you paid in the last 12 months. These terms follow the laws of the Republic of Indonesia.</p>'
                        .'<h2>8. Contact</h2><p>Email halo@readora.id with any questions.</p>',
                ],
                'ms' => [
                    'title' => 'Terma Perkhidmatan',
                    'excerpt' => 'Peraturan menggunakan Readora: akaun, pelan, token Libbi, afiliasi dan kandungan.',
                    'body' => '<p>Dengan membuat akaun atau menggunakan Readora, anda bersetuju dengan terma berikut.</p>'
                        .'<h2>1. Akaun</h2><p>Anda mestilah berumur sekurang-kurangnya 13 tahun atau menggunakan Readora dengan izin ibu bapa. Satu akaun untuk satu orang.</p>'
                        .'<h2>2. Pelan</h2><p>Pelan sah mengikut tempoh dan bilangan akaun semasa pembelian dan tidak diperbaharui secara automatik. Pesanan yang tidak dibayar tamat selepas 24 jam.</p>'
                        .'<h2>3. Token Libbi</h2><p>Token tidak tamat tempoh, tidak boleh ditukar dengan wang dan tidak boleh dipindahkan.</p>'
                        .'<h2>4. Afiliasi</h2><p>Komisen boleh dikeluarkan selepas tempoh bayaran balik 7 hari dan dibatalkan jika pesanan dibayar balik.</p>'
                        .'<h2>5. Kandungan</h2><p>Ringkasan tidak menggantikan buku asal dan tidak boleh disalin atau dijual semula.</p>'
                        .'<h2>6. Undang-undang</h2><p>Terma ini tertakluk kepada undang-undang Republik Indonesia. Hubungi halo@readora.id untuk sebarang soalan.</p>',
                ],
            ],
            'refund' => [
                'id' => [
                    'title' => 'Kebijakan Refund',
                    'excerpt' => 'Kapan kamu bisa meminta pengembalian dana, cara mengajukannya, dan berapa lama prosesnya.',
                    'body' => '<p>Kami ingin kamu puas dengan Readora. Jika paket yang kamu beli tidak sesuai harapan, kamu dapat mengajukan refund dengan ketentuan berikut.</p>'
                        .'<h2>Syarat pengajuan</h2><ul><li>Diajukan paling lambat 7 hari setelah pembayaran berhasil.</li><li>Diajukan dari halaman Pesanan di aplikasi, disertai alasan singkat.</li><li>Satu order hanya dapat diajukan refund satu kali.</li></ul>'
                        .'<h2>Yang tidak dapat di-refund</h2><ul><li>Token Libbi yang sudah dipakai sebagian atau seluruhnya.</li><li>Order yang diajukan lebih dari 7 hari setelah pembayaran.</li><li>Akun yang ditangguhkan karena melanggar Syarat Layanan.</li></ul>'
                        .'<h2>Proses</h2><ol><li>Tim kami meninjau setiap pengajuan secara manual dalam 2 hari kerja.</li><li>Selama ditinjau, akses paket tetap aktif.</li><li>Jika disetujui, akses paket dihentikan dan dana dikembalikan ke metode pembayaran asal dalam 3 sampai 14 hari kerja, tergantung bank atau e-wallet.</li><li>Jika ditolak, kamu akan menerima alasannya di halaman Pesanan.</li></ol>'
                        .'<h2>Paket Keluarga</h2><p>Refund paket Keluarga menghentikan akses pemilik dan semua anggota yang sudah bergabung.</p>'
                        .'<h2>Pembayaran ganda</h2><p>Jika kamu tidak sengaja membayar dua kali untuk order yang sama, pembayaran kedua selalu kami kembalikan penuh tanpa batas 7 hari.</p>'
                        .'<h2>Afiliasi</h2><p>Komisi afiliasi dari order yang di-refund akan dibatalkan.</p>'
                        .'<h2>Bantuan</h2><p>Butuh bantuan? Hubungi halo@readora.id dengan menyertakan nomor order.</p>',
                ],
                'en' => [
                    'title' => 'Refund Policy',
                    'excerpt' => 'When you can ask for your money back, how to ask, and how long it takes.',
                    'body' => '<p>We want you to be happy with Readora. If a plan is not right for you, you can ask for a refund on these terms.</p>'
                        .'<h2>Who can ask</h2><p>Ask from the Orders page in the app within 7 days of a successful payment, with a short reason. Each order can be refunded once.</p>'
                        .'<h2>What cannot be refunded</h2><p>Libbi tokens that were used, orders older than 7 days, and accounts suspended for breaking the Terms of Service.</p>'
                        .'<h2>How it works</h2><p>Our team reviews every request within 2 working days, and your plan stays active meanwhile. If approved, access ends and the money returns to your original payment method within 3 to 14 working days. A refused request shows its reason on the Orders page.</p>'
                        .'<h2>Double payments</h2><p>If you paid twice for the same order, we always return the second payment in full.</p>'
                        .'<h2>Help</h2><p>Email halo@readora.id with your order number.</p>',
                ],
                'ms' => [
                    'title' => 'Dasar Bayaran Balik',
                    'excerpt' => 'Bila anda boleh meminta bayaran balik dan cara memohonnya.',
                    'body' => '<p>Kami mahu anda berpuas hati dengan Readora. Jika pelan tidak sesuai, anda boleh memohon bayaran balik mengikut syarat berikut.</p>'
                        .'<h2>Syarat</h2><p>Mohon dari halaman Pesanan dalam masa 7 hari selepas pembayaran berjaya, dengan sebab ringkas.</p>'
                        .'<h2>Proses</h2><p>Permohonan disemak dalam 2 hari bekerja. Jika diluluskan, akses ditamatkan dan wang dikembalikan dalam 3 hingga 14 hari bekerja.</p>'
                        .'<h2>Pembayaran berganda</h2><p>Pembayaran kedua untuk pesanan yang sama sentiasa dikembalikan sepenuhnya.</p>'
                        .'<h2>Bantuan</h2><p>Hubungi halo@readora.id dengan nombor pesanan anda.</p>',
                ],
            ],
            'tentang' => [
                'id' => [
                    'title' => 'Tentang Readora',
                    'excerpt' => 'Kenapa kami membuat Readora dan siapa yang ingin kami bantu.',
                    'body' => '<p>Readora lahir dari satu pertanyaan sederhana: bagaimana orang yang sibuk tetap bisa belajar dari buku-buku terbaik? Banyak dari kita ingin membaca lebih banyak, tetapi waktu luang yang panjang jarang datang.</p>'
                        .'<h2>Apa yang kami buat</h2><p>Readora merangkum gagasan utama buku nonfiksi dan fiksi pilihan dalam 3, 5, dan 10 menit. Setiap ringkasan tersedia dalam teks dan audio, dalam bahasa Indonesia, English, dan Melayu. Libbi, asisten AI kami, membantu menjawab pertanyaan tentang isi buku dan menunjukkan bab sumbernya.</p>'
                        .'<h2>Cara kami menulis</h2><ul><li>Setiap ringkasan disusun bab demi bab dan ditinjau editor sebelum terbit.</li><li>Kami menulis dengan bahasa yang ringan tanpa menghilangkan maksud penulis.</li><li>Ringkasan bukan pengganti buku. Jika sebuah buku bermanfaat, kami mendorongmu membaca versi lengkapnya.</li></ul>'
                        .'<h2>Untuk siapa</h2><p>Untuk pekerja yang menghabiskan waktu di perjalanan, mahasiswa yang ingin memahami banyak topik, orang tua yang ingin membaca bersama keluarga, dan siapa saja yang ingin terus belajar.</p>'
                        .'<h2>Hubungi kami</h2><p>Kami senang mendengar masukanmu. Kirim email ke halo@readora.id.</p>',
                ],
                'en' => [
                    'title' => 'About Readora',
                    'excerpt' => 'Why we built Readora and who we want to help.',
                    'body' => '<p>Readora started with a simple question: how can busy people keep learning from great books? Most of us want to read more, but long stretches of free time rarely come.</p>'
                        .'<h2>What we make</h2><p>Readora sums up the key ideas of selected books in 3, 5, and 10 minutes, in text and audio, in Indonesian, English, and Malay. Libbi, our AI assistant, answers questions about the book and points to the chapter it used.</p>'
                        .'<h2>How we write</h2><p>Every summary goes chapter by chapter and is reviewed by an editor. Summaries do not replace books; when one helps you, we encourage you to read the whole thing.</p>'
                        .'<h2>Say hello</h2><p>We love feedback. Email halo@readora.id.</p>',
                ],
                'ms' => [
                    'title' => 'Tentang Readora',
                    'excerpt' => 'Mengapa kami membina Readora dan siapa yang ingin kami bantu.',
                    'body' => '<p>Readora bermula daripada satu soalan mudah: bagaimana orang yang sibuk boleh terus belajar daripada buku terbaik?</p>'
                        .'<h2>Apa yang kami buat</h2><p>Readora meringkaskan idea utama buku pilihan dalam 3, 5 dan 10 minit, dalam teks dan audio, dalam bahasa Indonesia, Inggeris dan Melayu. Libbi membantu menjawab soalan tentang isi buku.</p>'
                        .'<h2>Hubungi kami</h2><p>Hantar maklum balas anda ke halo@readora.id.</p>',
                ],
            ],
        ];
    }
}
