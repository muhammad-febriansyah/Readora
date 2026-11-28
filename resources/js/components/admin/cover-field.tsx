import { ImageUp, Trash2, Undo2 } from 'lucide-react';
import type { DragEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { FieldShell } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type CoverFieldProps = {
    name: string;
    label: string;
    currentUrl: string | null;
    accept: string;
    error?: string;
    hint?: string;
    /** Shown on the placeholder so the empty cover still looks like a book. */
    title?: string;
};

const ACCEPTED_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

/** Book cover picker with a 2:3 preview, drag and drop, and replace/remove controls. */
export function CoverField({ name, label, currentUrl, accept, error, hint, title }: CoverFieldProps) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [selected, setSelected] = useState<{ name: string; previewUrl: string } | null>(null);
    const [markedForRemoval, setMarkedForRemoval] = useState(false);
    const [isDragging, setIsDragging] = useState(false);

    useEffect(() => {
        return () => {
            if (selected) {
                URL.revokeObjectURL(selected.previewUrl);
            }
        };
    }, [selected]);

    function applyFile(file: File | undefined): void {
        if (!file || !ACCEPTED_TYPES.includes(file.type)) {
            return;
        }

        setSelected({ name: file.name, previewUrl: URL.createObjectURL(file) });
        setMarkedForRemoval(false);
    }

    function handleDrop(event: DragEvent<HTMLButtonElement>): void {
        event.preventDefault();
        setIsDragging(false);

        const file = event.dataTransfer.files[0];

        if (file && fileInput.current && ACCEPTED_TYPES.includes(file.type)) {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            fileInput.current.files = transfer.files;
            applyFile(file);
        }
    }

    function clearSelection(): void {
        if (fileInput.current) {
            fileInput.current.value = '';
        }

        setSelected(null);
    }

    const previewUrl = selected?.previewUrl ?? (markedForRemoval ? null : currentUrl);

    return (
        <FieldShell name={name} label={label} error={error} hint={hint}>
            <div className="grid gap-3">
                <button
                    type="button"
                    onClick={() => fileInput.current?.click()}
                    onDragOver={(event) => {
                        event.preventDefault();
                        setIsDragging(true);
                    }}
                    onDragLeave={() => setIsDragging(false)}
                    onDrop={handleDrop}
                    aria-label={previewUrl ? `Ganti ${label.toLowerCase()}` : `Pilih ${label.toLowerCase()}`}
                    className={cn(
                        'group relative mx-auto block aspect-[2/3] w-full max-w-44 overflow-hidden rounded-xl transition focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                        previewUrl ? 'shadow-md ring-1 ring-black/5' : 'border-2 border-dashed border-border bg-background hover:border-primary/50',
                        isDragging && 'border-primary bg-accent ring-2 ring-primary',
                    )}
                >
                    {previewUrl ? (
                        <>
                            <img src={previewUrl} alt={`Pratinjau ${label.toLowerCase()}`} className="size-full object-cover" />
                            <span className="absolute inset-0 flex items-center justify-center bg-black/45 text-sm font-semibold text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                                <ImageUp className="mr-1.5 size-4" aria-hidden />
                                Ganti cover
                            </span>
                        </>
                    ) : (
                        <span className="flex size-full flex-col items-center justify-center gap-2 p-4 text-center">
                            <span className="flex size-10 items-center justify-center rounded-full bg-card text-muted-foreground">
                                <ImageUp className="size-5" aria-hidden />
                            </span>
                            <span className="line-clamp-3 text-sm font-semibold">{title?.trim() || 'Belum ada cover'}</span>
                            <span className="text-xs text-muted-foreground">Klik atau tarik gambar ke sini</span>
                        </span>
                    )}
                </button>

                <input
                    ref={fileInput}
                    id={name}
                    name={name}
                    type="file"
                    accept={accept}
                    className="sr-only"
                    onChange={(event) => applyFile(event.target.files?.[0])}
                />
                {markedForRemoval && <input type="hidden" name={`remove_${name}`} value="1" />}

                {(selected || currentUrl) && (
                    <div className="flex flex-wrap justify-center gap-2">
                        {selected ? (
                            <Button type="button" variant="ghost" size="sm" onClick={clearSelection}>
                                <Undo2 />
                                Batalkan
                            </Button>
                        ) : (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className={markedForRemoval ? undefined : 'text-destructive hover:bg-destructive/10 hover:text-destructive'}
                                onClick={() => setMarkedForRemoval(!markedForRemoval)}
                            >
                                {markedForRemoval ? <Undo2 /> : <Trash2 />}
                                {markedForRemoval ? 'Batal hapus' : 'Hapus cover'}
                            </Button>
                        )}
                    </div>
                )}
                {selected && <p className="truncate text-center text-xs text-muted-foreground">{selected.name}</p>}
            </div>
        </FieldShell>
    );
}
