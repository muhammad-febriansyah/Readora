<?php

namespace Database\Seeders;

use App\Models\AppScreenshot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Real screens of the app, taken with demo data, for the gallery on the landing page. The images
 * are stored in database/seeders/app-screenshots so seeding needs no network. Safe in production:
 * nothing is added once any screenshot exists, so an admin's own gallery is never touched.
 */
class AppScreenshotSeeder extends Seeder
{
    public function run(): void
    {
        if (AppScreenshot::query()->exists()) {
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
     * @return list<array{file: string, title: string, caption: string}>
     */
    private function screenshots(): array
    {
        return [
            ['file' => 'beranda.jpg', 'title' => 'Rekomendasi untukmu', 'caption' => 'Beranda menyarankan buku sesuai minat dan menjaga streak harianmu.'],
            ['file' => 'detail-buku.jpg', 'title' => 'Baca atau dengar', 'caption' => 'Lihat ringkasan, durasi baca, dan pilih mau membaca atau mendengarkan.'],
            ['file' => 'baca.jpg', 'title' => 'Bab demi bab', 'caption' => 'Ringkasan dibagi per bab supaya mudah dicicil kapan saja.'],
            ['file' => 'dengar.jpg', 'title' => 'Dengarkan di mana saja', 'caption' => 'Pemutar audio dengan kecepatan, timer tidur, dan daftar bab.'],
            ['file' => 'libbi.jpg', 'title' => 'Tanya Libbi', 'caption' => 'Diskusikan isi buku dengan Libbi dan simpan jawabannya jadi catatan.'],
            ['file' => 'koleksi.jpg', 'title' => 'Koleksi pribadimu', 'caption' => 'Buku yang kamu simpan, sukai, dan sedang dibaca ada di satu tempat.'],
        ];
    }
}
