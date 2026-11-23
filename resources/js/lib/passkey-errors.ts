const PASSKEY_ERROR_MESSAGES: Record<string, string> = {
    'An unknown error occurred.': 'Terjadi kesalahan yang tidak diketahui.',
    'Passkeys are not supported in this browser.': 'Browser ini belum mendukung passkey.',
    'The passkey operation was cancelled.': 'Proses passkey dibatalkan.',
    'This device is already registered as a passkey.': 'Perangkat ini sudah terdaftar sebagai passkey.',
    'Unable to register passkey. Please try again.': 'Passkey gagal didaftarkan. Coba lagi.',
};

export function translatePasskeyError(message: string): string {
    return PASSKEY_ERROR_MESSAGES[message] ?? message;
}
