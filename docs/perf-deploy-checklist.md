# Checklist Deploy Performa — Readora di Laravel Cloud

Dokumen ini berisi langkah konfigurasi, bukan perubahan kode. Lakukan di dashboard Laravel Cloud atau lewat Cloud CLI, lalu **redeploy** environment setiap kali env, resource, atau secret berubah.

Konteks: hasil pengukuran dan alasan setiap item ada di [`perf-audit.md`](perf-audit.md).

## 1. Build dan deploy command

- [ ] **Build command:**

  ```bash
  composer install --no-dev --optimize-autoloader && npm ci && npm run build && php artisan optimize
  ```

  `php artisan optimize` membuat cache config, route, view, dan event. Jalankan saat build, bukan saat deploy, karena perubahan filesystem di deploy command tidak dipertahankan.
- [ ] **Deploy command:** cukup `php artisan migrate --force`.
  - Ini juga menjalankan migration index dari Fase 1 (`2026_11_28_222324_add_performance_indexes`).
  - Index dibuat di tabel `books`, `reading_progress`, `users`, `orders`, dan `summary_translations`. Di tabel besar, cek dulu durasinya di staging, karena batas waktu deploy command 15 menit.
- [ ] **Jangan** menambahkan `queue:restart`, `optimize:clear`, atau `storage:link` ke deploy command. Cloud mengurus restart worker, dan filesystem deploy tidak persisten.
- [ ] Pastikan `APP_ENV=production` dan `APP_DEBUG=false`.
  - `Model::preventLazyLoading` dan `DB::prohibitDestructiveCommands` bergantung pada `APP_ENV`.
  - Debug mode memperlambat response dan membocorkan detail error.

## 2. Cache dan session ke Laravel Valkey (dampak terbesar)

Saat ini `CACHE_STORE=database` dan `SESSION_DRIVER=database`. Akibatnya:

- Setiap cache hit = 1–2 query ke tabel `cache`. Ini sebabnya Fase 2 menurunkan waktu respons, tapi tidak menurunkan jumlah query.
- Rate limiter API (`throttle:api`) menulis ke tabel `cache` dengan `SELECT … FOR UPDATE` dan `UPDATE` di setiap request mobile.
- Setiap request web membaca dan menulis tabel `sessions`.

Langkah:

- [ ] Buat resource **Laravel Valkey** di region yang sama dengan aplikasi, lalu attach ke environment. Variabel koneksi Redis diinject otomatis.
- [ ] Set `CACHE_STORE=redis` dan `SESSION_DRIVER=redis`.
- [ ] Pastikan extension `phpredis` tersedia. `.env.example` memakai `REDIS_CLIENT=phpredis`, jadi cek di environment Cloud atau ganti ke `predis` (dependency baru, butuh persetujuan).
- [ ] **Saat pindah:**
  - Semua user akan logout sekali, karena session lama ada di tabel `sessions`.
  - Hitungan rate limit akan reset.
  - Cache aplikasi mulai kosong. `CatalogCache` dan `LeaderboardCache` membuat versi baru dengan sendirinya, jadi tidak ada data basi.
  - Jadwalkan di jam sepi.
- [ ] Setelah stabil, tabel `cache` dan `sessions` boleh dikosongkan (bukan di-drop, karena migration-nya tetap ada).

## 3. Queue worker

Pekerjaan berat sudah berjalan di queue, dan memang harus tetap di sana:

| Job | Timeout |
|---|---|
| `GenerateSummaryAudio` | 1.800 s |
| `GenerateSummaryDraft` | 330 s |
| `SyncRingkasPahamBooks` | 300 s |
| `GenerateDeepDive` | 270 s |

Langkah:

- [ ] Gunakan **managed queue** Cloud (worker terpisah dan autoscale), atau background process `queue:work` di Worker cluster.
- [ ] **Kalau queue pindah ke Redis (`QUEUE_CONNECTION=redis`):** set `REDIS_QUEUE_RETRY_AFTER=1900`.
  - Default `config/queue.php` untuk Redis adalah 90 detik.
  - Job audio (timeout 1.800 s) akan dianggap gagal dan dijalankan ulang di tengah proses, sehingga biaya OpenAI dobel.
  - Koneksi `database` sekarang sudah memakai 1.900 s.
- [ ] Atur timeout worker sedikit di atas timeout job terpanjang (≥ 1.800 s), atau pisahkan job audio ke queue sendiri dengan worker ber-timeout panjang.
- [ ] Jangan pakai compute **scale-to-zero** untuk worker yang menjalankan job audio, karena job panjang bisa terputus saat sleep timeout.

## 4. Scheduler

- [ ] Aktifkan scheduler di satu cluster (App atau Worker).
- [ ] **Kalau environment punya lebih dari 1 replika:** `readora:expire-orders` dan `sanctum:prune-expired` di `routes/console.php` perlu `->onOneServer()`. Itu perubahan kode, jadi lakukan sebelum menambah replika.
  - `withoutOverlapping()` saja tidak mencegah dua server menjalankan tugas yang sama di menit yang sama.
  - `onOneServer` butuh cache store bersama (Valkey, poin 2).

## 5. File storage (wajib benar sebelum menambah replika)

Filesystem Cloud bersifat ephemeral dan tidak dibagi antar replika.

- [ ] **Disk `public`** (cover buku, foto penulis, avatar, logo/favicon, gambar konten):
  - Attach bucket **Cloud Object Storage publik** dengan nama disk `public`.
  - Pasang `league/flysystem-aws-s3-v3` (dependency baru, butuh persetujuan).
  - Jangan set `visibility: 'public'` per file, karena R2 menolaknya.
- [ ] **Audio ringkasan (`SummaryAudioStorage::DISK = 'local'`)** saat ini ditulis ke filesystem lokal. Di Cloud, file audio akan **hilang setiap deploy** dan tidak terlihat dari replika lain.
  - Perlu bucket **privat** sebagai disk default, lalu `SummaryAudioStorage` diarahkan ke disk tersebut (perubahan kode).
  - Endpoint audio sudah memakai signed URL, jadi bucket privat cocok.
- [ ] Setelah bucket terpasang, pindahkan file yang sudah ada dari storage lama.

## 6. Kompresi, HTTP/2, dan aset

- [ ] Cloud melayani aplikasi lewat edge network dengan TLS otomatis. Verifikasi di environment yang sudah live:
  - Response HTML dan JSON memakai `content-encoding: br` atau `gzip`.
  - Protokolnya HTTP/2 atau HTTP/3. Cek di DevTools, kolom Protocol.

  Belum diverifikasi di sini karena belum ada environment Cloud.
- [ ] Aset `/build/assets/*` memakai nama file ber-hash, jadi aman di-cache selamanya. Cek header `cache-control` untuk aset ini di environment live. Kalau belum `immutable` atau ber-`max-age` panjang, atur lewat pengaturan edge cache Cloud.
- [ ] Setelah deploy yang mengubah aset, edge cache tidak perlu di-purge, karena nama file berubah. Purge hanya diperlukan kalau ada halaman HTML yang di-cache di edge.

## 7. Verifikasi setelah deploy

- [ ] Buka `admin/analytics`: header tampil dulu, lalu laporan menyusul (deferred).
- [ ] Buka editor blog: editor Tiptap termuat, dan simpan tetap berhasil.
- [ ] Cek log Cloud: tidak ada `LazyLoadingViolationException` (seharusnya mati di production) dan tidak ada error koneksi Redis.
- [ ] Cek metrik database: jumlah query per request turun setelah Valkey aktif, karena tabel `cache` dan `sessions` tidak lagi dibaca di setiap request.
- [ ] Cek queue: job audio selesai tanpa diulang (`tries = 1`, jadi job ulang akan tercatat gagal).
