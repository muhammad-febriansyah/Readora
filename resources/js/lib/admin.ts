export const ADMIN_FIELD_STYLES =
    '**:data-[slot=input]:h-11 **:data-[slot=input]:rounded-full **:data-[slot=input]:border-0 **:data-[slot=input]:bg-background **:data-[slot=input]:shadow-none **:data-[slot=select-trigger]:h-11 **:data-[slot=select-trigger]:rounded-full **:data-[slot=select-trigger]:border-0 **:data-[slot=select-trigger]:bg-background **:data-[slot=select-trigger]:shadow-none **:data-[slot=textarea]:rounded-2xl **:data-[slot=textarea]:border-0 **:data-[slot=textarea]:bg-background **:data-[slot=textarea]:shadow-none';

export const BOOK_STATUS_LABELS: Record<string, string> = {
    draft: 'Draft',
    published: 'Terbit',
};

export const ACCESS_LEVEL_LABELS: Record<string, string> = {
    free: 'Gratis',
    premium: 'Premium',
};

export const TIER_OPTIONS = [
    { value: 'iconic', label: 'Ikonik' },
    { value: 'mainstream', label: 'Arus Utama' },
    { value: 'hidden_gem', label: 'Permata Tersembunyi' },
    { value: 'underrated', label: 'Kurang Dikenal' },
];

export const BANNER_PLACEMENT_LABELS: Record<string, string> = {
    home_top: 'Beranda atas',
    home_middle: 'Beranda tengah',
    popup: 'Popup',
};

export const ORDER_STATUS_LABELS: Record<string, string> = {
    pending: 'Menunggu',
    paid: 'Lunas',
    expired: 'Kedaluwarsa',
    failed: 'Gagal',
    refunded: 'Direfund',
};

export const REFUND_STATUS_LABELS: Record<string, string> = {
    pending: 'Menunggu',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

const rupiahFormatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

export function formatRupiah(amount: number): string {
    return rupiahFormatter.format(amount);
}

export function formatDateTime(value: string | null | undefined): string {
    return value ? dateTimeFormatter.format(new Date(value)) : '-';
}

export const AUDIO_STATUS_LABELS: Record<string, string> = {
    pending: 'Menunggu',
    processing: 'Diproses',
    ready: 'Siap',
    failed: 'Gagal',
    stale: 'Perlu dibuat ulang',
};

const WORDS_PER_MINUTE = 200;

export function readingMinutes(wordCount: number): number {
    return Math.max(1, Math.ceil(wordCount / WORDS_PER_MINUTE));
}

const fileSizeFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export function formatFileSize(bytes: number): string {
    return bytes >= 1024 * 1024 ? `${fileSizeFormatter.format(bytes / (1024 * 1024))} MB` : `${fileSizeFormatter.format(Math.ceil(bytes / 1024))} KB`;
}
