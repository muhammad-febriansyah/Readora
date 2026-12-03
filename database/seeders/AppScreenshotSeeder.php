<?php

namespace Database\Seeders;

use App\Models\AppScreenshot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Real screens of the app, taken with demo data, for the gallery on the landing page. The images
 * are stored in database/seeders/app-screenshots so seeding needs no network, with titles and
 * captions in every language. Safe in production: once any screenshot exists, no new ones are
 * added; screenshots from this seeder only get the languages they lack.
 */
class AppScreenshotSeeder extends Seeder
{
    public function run(): void
    {
        if (AppScreenshot::query()->exists()) {
            $this->addMissingLanguages();

            return;
        }

        DB::transaction(function (): void {
            foreach ($this->screenshots() as $position => $screenshot) {
                $imagePath = "app-screenshots/{$screenshot['file']}";
                Storage::disk('public')->put($imagePath, (string) file_get_contents(database_path("seeders/app-screenshots/{$screenshot['file']}")));

                AppScreenshot::query()->create([
                    'title' => $screenshot['title'],
                    'caption' => $screenshot['caption'],
                    'image_path' => $imagePath,
                    'is_active' => true,
                    'sort_order' => $position + 1,
                ]);
            }
        });
    }

    /**
     * Screenshots this seeder added earlier get the languages they lack. Text an admin wrote stays.
     */
    private function addMissingLanguages(): void
    {
        foreach ($this->screenshots() as $screenshot) {
            $saved = AppScreenshot::query()->where('image_path', "app-screenshots/{$screenshot['file']}")->first();

            if ($saved === null) {
                continue;
            }

            $saved->update([
                'title' => [...$screenshot['title'], ...$saved->title],
                'caption' => [...$screenshot['caption'], ...($saved->caption ?? [])],
            ]);
        }
    }

    /**
     * @return list<array{file: string, title: array<string, string>, caption: array<string, string>}>
     */
    private function screenshots(): array
    {
        return [
            [
                'file' => 'beranda.jpg',
                'title' => ['id' => 'Rekomendasi untukmu', 'en' => 'Picked for you', 'ms' => 'Cadangan untuk anda'],
                'caption' => [
                    'id' => 'Beranda menyarankan buku sesuai minat dan menjaga streak harianmu.',
                    'en' => 'Home suggests books that match your interests and keeps your daily streak going.',
                    'ms' => 'Laman utama mencadangkan buku mengikut minat anda dan menjaga rentak harian anda.',
                ],
            ],
            [
                'file' => 'detail-buku.jpg',
                'title' => ['id' => 'Baca atau dengar', 'en' => 'Read or listen', 'ms' => 'Baca atau dengar'],
                'caption' => [
                    'id' => 'Lihat ringkasan, durasi baca, dan pilih mau membaca atau mendengarkan.',
                    'en' => 'See the summary and reading time, then choose to read or listen.',
                    'ms' => 'Lihat ringkasan dan tempoh bacaan, kemudian pilih untuk membaca atau mendengar.',
                ],
            ],
            [
                'file' => 'baca.jpg',
                'title' => ['id' => 'Bab demi bab', 'en' => 'Chapter by chapter', 'ms' => 'Bab demi bab'],
                'caption' => [
                    'id' => 'Ringkasan dibagi per bab supaya mudah dicicil kapan saja.',
                    'en' => 'Summaries are split into chapters, so you can read a little at a time.',
                    'ms' => 'Ringkasan dibahagikan mengikut bab supaya mudah dibaca sedikit demi sedikit.',
                ],
            ],
            [
                'file' => 'dengar.jpg',
                'title' => ['id' => 'Dengarkan di mana saja', 'en' => 'Listen anywhere', 'ms' => 'Dengar di mana-mana'],
                'caption' => [
                    'id' => 'Pemutar audio dengan kecepatan, timer tidur, dan daftar bab.',
                    'en' => 'An audio player with speed control, a sleep timer, and a chapter list.',
                    'ms' => 'Pemain audio dengan kawalan kelajuan, pemasa tidur dan senarai bab.',
                ],
            ],
            [
                'file' => 'libbi.jpg',
                'title' => ['id' => 'Tanya Libbi', 'en' => 'Ask Libbi', 'ms' => 'Tanya Libbi'],
                'caption' => [
                    'id' => 'Diskusikan isi buku dengan Libbi dan simpan jawabannya jadi catatan.',
                    'en' => 'Talk about the book with Libbi and save the answers as notes.',
                    'ms' => 'Bincangkan isi buku dengan Libbi dan simpan jawapannya sebagai nota.',
                ],
            ],
            [
                'file' => 'koleksi.jpg',
                'title' => ['id' => 'Koleksi pribadimu', 'en' => 'Your own library', 'ms' => 'Koleksi peribadi anda'],
                'caption' => [
                    'id' => 'Buku yang kamu simpan, sukai, dan sedang dibaca ada di satu tempat.',
                    'en' => 'Books you saved, liked, and are reading, all in one place.',
                    'ms' => 'Buku yang anda simpan, suka dan sedang baca, semuanya di satu tempat.',
                ],
            ],
        ];
    }
}
