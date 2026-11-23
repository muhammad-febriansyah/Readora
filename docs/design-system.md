# Readora Design System

Acuan warna dan style card untuk semua halaman Readora. Style card mengikuti pola card di [buildwithangga.com](https://buildwithangga.com/): permukaan putih di atas latar terang, tanpa border dan tanpa shadow.

## Warna

Token didefinisikan di `resources/css/app.css` (`:root`). Di komponen, selalu pakai class token, jangan tulis hex langsung.

| Peran | Token | Class Tailwind | Nilai |
| --- | --- | --- | --- |
| Primary | `--primary` | `bg-primary`, `text-primary` | `#016040` |
| Teks di atas primary | `--primary-foreground` | `text-primary-foreground` | `#FFFFFF` |
| Latar halaman | `--background` | `bg-background` | `#F7F8FD` |
| Card, dialog, popover | `--card`, `--popover` | `bg-card`, `bg-popover` | `#FFFFFF` |
| Tint primary (hover, badge) | `--accent` | `bg-accent` | `#E6F2ED` |
| Teks di atas tint | `--accent-foreground` | `text-accent-foreground` | `#016040` |
| Fokus | `--ring` | `ring-ring` | `#016040` |
| Teks sekunder | `--muted-foreground` | `text-muted-foreground` | `oklch(0.5 0 0)` |

`--muted-foreground` sengaja lebih gelap dari default agar teks sekunder tetap terbaca di atas latar `#F7F8FD`.

Readora hanya memakai mode terang. Jangan tambahkan token `.dark` atau class `dark:`.

## Font

Font utama adalah **Plus Jakarta Sans** dengan weight 400, 500, 600, dan 700. Font didaftarkan di `vite.config.ts` dan dipakai lewat `--font-sans` di `resources/css/app.css`.

## Card

Pakai utility `card-clean` untuk card yang bisa diklik.

| Properti | Nilai | Class |
| --- | --- | --- |
| Latar | `#FFFFFF` | `bg-card` |
| Radius | 16px | `rounded-2xl` |
| Padding standar | 20px | `p-5` |
| Padding grid padat | 12px | `p-3` |
| Jarak antar elemen | 16px | `gap-4` |
| Jarak antar card | 16px | `gap-4` |
| Border | tidak ada | |
| Shadow saat diam | tidak ada | |
| Hover dan fokus | ring dalam 2px warna primary | `card-clean` |
| Transisi | 0.3s ease-in-out | `card-clean` |

```tsx
<button type="button" className="card-clean flex h-full w-full flex-col p-3 text-left">
    <img className="aspect-[2/3] w-full rounded-xl object-cover" src={coverUrl} alt={title} />
    <h2 className="mt-3 text-sm font-semibold">{title}</h2>
    <p className="mt-0.5 text-sm text-muted-foreground">{author}</p>
</button>
```

Card yang tidak bisa diklik cukup memakai `rounded-2xl bg-card p-5`.

Isi card harus punya padding. Ring hover digambar di tepi dalam card, jadi gambar yang menempel ke tepi akan menutupinya.

## Elemen pendukung

- **Chip kategori:** `rounded-full bg-card`. Saat aktif `bg-primary text-primary-foreground`.
- **Badge:** `rounded-full bg-accent text-accent-foreground`.
- **Badge di atas cover:** `rounded-full bg-card`.
- **Input pencarian:** `rounded-xl border-0 bg-card shadow-none`.
- **Paginasi:** `rounded-full bg-card`, hover `bg-accent`.
- **Dialog:** `rounded-2xl bg-card`, tanpa border dan shadow. Overlay sudah memisahkannya dari halaman.
- **Pemisah di dalam card:** `border-t border-border` boleh dipakai untuk memisahkan section.

## Aturan

- Jangan pakai `border`, `ring`, atau `shadow-*` pada card saat diam.
- Pisahkan card dari halaman dengan kontras `#FFFFFF` di atas `#F7F8FD`.
- Primary hanya untuk aksi utama, state aktif, fokus, dan hover.
- Font situs referensi tidak ikut diambil.
