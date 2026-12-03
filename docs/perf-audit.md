# Audit Performa Load Data — Readora

Tanggal: 28 November 2026 · Fase 0 (read-only, belum ada kode yang diubah)

## Ringkasan

- **Hari ini belum ada halaman yang lambat.** Semua halaman dan endpoint yang diukur selesai di bawah 31 ms dengan 4–20 query. Penyebabnya data lokal masih kecil: `summary_translations`, `summary_chapters`, dan `reading_progress` kosong, dan hanya ada 2 summary.
- **Risiko terbesar muncul saat data tumbuh:**
  - Statistik per buku di analytics (5 subquery berkorelasi untuk *semua* buku di setiap halaman).
  - Polling 4–5 detik di editor buku dan editor ringkasan, yang tetap membangun ulang seluruh props, termasuk teks panjang.
  - Filter "buku yang bisa dibaca" di API (`EXISTS` bersarang di setiap halaman).
  - Leaderboard tanpa cache.
- **Biaya tetap di setiap request:**
  - Cache store `database`: setiap `Cache::get` = 1 query.
  - Rate limiter API ikut memakai cache store yang sama.
  - `SettingRepository` dibaca berulang tanpa memo, sampai 7× per request.
- **Frontend sudah cukup sehat:**
  - Halaman sudah lazy (54 chunk dinamis).
  - ApexCharts sudah `React.lazy`.
  - Semua search sudah di-debounce 300 ms.
  - Masalah utamanya: visit list/filter tidak memakai `only: [...]`, jadi setiap ketikan search menghitung ulang semua props.

## Metodologi

- **Baseline backend:** skrip sementara (di luar repo) yang memanggil HTTP kernel langsung untuk 34 halaman/endpoint GET.
  - Sebagai admin, member, dan guest, dengan header Inertia dan auth Sanctum.
  - Semua berjalan di dalam satu transaksi DB yang di-rollback, jadi data lokal tidak berubah.
  - Dua pass per halaman: pass 1 cache dingin, pass 2 cache hangat. Tabel di bawah memakai pass 2.
- **Data lokal saat diukur:** 1.528 buku, 1.190 penulis, 121 user, 77 order, 14 kategori, 2 summary, 0 summary_translations, 0 reading_progress, 117 search_logs.
- **Lingkungan:** MySQL, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `APP_ENV=local`.
- **Bundle:** output `npm run build` (Vite+/rolldown), ukuran mentah dan gzip.
- **Audit kode:** controller Inertia, API V1, repository/action/service, migration, dan `resources/js`.

> Karena data kecil, angka baseline lebih berguna sebagai pembanding sebelum/sesudah (jumlah query, payload) daripada sebagai ukuran kecepatan. Prioritas di bawah memperhitungkan pertumbuhan data.

## Baseline (pass 2, cache hangat)

| Halaman / endpoint | Status | Query | Waktu query | Total | Payload | Query duplikat |
|---|---|---|---|---|---|---|
| `GET /` (guest) | 200 | 10 | 5,4 ms | 15,3 ms | 13,9 KB | `count(*) books` ×2, cache ×2 |
| `GET /dashboard` (member) | 200 | 4 | 0,6 ms | 3,2 ms | 0,8 KB | – |
| `GET /books/{slug}/content` (member) | 200 | 8 | 1,4 ms | 3,7 ms | 0,1 KB | cache ×3 |
| `GET /dashboard` (admin) | 200 | 5 | 0,8 ms | 3,1 ms | 0,8 KB | – |
| `admin/books` | 200 | 10 | 1,7 ms | 10,8 ms | 9,1 KB | cache ×2 |
| `admin/books/create` | 200 | 10 | 1,4 ms | 7,4 ms | 3,5 KB | cache ×4 |
| `admin/books/{id}/edit` | 200 | **20** | 3,6 ms | 11,7 ms | 4,3 KB | cache ×4 |
| `admin/books/{id}/setup` | 200 | 13 | 1,6 ms | 5,5 ms | 1,5 KB | cache ×6 |
| `admin/books/lookup?search=a` | 200 | 7 | 4,0 ms | 7,3 ms | 5,8 KB | – |
| `admin/summaries` | 200 | 11 | 2,2 ms | 7,2 ms | 2,3 KB | cache ×3 |
| `admin/summaries?view=missing` | 200 | 12 | 4,8 ms | 13,8 ms | 7,9 KB | cache ×3 |
| `admin/analytics` | 200 | 10 | 2,2 ms | 7,5 ms | 2,5 KB | – |
| `admin/analytics/books` | 200 | 7 | **9,4 ms** (dingin 17,7) | 16,6 ms | 8,4 KB | – |
| `admin/analytics/search` | 200 | 9 | 1,7 ms | 6,5 ms | 1,8 KB | – |
| `admin/activity` | 200 | 9 | 1,7 ms | 7,4 ms | 7,0 KB | – |
| `admin/users` | 200 | 7 | 1,3 ms | 8,3 ms | 6,7 KB | – |
| `admin/users/{id}` | 200 | 13 | 2,1 ms | 5,7 ms | 1,5 KB | – |
| `admin/orders` | 200 | 9 | 1,5 ms | 8,7 ms | 7,0 KB | – |
| `admin/authors` | 200 | 8 | 2,5 ms (dingin 21,6) | 10,2 ms | 5,3 KB | – |
| `admin/categories` | 200 | 8 | 1,6 ms | 6,6 ms | 2,7 KB | – |
| `admin/comments` | 200 | 6 | 1,0 ms | 4,2 ms | 1,4 KB | – |
| `admin/coupons` | 200 | 6 | 1,0 ms | 4,3 ms | 1,4 KB | – |
| `admin/content/blog` | 200 | 6 | 0,9 ms | 4,2 ms | 1,5 KB | – |
| `admin/settings/general` | 200 | 6 | 0,9 ms | 3,3 ms | 1,0 KB | cache ×3 |
| `api/v1/books` | 200 | 7 | 1,0 ms | 2,0 ms | 0,5 KB | cache ×4 |
| `api/v1/categories` | 200 | 7 | 1,0 ms | 1,7 ms | 0,0 KB | cache ×4 |
| `api/v1/authors/{slug}` | 200 | 9 | 1,2 ms | 2,0 ms | 0,1 KB | cache ×4 |
| `api/v1/settings` | 200 | 9 | 1,1 ms | 1,6 ms | 0,2 KB | **cache ×7** + `lock for update` |
| `api/v1/plans` | 200 | 7 | 0,9 ms | 1,4 ms | 0,0 KB | cache ×4 |
| `api/v1/banners` | 200 | 7 | 0,9 ms | 1,5 ms | 0,0 KB | cache ×4 |
| `api/v1/library/continue` | 200 | 7 | 0,9 ms | 1,6 ms | 0,0 KB | cache ×4 |
| `api/v1/me` | 200 | 7 | 1,1 ms | 1,9 ms | 0,2 KB | cache ×4 |

Catatan:

- **Endpoint detail buku tidak terukur.** `api/v1/books/{slug}` dan `.../summaries/{id}` mengembalikan 404, karena tidak ada buku yang sudah terbit dan punya summary terbit di data lokal. Endpoint ini perlu diukur ulang dengan seed yang sesuai sebelum Fase 1.
- **Rincian kolom "cache ×N":** jumlah `select * from cache where key in (?)` per request, berasal dari `SettingRepository::stored()` dan rate limiter. Di API, setiap request `throttle:api` juga menulis ke tabel `cache` (`lock for update` + `update`).
- **Query yang selalu ada di halaman web:** `sessions` select + update (session driver `database`).

## Bundle frontend

| Chunk | Mentah | Gzip | Dimuat di |
|---|---|---|---|
| `react-apexcharts.esm` | 934 KB | 273 KB | Hanya halaman analytics, sudah `React.lazy` (`components/charts/apex-chart.tsx:6`) |
| `rich-text-field` (Tiptap) | 415 KB | 130 KB | Hanya `admin/content/form` dan `admin/summaries/edit` |
| `wayfinder` (sebenarnya vendor inti: react-dom, Inertia, qs) | 377 KB | 116 KB | Semua halaman (static import entry) |
| `app` (entry + layout + shell admin) | 192 KB | 47 KB | Semua halaman, termasuk guest/welcome |
| `date-time-field` (react-day-picker + date-fns) | 100 KB | 27 KB | banners, coupons, activity, users/show |
| `data-table` (TanStack Table) | 55 KB | 14 KB | Halaman list admin |

- JS awal setiap halaman: sekitar **651 KB mentah** (15 file static import dari entry).
- CSS `app`: 125 KB.

## Temuan

Severity: **H** = tinggi, **M** = sedang, **L** = rendah.

### A. Lintas halaman (setiap request)

| # | Temuan | Lokasi | Sev |
|---|---|---|---|
| A1 | **Cache store `database`.** Setiap `Cache::get` = 1 SELECT plus unserialize. Rate limiter `throttle:api` menulis ke tabel `cache` dengan transaksi + `lockForUpdate` di setiap request API. | `.env` `CACHE_STORE`, `AppServiceProvider.php:62`, `routes/api.php:38` | H (prod) |
| A2 | **`SettingRepository::stored()` tanpa memo per request.** Tercatat sampai 6× di `admin/books/{id}/setup` dan 7× di `api/v1/settings`. | `SettingRepository.php:20-23, 117-128`, `BookSetupController.php:47,49,53,65`, `CatalogController.php:24-25` | M |
| A3 | **`share()` menghitung `branding()` secara eager di setiap request web**, termasuk JSON, redirect POST, dan stream audio. | `HandleInertiaRequests.php:41` | M |
| A4 | **`auth.user` mengirim model User utuh**, misalnya `deactivated_at`, `show_on_leaderboard`, dan `two_factor_confirmed_at`. | `HandleInertiaRequests.php:51` | L |
| A5 | **Sanctum menulis `last_used_at`** di setiap request API yang terautentikasi. | bawaan Sanctum | L–M |
| A6 | **`notificationCount` dihitung di setiap full visit admin**, termasuk setiap ketikan search, karena visit list tidak memakai `only`. | `HandleInertiaRequests.php:54-56` | L |

### B. Halaman admin / web (Inertia)

| # | Temuan | Lokasi | Sev |
|---|---|---|---|
| B1 | **Statistik per buku:** 5 subquery berkorelasi (readers, completed, listeners, saves, comments) dihitung untuk *semua* buku sebelum `LIMIT`, karena default sort `readers_count`. Akan memburuk seiring `reading_progress` tumbuh. | `AnalyticsRepository.php:132-153` | H |
| B2 | **Polling di edit buku membangun ulang seluruh props.** Poll `deepDives` tiap 4 s dan `summaries` tiap 5 s memakai `only`, tapi `book`, `summaries`, `categories`, dan `locales` bukan closure. Setiap poll menjalankan sekitar 14 query, termasuk `load()` 7 relasi dan `SELECT *` books dengan JSON `ai_profile`. | `BookController.php:157-236`, `deep-dive-panel.tsx:35`, `summary-matrix.tsx:89` | H |
| B3 | **Polling di editor ringkasan memuat ulang longText semua bab** dan JSON draf setiap 4–5 s. | `SummaryTranslationController.php:32-94`, `summaries/edit.tsx:48`, `summary-draft-panel.tsx:81` | H |
| B4 | **Visit list tidak memakai `only`.** Search, filter, sort, dan ganti halaman di semua halaman list menghitung ulang semua props plus shared props. Terburuk di `admin/summaries`: `counts()` menjalankan 4 agregat, termasuk `whereDoesntHave` bersarang ke 1.528 buku, di setiap ketikan. | `hooks/use-list-table.ts:64-74`, `pages/admin/books/index.tsx:178-189`, `pages/welcome.tsx:72-76`, `SummaryLibraryController.php:58,165-176` | H |
| B5 | **Overview dashboard admin tanpa cache.** Sekitar 12 agregat per kunjungan, meski sudah `Inertia::defer`. | `DashboardController.php:50-98` | M |
| B6 | **Analytics overview menghitung `revenue()` + `funnel()` secara sinkron**, tanpa cache dan tanpa defer. Di-prefetch saat hover sidebar, jadi hover saja sudah memicu query berat. | `AnalyticsRepository.php:70-124`, `AnalyticsController.php:27-32,72-75`, `nav-main.tsx:38` | M |
| B7 | **`relatedPreview` di edit buku** adalah closure tapi tidak di-defer. Scan katalog lewat `RelatedBookFinder` di setiap full load. | `BookController.php:235`, `RelatedBookFinder.php:26-44` | M |
| B8 | **Katalog publik:** `mainCategoryCounts()` (`whereHas` + `withCount`, tanpa select) dan `count()` buku dihitung di setiap kunjungan guest, plus `count(*)` ganda. | `HomeController.php:32-33`, `BookRepository.php:119-131,164-167` | M |
| B9 | **Query redundan kecil:** `translations()->pluck` padahal relasi sudah di-load, `book()->first()` untuk `ai_profile` yang sudah ada, dan `isLastActiveAdmin` dihitung 2×. | `BookSetupController.php:66`, `SummaryTranslationController.php:94`, `UserController.php:104-105,122,126` | L |
| B10 | **`BookContentController` memuat `SELECT *` books**, termasuk `ai_profile`. Buku managed tidak di-cache. | `BookContentController.php:23-27,57-75` | L |

### C. API V1 (Flutter)

| # | Temuan | Lokasi | Sev |
|---|---|---|---|
| C1 | **`books.index`:** filter `whereHas('summaries.translations')` (EXISTS bersarang) dijalankan di query halaman *dan* di COUNT paginasi. Sort `created_at` / `rating` / `rating_count` tidak punya index, jadi filesort. | `Api/V1/BookController.php:63-70,169-176` | H |
| C2 | **`books.show`:** `RelatedBookFinder` tanpa cache di setiap view. Polanya OR + EXISTS + `ORDER BY CASE`, total sekitar 20 query per endpoint. | `RelatedBookFinder.php:26-44`, `Api/V1/BookController.php:157-161` | H |
| C3 | **Leaderboard:** GROUP BY atas `reading_progress ⋈ users` di setiap request, tanpa cache. Periode `all` men-scan semua baris yang selesai. | `LearningController.php:228-244` | H |
| C4 | **`summaries.show`:** setiap bab mengirim `content` (HTML) *dan* `content_text` (regex dihitung di setiap request), jadi payload sekitar 2×. Tanpa cache. | `SummaryController.php:56-63`, `HtmlSanitizer.php:97-113` | M–H |
| C5 | **Endpoint referensi tanpa cache dan tanpa HTTP cache header:** categories (2 subquery berkorelasi per kategori), plans, faqs, testimonials, banners, pages. | `CatalogController.php:43-53,91`, `MarketingController.php`, `EngagementController.php:26-31` | M |
| C6 | **Playlists & reading plans memakai `get()` tanpa batas**, masing-masing eager-load sampai 100 buku. | `LearningController.php:102-106,166-170` | M |
| C7 | **Audio:** setiap HTTP Range request (seek) mengulang binding, 3 eager load, cek membership, dan `exists` di disk. | `AudioController.php:24-36` | M |
| C8 | **`updateProgress` (ping sering):** EXISTS membership 2×, lalu streak `firstOrCreate` + `lockForUpdate` + update di setiap ping. | `ReadingController.php:44,53`, `ContentAccess.php:44`, `RecordReadingProgressAction.php:44-59` | M |
| C9 | **Search pakai `LIKE '%…%'`** di books dan book_translations, jadi full scan. | `Api/V1/BookController.php:49-54`, `BookRepository.php:104,220-221` | M |
| C10 | **Binding `{book:slug}` memakai `SELECT *`**, termasuk JSON `ai_profile`. | `routes/api.php:54-56,103` | L–M |

### D. Index database (MySQL; FK sudah otomatis ter-index)

| Index usulan | Dipakai di | Sev |
|---|---|---|
| `books(status, created_at, id)` | Sort default katalog API | H |
| `reading_progress(completed_at, user_id)` | Leaderboard | H |
| `books(category_id, status)` | Filter kategori API, categories, related | M |
| `books(status, rating_count)` / `(status, rating, rating_count)` | Sort rating API, related | M |
| `users(role, created_at)` | Funnel analytics, dashboard, list user admin | M |
| `orders(status, paid_at)` | Revenue analytics | M |
| `orders(status, expires_at)` | `ExpireOrdersCommand` (cron) | M |
| `orders(created_at)`, `summary_translations(updated_at)` | Sort default list admin | L |

### E. Frontend

| # | Temuan | Lokasi | Sev |
|---|---|---|---|
| E1 | **Visit list tanpa `only`.** Lihat B4. | `use-list-table.ts:64` | H |
| E2 | **Setiap ketikan di editor ringkasan berat:** `JSON.stringify` semua bab 2×, `countWords` semua bab 2×, `getHTML()`, dan render ulang semua editor Tiptap. | `pages/admin/summaries/edit.tsx:61-62,126-172`, `rich-text-field.tsx:113-117` | M |
| E3 | **Shell admin ada di entry chunk** (sidebar, definisi Wayfinder sekitar 20 controller admin, notification sheet). Guest/welcome ikut mengunduh sekitar 47 KB gz. | `app.tsx:4-6`, `app-sidebar.tsx:3-22` | M |
| E4 | **Prefetch sidebar ke halaman analytics memicu query berat saat hover.** Lihat B6. | `nav-main.tsx:38` | M |
| E5 | **Tiptap dan date picker belum lazy** di dalam halaman yang memakainya. Dampaknya kecil karena keduanya sudah terpisah per halaman. | `rich-text-field.tsx:2-6`, `user-history.tsx` | L |
| E6 | **Konten buku di welcome di-fetch ulang setiap dialog dibuka**, tanpa cache. | `pages/welcome.tsx:396` | L |

Sudah baik dan tidak perlu diubah:

- Page resolver lazy (default `@inertiajs/vite`, tanpa `eager`).
- ApexCharts sudah `React.lazy`.
- Semua search sudah di-debounce 300 ms.
- Semua polling sudah memakai `only` dan bersyarat.
- Semua list admin sudah dipaginasi server, jadi virtualisasi tidak perlu.
- Ikon lucide memakai named import.
- Tidak ditemukan N+1 yang lolos dari `preventLazyLoading`.
- Accessor `*_url` tidak menjalankan query.

## Ranking prioritas

| Urutan | Temuan | Dampak | Effort | Fase |
|---|---|---|---|---|
| 1 | B4/E1: `only` di `useListTable`, `books/index`, `welcome` + `counts()`/kategori jadi closure atau `Inertia::once` | Tinggi | Rendah | 3 |
| 2 | B2 + B3: props non-poll di edit buku dan editor ringkasan jadi closure; `chapters` dipisah dari props yang di-poll | Tinggi | Rendah–sedang | 1 |
| 3 | A2 + A3: memo `SettingRepository::stored()` per request (`Cache::memo()` atau properti), `branding` jadi closure | Sedang (semua request) | Rendah | 2 |
| 4 | D: migration index baru (`books`, `reading_progress`, `users`, `orders`) | Tinggi saat data tumbuh | Rendah | 1 |
| 5 | C3 + C5: cache leaderboard, categories, plans, faqs, testimonials, banners dengan invalidasi di Action | Tinggi (API) | Sedang | 2 |
| 6 | B5 + B6 + E4: `Cache::flexible` overview dashboard dan analytics per periode; `Inertia::defer` + `<Deferred>` skeleton di analytics | Sedang | Sedang | 2–3 |
| 7 | C2 + B7: cache hasil `RelatedBookFinder` per (buku, locale); `relatedPreview` jadi `Inertia::defer` | Tinggi (API) | Sedang | 2–3 |
| 8 | B1: statistik per buku (agregat per metrik + cache, atau tabel ringkasan terjadwal) | Tinggi saat data tumbuh | Sedang–tinggi | 1–2 |
| 9 | B8: cache hitungan kategori dan total buku di katalog publik | Sedang | Rendah | 2 |
| 10 | C1: biaya EXISTS + COUNT di katalog API (lihat "Butuh keputusan") | Tinggi | Tinggi | 1 |
| 11 | E2: editor ringkasan (`ChapterEditor` memo, word count per bab, debounce `onChange`) | Sedang | Sedang | 4 |
| 12 | C8 + C7 + A5: memo membership per request, early-return streak, cache keputusan akses audio, kurangi tulis `last_used_at` | Sedang | Sedang | 1–2 |
| 13 | B9, B10, C6, C10, A4, E3, E5, E6: perbaikan kecil | Rendah | Rendah | 1–4 |

## Butuh keputusan sebelum dikerjakan

Item berikut mengubah perilaku, kontrak API, atau infrastruktur, sehingga di luar aturan "tanpa mengubah behavior":

1. **Cache/rate-limiter ke Redis (A1).** Ini perubahan infrastruktur, masuk checklist Fase 5. Di production dampaknya paling besar untuk API.
2. **Format `content_text` di `summaries.show` (C4).** Menghapus salah satu field mengubah kontrak API untuk Flutter. Alternatif yang aman: simpan plain text saat bab disimpan, atau cache payload.
3. **Search FULLTEXT (C9).** Mengubah hasil pencarian: pencocokan kata, bukan substring.
4. **Denormalisasi locale yang bisa dibaca atau `simplePaginate` di katalog API (C1).** Denormalisasi butuh tabel/kolom baru. `simplePaginate` menghilangkan `total` dan `last_page` di response API.
5. **Tabel ringkasan statistik buku (B1).** Tabel baru plus scheduler. Alternatif yang lebih ringan: cache agregat.
6. **Playlists/reading plans dipaginasi (C6).** Mengubah bentuk response API.

## Belum terverifikasi

- Endpoint API detail buku dan summary belum diukur (404 di data lokal). Butuh seed buku terbit dengan summary terbit.
- Jumlah query rate limiter per request API hanya terlihat sebagian (cache ×4 + 1 lock + 1 update di `api/v1/settings`).
- Klaim agent audit yang tidak saya cek baris per baris: C5–C10, B9–B10, E2–E6.
- Yang sudah saya cocokkan langsung ke kode: B1, B2, C1, C3, C4, A1–A3, dan `only` di `use-list-table`.

---

# Hasil

## Pengukuran ulang dengan data realistis

Baseline awal di atas memakai data lokal yang hampir kosong. Sebelum Fase 1, skrip pengukuran diperluas dengan fixture di dalam transaksi yang di-rollback, jadi data lokal tetap tidak berubah:

- 400 buku terbit, masing-masing dengan summary Indonesia terbit.
- 1 summary dengan 8 bab panjang.
- 18.150 baris `reading_progress`.

Request memakai `Accept-Language: id`, dan polling diukur sebagai partial reload Inertia sungguhan. Data ini mengungkap satu temuan yang tidak terlihat sebelumnya: `admin/analytics/books` butuh **8,2 detik** saat cache dingin dan 1,2 detik saat cache hangat.

## Fase 1 — Query backend

Perubahan:

- **Edit buku (B2):**
  - Semua props menjadi closure, dan relasi dimuat di dalam closure (`BookController::edit`).
  - Poll `deepDives` dan `summaries` tidak lagi memuat buku, terjemahan, penulis, kategori, atau opsi bahasa.
- **Editor ringkasan (B3):**
  - Isi bab dipindah ke prop baru `savedChapters`, yang tidak ikut di-poll.
  - `translation` dan `draft` menjadi closure.
  - `profile` draf memakai `$book->ai_profile` yang sudah termuat.
  - Satu-satunya perubahan di frontend: `translation.chapters` menjadi `savedChapters`.
- **Settings (A2):** `SettingRepository::stored()` memakai `Cache::memo()`, sehingga settings dibaca dari cache store paling banyak sekali per request. `save()` membuang memo lewat `Cache::memo()->forget()`.
- **Statistik buku (B1):** 5 subquery berkorelasi per buku diganti 3 agregat `GROUP BY` sekali jalan (left join derived table). Hasil dan urutan sort sama, dan test lama tetap lolos tanpa diubah.
- **Index baru** (`2026_11_28_222324_add_performance_indexes`):
  - `books(status, created_at, id)`
  - `books(status, rating, rating_count)`
  - `books(status, rating_count)`
  - `books(category_id, status)`
  - `reading_progress(completed_at, user_id)`
  - `users(role, created_at)`
  - `orders(status, paid_at)`
  - `orders(status, expires_at)`
  - `orders(created_at)`
  - `summary_translations(updated_at)`

  `down()` membuat ulang index FK `books.category_id`, karena MySQL membuangnya begitu composite `(category_id, status)` ada. Sudah diuji up → down → up.
- **Query redundan:**
  - `BookSetupController` tidak lagi query ulang locale terjemahan.
  - `BookContentController` hanya memilih `id, slug, managed_at`, bukan `SELECT *` dengan `ai_profile`.
- **Test baru:**
  - Poll `deepDives` tidak menyentuh tabel buku, summary, atau kategori.
  - Poll audio editor ringkasan tidak memuat `summary_chapters`.
  - `savedChapters` urut sesuai posisi bab.
  - Settings yang disimpan langsung terbaca di request yang sama.

### Sebelum / sesudah (cache hangat, fixture yang sama)

| Halaman / endpoint | Query | Waktu query | Payload |
|---|---|---|---|
| `admin/analytics/books` | 7 → 5 | **1.222 ms → 48 ms** (dingin: 8.205 ms) | 8,5 KB → 8,5 KB |
| `admin/books/{id}/edit` poll `deepDives` | 17 → **4** | 2,7 → 0,7 ms | sama |
| `admin/books/{id}/edit` poll `summaries` | 17 → **7** | 2,5 → 0,9 ms | sama |
| editor ringkasan poll `translation` (tiap 4 s) | 13 → **7** | 1,7 → 1,1 ms | **61,1 KB → 0,4 KB** |
| editor ringkasan poll `draft` (tiap 5 s) | 13 → 6 | 1,8 → 1,0 ms | sama |
| `admin/books/{id}/edit` (full) | 21 → 17 | ±sama | sama |
| `admin/books/{id}/setup` | 13 → 6 | 1,7 → 0,9 ms | sama |
| `admin/books/create` | 9 → 5 | 1,7 → 1,0 ms | sama |
| editor ringkasan (full) | 14 → 10 | sama | sama |
| `admin/summaries` | 16 → 13 | ±sama | sama |
| `admin/settings/general` | 6 → 3 | 1,1 → 0,3 ms | sama |
| `GET /` (guest) | 11 → 8 | 3,3 → 2,9 ms | sama |
| `books/{slug}/content` | 8 → 5 | 1,3 → 0,7 ms | sama |
| `api/v1/settings` | 9 → 6 | ±sama | sama |
| Halaman admin lain (users, orders, activity, authors, analytics) | −2 per halaman | sedikit turun | sama |

Endpoint API lain belum berubah jumlah query-nya. Sisa query cache di API berasal dari rate limiter `throttle:api` (A1, keputusan infrastruktur). Cache endpoint API dikerjakan di Fase 2.

Gate: 627 test lolos, `tsc` bersih, `npm run build` lolos, Pint bersih. `npm run check` melaporkan masalah format di 119 file yang sudah ada sejak sebelum fase ini, termasuk `summaries/edit.tsx` dan `types/admin-books.ts`. Tidak ada masalah format baru.

### Belum dikerjakan di Fase 1

- **B9 sebagian:** `isLastActiveAdmin` 2× dan `passkeys()->count()` di `admin/users/{id}`. Hanya terjadi saat membuka admin aktif lain, dampaknya kecil.
- **C1 (EXISTS di katalog API):** butuh keputusan, lihat "Butuh keputusan".
- **C10 (`SELECT *` di binding `{book:slug}`):** mengubah route binding untuk semua endpoint buku, jadi digabung dengan pekerjaan cache API di Fase 2.

## Fase 2 — Shared props & cache

Perubahan:

- **`CatalogCache` (`app/Services/CatalogCache.php`):** `Cache::flexible()` dengan kunci yang memuat versi katalog. Segar 10 menit, lalu boleh dipakai basi sampai 1 jam sambil di-refresh di latar.
  - **Data yang di-cache:**
    - hitungan kategori dan total buku di katalog publik
    - opsi kategori admin
    - `api/v1/categories` per bahasa
    - `api/v1/plans`
    - hasil `RelatedBookFinder` per (buku, bahasa)
  - **Invalidasi:** `saved`/`deleted` pada Book, BookTranslation, Summary, SummaryTranslation, Category(+Translation), SubCategory(+Translation), Author(+Translation), dan MembershipPlan memanggil `flush()`.
    - Flush berjalan **setelah commit** (`DB::afterCommit`), supaya request lain tidak sempat menyimpan data lama di bawah versi baru.
    - Upsert massal sync katalog (`BookRepository::upsertMany`) juga melakukan flush, karena upsert tidak memicu model event.
- **Overview dashboard admin:** `CatalogCache` dengan TTL [60, 300]. Perubahan buku langsung terlihat, sedangkan angka penjualan dan pembaca boleh telat sekitar 1–5 menit.
- **Analytics:** `revenue`, `funnel`, dan `searches` di-cache per tanggal periode dengan `Cache::flexible` [120, 600], sehingga hari baru otomatis memakai kunci baru.
- **Leaderboard (`LeaderboardCache`):** [60, 300] per periode dan minggu. `is_me` tetap dihitung per request. Cache langsung dibuang saat `show_on_leaderboard`, `name`, atau `deactivated_at` user berubah, atau user dihapus, jadi opt-out langsung hilang dari daftar.
- **Shared props:**
  - `name` dan `site` menjadi closure (tidak dihitung saat partial reload).
  - `auth.user` hanya berisi field yang dipakai frontend (`id, name, email, role, avatar_url, email_verified_at, created_at, updated_at`). Flag internal seperti `deactivated_at`, `show_on_leaderboard`, dan `two_factor_confirmed_at` tidak lagi dikirim.
- **Test baru:**
  - Kategori API langsung bertambah setelah buku terbit.
  - Related books langsung kehilangan buku yang di-unpublish.
  - Sync katalog langsung terhitung.
  - Opt-out leaderboard langsung hilang.
  - Overview dashboard dilayani dari cache, dan refresh saat buku berubah.
  - Test lama "query count does not grow" di dashboard sekarang membersihkan cache sebelum mengukur, supaya tetap mendeteksi N+1 di perhitungan overview.

### Sebelum → Fase 1 → Fase 2 (cache hangat, fixture yang sama)

| Halaman / endpoint | Query | Waktu query |
|---|---|---|
| `api/v1/leaderboard?period=all` | 7 → 7 → 8 | 9,8 → 13,8 → **0,7 ms** |
| `api/v1/categories` | 10 → 10 → 7 | 2,3 → 2,4 → **0,7 ms** |
| `api/v1/books/{slug}` (related books di-cache) | 26 → 26 → 25 | 4,1 → 6,0 → **2,7 ms** |
| `admin/books/{id}/edit` | 21 → 17 → 15 | 4,4 → 5,3 → **1,8 ms** |
| `admin/analytics` | 10 → 8 → 5 | 3,4 → 1,4 → 0,9 ms |
| `admin/analytics/search` | 9 → 7 → 4 | 1,4 → 1,1 → 0,5 ms |
| `admin/analytics/books` | 7 → 5 → 5 | 1.222 → 48 → 36 ms |
| `admin/books/create` | 9 → 5 → 4 | 1,7 → 1,0 → 0,5 ms |

**Catatan penting:** jumlah query di tabel ini hampir tidak turun di Fase 2, karena cache store lokal adalah `database`. Setiap cache hit tetap berupa 1–2 query ke tabel `cache` (nilai + penanda waktu `flexible`). Waktunya turun karena query berat diganti lookup berdasarkan primary key. Dengan Redis di production, query-query itu hilang dari database. Ini memperkuat rekomendasi A1 (lihat Fase 5).

Overview dashboard adalah deferred prop, jadi tidak ikut terukur di baris `admin dashboard`. Dampaknya dicakup oleh test cache dashboard.

Gate: 636 test lolos, `tsc` bersih, `npm run build` lolos, Pint bersih. Masalah format di `npm run check` tidak bertambah dari file Fase 2.

### Belum dikerjakan di Fase 2

- **`api/v1/faqs`, `testimonials`, `banners`:** tabel kecil dan dampaknya rendah. Banner punya jendela waktu tayang, jadi cache bisa menunda banner terjadwal. Tidak di-cache.
- **`notificationCount`:** tetap dihitung di setiap full visit admin (1 `COUNT` ber-index). Dampaknya berkurang di Fase 3 lewat `only` pada visit list.
- **Kategori di `SummaryLibraryController`:** file ini sedang diubah oleh pekerjaan lain di working tree (hapus massal ringkasan), jadi tidak disentuh supaya tidak tercampur.

## Fase 3 — Fitur Inertia

Perubahan:

- **Partial reload di list:**
  - `useListTable` punya opsi `only`.
  - 18 halaman list admin (activity, affiliates, analytics/books, announcements, authors, banners, categories, comments, content, coupons, faqs, orders, plans, refunds, summary-reports, testimonials, users, withdrawals) sekarang hanya memuat ulang `[rows, 'filters']` saat search, sort, filter, dan ganti halaman.
  - Opsi statis (dropdown admin dan tindakan di activity log) serta shared props seperti `notificationCount` dan branding tidak lagi dihitung atau dikirim ulang di setiap ketikan.
  - `AdminActivityController` membungkus opsi `admins` dan `actions` dalam closure.
- **Katalog publik (`welcome`):** search, chip kategori, dan link halaman memakai `only: ['books', 'filters']`. `categories` dan `totalBooks` menjadi closure di `HomeController`.
- **Analytics:**
  - `revenue`, `funnel` (overview), dan `searches` menjadi `Inertia::defer`. Halaman, header, dan tab periode tampil langsung, sedangkan laporan muncul setelahnya dengan `AnalyticsSkeleton` (Skeleton shadcn).
  - Prefetch saat hover di sidebar sekarang hanya memuat kerangka halaman, bukan laporannya.
- **`app.blade.php`:** `name` dan `site` dibaca dengan fallback (`?? config('app.name')`). Helper test `loadDeferredProps` merender HTML dengan props yang sudah difilter, dan sebelumnya ini error 500. Browser sungguhan tidak terdampak.
- **Test:**
  - Test analytics sekarang memastikan laporan tidak ada di render awal, lalu memeriksa isinya lewat `loadDeferredProps`.
  - Test baru: search di activity log hanya memuat `activities` dan `filters`, tanpa query daftar admin. Test ini gagal di kode lama.

### Hasil (cache hangat, fixture yang sama)

| Visit | Query | Waktu query | Payload |
|---|---|---|---|
| `admin/analytics` render awal | 8 → **3** | 1,4 → 0,4 ms | 2,5 KB → **1,0 KB** |
| `admin/analytics` laporan (deferred, setelah render) | – → 4 | 0,7 ms | 1,7 KB |
| `admin/analytics/search` render awal | 7 → 3 | 1,1 → 0,4 ms | 1,8 KB → 0,9 KB |
| Search `admin/activity` (penuh → only) | 7 → **5** | 0,9 → 0,6 ms | 8,1 KB → **3,4 KB** |
| Search `admin/users` (penuh → only) | 5 → 4 | 0,8 → 0,7 ms | 6,7 KB → 6,2 KB |
| Search katalog publik (penuh → only) | 8 → 6 | 4,9 → 4,3 ms | 14,1 KB → 13,2 KB |

Gate: 637 test lolos, `tsc` bersih, `npm run build` lolos, Pint bersih. Masalah format `vp check` di file yang disentuh sama dengan di HEAD (21 file lama), tidak ada yang baru.

### Belum dikerjakan di Fase 3

- **`admin/summaries` dan `admin/books`:** halaman list terberat untuk `only` (B4, termasuk `counts()` di `SummaryLibraryController`). Ketiga file itu sedang diubah oleh pekerjaan lain di working tree (hapus massal ringkasan dan `cover-card`), jadi tidak disentuh. Polanya sama: tambahkan `{ only: ['summaries', 'booksWithoutSummaries', 'counts', 'filters'] }` (sesuaikan nama props), lalu bungkus `counts`/`categories` dalam closure.
- **Prefetch pagination di `DataTable`:** `data-table.tsx` juga sedang diubah oleh pekerjaan lain.
- **Optimistic update (hanya usulan, belum diterapkan):**
  - sembunyikan/tampilkan komentar (`admin.comments.toggle`)
  - dismiss laporan ringkasan (`admin.summary-reports.dismiss`)

  Keduanya aksi cepat dengan hasil yang bisa ditebak.

## Fase 4 — Bundle frontend

Perubahan:

- **Editor Tiptap lazy:**
  - Implementasi editor dipindah ke `components/admin/rich-text-editor.tsx` dan dimuat dengan `React.lazy`.
  - `rich-text-field.tsx` sekarang wrapper ringan dengan API yang sama, jadi pemanggil (`content/form`, `summaries/edit`) tidak berubah.
  - Selama editor dimuat, fallback (Skeleton shadcn) sudah merender hidden input berisi nilai awal. Form yang disimpan sebelum editor siap tetap mengirim isinya.
- **Date picker lazy di dialog membership (`user-history.tsx`):** `DateTimeField` (react-day-picker + date-fns) baru dimuat saat admin memilih "berakhir pada". Fallback-nya juga merender hidden input `ends_at`.
- **Tidak dikerjakan:**
  - **Virtualisasi:** semua list sudah dipaginasi server.
  - **Shell admin di entry chunk (E3):** halaman guest hanya login dan katalog pengembangan, jadi biayanya dibayar sekali per sesi. Memecah layout menambah waterfall di setiap halaman admin.
  - **`rollup-plugin-visualizer`:** dependency baru, dan ukuran chunk sudah terbaca dari manifest build.

### Hasil bundle (gzip)

| Ukuran | Sebelum | Sesudah |
|---|---|---|
| JS statis halaman `admin/content/form` | 350 KB | **219 KB** |
| JS statis halaman `admin/summaries/edit` | 356 KB | **225 KB** |
| JS statis halaman `admin/users/show` | 268 KB | **239 KB** |

5 chunk terbesar sesudah Fase 4. Semua kecuali vendor inti dan entry kini dimuat sesuai kebutuhan:

| Chunk | Mentah | Gzip | Dimuat |
|---|---|---|---|
| `react-apexcharts` | 934 KB | 272 KB | lazy, hanya grafik analytics |
| `rich-text-editor` (Tiptap) | 415 KB | 130 KB | lazy, saat editor dirender |
| vendor inti (react-dom, Inertia) | 341 KB | 104 KB | semua halaman |
| `app` (entry + layout) | 193 KB | 47 KB | semua halaman |
| `date-time-field` | 100 KB | 27 KB | form banner/kupon, activity log, dan lazy di dialog membership |

Gate: 639 test lolos, `tsc` bersih, `npm run build` lolos.
- Smoke test di browser: form blog baru memuat editor lazy beserta hidden input untuk tiap bahasa.
- Dialog membership tidak diuji di browser, karena data lokal belum punya paket aktif.

## Fase 5 — Checklist deploy

Lihat [`perf-deploy-checklist.md`](perf-deploy-checklist.md): build/deploy command Laravel Cloud, pindah cache dan session ke Laravel Valkey, queue worker, scheduler, file storage, serta kompresi dan aset. Catatan Octane tidak dibuat, atas permintaan.

Checklist itu juga mencatat tiga hal yang ditemukan saat menulisnya. Ketiganya perlu dibereskan sebelum production berjalan dengan lebih dari satu replika:

- **Audio ringkasan disimpan di disk `local`:** hilang setiap deploy di Cloud dan tidak terlihat dari replika lain.
- **`retry_after` Redis default 90 detik:** jauh di bawah timeout job audio (1.800 s). Kalau queue pindah ke Redis, job audio akan berjalan dua kali.
- **Tugas scheduler belum memakai `onOneServer()`.**

## Sisa temuan

| Temuan | Status | Alasan / langkah berikutnya |
|---|---|---|
| A1: cache, session, dan rate limiter di database | Belum | Perubahan infrastruktur. Lihat checklist poin 2. |
| B4 sebagian: `only` di `admin/summaries` dan `admin/books`, termasuk `counts()` di `SummaryLibraryController` | Belum | File-file itu sedang diubah oleh pekerjaan lain di working tree. Pola dan nama props ada di bagian Fase 3. |
| E2: kerja per ketikan di editor ringkasan (`summaries/edit.tsx`) | Belum | File sedang diubah oleh pekerjaan lain. Usulan: komponen `ChapterEditor` yang di-memo, jumlah kata per bab disimpan, dan debounce `onChange`. |
| Prefetch pagination di `DataTable` | Belum | `data-table.tsx` sedang diubah oleh pekerjaan lain. |
| C1: EXISTS bersarang + COUNT di katalog API | Butuh keputusan | Denormalisasi locale atau `simplePaginate`, keduanya mengubah skema atau kontrak API. |
| C4: `content` + `content_text` di `summaries.show` | Butuh keputusan | Mengubah kontrak API Flutter. Alternatif aman: simpan plain text saat bab disimpan. |
| C9: search `LIKE '%…%'` | Butuh keputusan | FULLTEXT mengubah hasil pencarian. |
| C6: playlists dan reading plans tanpa batas | Butuh keputusan | Paginasi mengubah bentuk response API. |
| B1 lanjutan: tabel ringkasan statistik buku | Opsional | Agregat sekali jalan sudah 48 ms untuk 18 ribu baris. Tabel terjadwal baru perlu kalau `reading_progress` mencapai jutaan baris. |
| C5 sebagian: cache `faqs`, `testimonials`, `banners` | Tidak dikerjakan | Tabel kecil. Banner punya jadwal tayang yang bisa tertunda oleh cache. |
| C7, C8: akses audio per Range request, membership dan streak di setiap ping progres | Belum | Dampak sedang. Kandidat berikutnya: memo `hasActiveMembership()` per request, dan early-return streak jika `last_activity_on` sudah hari ini. |
| A5: Sanctum menulis `last_used_at` di setiap request | Belum | Butuh model token kustom. Dampaknya kecil setelah Valkey aktif. |
| B9 sisa, C10, E3, E5, E6 | Tidak dikerjakan | Dampak kecil. Alasan per item ada di bagian fase masing-masing. |
| Optimistic update (toggle komentar, dismiss laporan) | Usulan | Menunggu persetujuan, sesuai plan. |
