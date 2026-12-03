<?php

namespace App\Services;

/**
 * Human-readable names for the admin routes recorded in the activity log.
 */
class AdminActivityLabels
{
    /**
     * @var array<string, string>
     */
    private const array LABELS = [
        'admin.affiliates.update' => 'Mengubah afiliasi',
        'admin.ai-token-costs.update' => 'Mengubah potongan token AI',
        'admin.ai-top-ups.store' => 'Membuat paket top up AI',
        'admin.ai-top-ups.update' => 'Mengubah paket top up AI',
        'admin.ai-top-ups.destroy' => 'Menghapus paket top up AI',
        'admin.announcements.store' => 'Membuat pengumuman',
        'admin.announcements.destroy' => 'Menghapus pengumuman',
        'admin.authors.store' => 'Membuat penulis',
        'admin.authors.update' => 'Mengubah penulis',
        'admin.authors.destroy' => 'Menghapus penulis',
        'admin.banners.store' => 'Membuat banner',
        'admin.banners.update' => 'Mengubah banner',
        'admin.banners.destroy' => 'Menghapus banner',
        'admin.books.store' => 'Membuat buku',
        'admin.books.update' => 'Mengubah buku',
        'admin.books.destroy' => 'Menghapus buku',
        'admin.books.translations.destroy' => 'Menghapus bahasa buku',
        'admin.books.deep-dives.store' => 'Membuat Deep Dive AI',
        'admin.books.deep-dives.update' => 'Mengubah Deep Dive',
        'admin.books.summaries.store' => 'Menambah durasi ringkasan',
        'admin.books.summaries.destroy' => 'Menghapus durasi ringkasan',
        'admin.books.summaries.translations.update' => 'Mengubah ringkasan',
        'admin.books.summaries.translations.destroy' => 'Menghapus versi bahasa ringkasan',
        'admin.books.summaries.translations.audio.store' => 'Membuat voice ringkasan',
        'admin.books.summaries.translations.draft.store' => 'Membuat draf ringkasan AI',
        'admin.books.summaries.translations.draft.destroy' => 'Membuang draf ringkasan AI',
        'admin.categories.store' => 'Membuat kategori',
        'admin.categories.update' => 'Mengubah kategori',
        'admin.categories.destroy' => 'Menghapus kategori',
        'admin.categories.sub-categories.store' => 'Membuat subkategori',
        'admin.categories.sub-categories.update' => 'Mengubah subkategori',
        'admin.categories.sub-categories.destroy' => 'Menghapus subkategori',
        'admin.comments.toggle' => 'Menyembunyikan atau menampilkan komentar',
        'admin.comments.destroy' => 'Menghapus komentar',
        'admin.comments.reports.destroy' => 'Mengabaikan laporan komentar',
        'admin.content.store' => 'Membuat konten',
        'admin.content.update' => 'Mengubah konten',
        'admin.content.destroy' => 'Menghapus konten',
        'admin.content.images.store' => 'Mengunggah gambar konten',
        'admin.coupons.store' => 'Membuat kupon',
        'admin.coupons.update' => 'Mengubah kupon',
        'admin.coupons.destroy' => 'Menghapus kupon',
        'admin.faqs.store' => 'Membuat FAQ',
        'admin.faqs.update' => 'Mengubah FAQ',
        'admin.faqs.destroy' => 'Menghapus FAQ',
        'admin.plans.store' => 'Membuat paket',
        'admin.plans.update' => 'Mengubah paket',
        'admin.plans.destroy' => 'Menghapus paket',
        'admin.refunds.approve' => 'Menyetujui refund',
        'admin.refunds.reject' => 'Menolak refund',
        'admin.settings.update' => 'Mengubah pengaturan situs',
        'admin.summary-reports.resolve' => 'Menyelesaikan laporan ringkasan',
        'admin.summary-reports.dismiss' => 'Mengabaikan laporan ringkasan',
        'admin.testimonials.store' => 'Membuat testimoni',
        'admin.testimonials.update' => 'Mengubah testimoni',
        'admin.testimonials.destroy' => 'Menghapus testimoni',
        'admin.app-screenshots.store' => 'Menambah screenshot aplikasi',
        'admin.app-screenshots.update' => 'Mengubah screenshot aplikasi',
        'admin.app-screenshots.destroy' => 'Menghapus screenshot aplikasi',
        'admin.voice-samples.default' => 'Mengganti suara utama narasi',
        'admin.users.store' => 'Membuat pengguna',
        'admin.users.update' => 'Mengubah pengguna',
        'admin.users.destroy' => 'Menghapus pengguna',
        'admin.users.activate' => 'Mengaktifkan pengguna',
        'admin.users.deactivate' => 'Menonaktifkan pengguna',
        'admin.users.memberships.store' => 'Memberi membership',
        'admin.users.memberships.update' => 'Mengubah membership',
        'admin.users.memberships.revoke' => 'Mencabut membership',
        'admin.withdrawals.resolve' => 'Memproses penarikan dana',
    ];

    public function label(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }

    /**
     * Actions that can be picked in the log filter.
     *
     * @return list<array{value: string, label: string}>
     */
    public function options(): array
    {
        return collect(self::LABELS)->map(fn (string $label, string $action): array => ['value' => $action, 'label' => $label])->sortBy('label')->values()->all();
    }
}
