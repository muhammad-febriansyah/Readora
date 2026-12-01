import { ImagePlus, ImageUp, Trash2, Undo2 } from 'lucide-react';
import type { DragEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { FieldShell } from '@/components/admin/setting-fields';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatFileSize } from '@/lib/admin';
import { cn } from '@/lib/utils';

type ImageDropzoneFieldProps = {
    name: string;
    label: string;
    currentUrl: string | null;
    maxMegabytes: number;
    error?: string;
    hint?: string;
    /** Upload percentage while the surrounding form is submitting a new file. */
    progress?: number | null;
    previewClassName?: string;
};

type SelectedImage = { file: File; previewUrl: string };

const IMAGE_TYPES: Record<string, string> = { 'image/png': 'PNG', 'image/jpeg': 'JPG', 'image/webp': 'WebP' };
const BYTES_PER_MEGABYTE = 1024 * 1024;

/** Wide image picker with drag and drop, a live preview, file details, and replace/remove controls. */
export function ImageDropzoneField({ name, label, currentUrl, maxMegabytes, error, hint, progress = null, previewClassName = 'aspect-video' }: ImageDropzoneFieldProps) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [selected, setSelected] = useState<SelectedImage | null>(null);
    const [dimensions, setDimensions] = useState<string | null>(null);
    const [isRemoved, setIsRemoved] = useState(false);
    const [isDragging, setIsDragging] = useState(false);
    const [rejection, setRejection] = useState<string | null>(null);

    useEffect(() => {
        return () => {
            if (selected) {
                URL.revokeObjectURL(selected.previewUrl);
            }
        };
    }, [selected]);

    /** The file input is what the form submits, so it must always hold the file shown in the preview. */
    function syncInput(file: File | null): void {
        if (!fileInput.current) {
            return;
        }

        const transfer = new DataTransfer();

        if (file) {
            transfer.items.add(file);
        }

        fileInput.current.files = transfer.files;
    }

    function selectFile(file: File | undefined): void {
        if (!file) {
            syncInput(selected?.file ?? null);

            return;
        }

        const problem = !(file.type in IMAGE_TYPES) ? 'Format harus PNG, JPG, atau WebP.' : file.size > maxMegabytes * BYTES_PER_MEGABYTE ? `Ukuran ${formatFileSize(file.size)} melebihi batas ${maxMegabytes} MB.` : null;

        if (problem) {
            syncInput(selected?.file ?? null);
            setRejection(problem);
            toast.error(problem);

            return;
        }

        syncInput(file);
        setSelected({ file, previewUrl: URL.createObjectURL(file) });
        setDimensions(null);
        setRejection(null);
        setIsRemoved(false);
    }

    function clearSelection(): void {
        syncInput(null);
        setSelected(null);
        setDimensions(null);
    }

    function handleDrop(event: DragEvent<HTMLButtonElement>): void {
        event.preventDefault();
        setIsDragging(false);

        if (event.dataTransfer.files.length > 0) {
            selectFile(event.dataTransfer.files[0]);
        }
    }

    const previewUrl = selected?.previewUrl ?? (isRemoved ? null : currentUrl);
    const isUploading = selected !== null && progress !== null;
    const message = error ?? rejection ?? undefined;

    return (
        <FieldShell name={name} label={label} error={message} hint={hint}>
            <div className="overflow-hidden rounded-2xl bg-background">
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
                        'group relative block w-full overflow-hidden rounded-2xl transition outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset',
                        previewClassName,
                        !previewUrl && 'border-2 border-dashed border-border hover:border-primary/50 hover:bg-accent/40',
                        !previewUrl && message && 'border-destructive/50',
                        isDragging && 'border-primary bg-accent',
                    )}
                >
                    {previewUrl ? (
                        <>
                            <img src={previewUrl} alt={`Pratinjau ${label.toLowerCase()}`} onLoad={(event) => setDimensions(`${event.currentTarget.naturalWidth} × ${event.currentTarget.naturalHeight}`)} className="size-full object-cover" />
                            <span
                                className={cn(
                                    'absolute inset-0 flex items-center justify-center gap-2 bg-black/50 text-sm font-semibold text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100',
                                    isDragging && 'opacity-100',
                                )}
                            >
                                <ImageUp className="size-4" aria-hidden />
                                {isDragging ? 'Lepaskan untuk mengganti' : 'Klik atau tarik gambar baru'}
                            </span>
                            {selected && (
                                <Badge variant="emerald" className="absolute top-2.5 left-2.5 rounded-full">
                                    Baru
                                </Badge>
                            )}
                        </>
                    ) : (
                        <span className="pointer-events-none flex size-full flex-col items-center justify-center gap-1.5 p-4 text-center">
                            <span className={cn('mb-1 flex size-11 items-center justify-center rounded-full bg-accent text-accent-foreground transition-transform', isDragging && 'scale-110')}>
                                <ImagePlus className="size-5" aria-hidden />
                            </span>
                            <span className="text-sm font-semibold">{isDragging ? 'Lepaskan gambar di sini' : 'Tarik gambar ke sini'}</span>
                            <span className="text-xs text-muted-foreground">
                                atau <span className="font-medium text-primary underline underline-offset-2">pilih dari perangkat</span>
                            </span>
                            <span className="text-xs text-muted-foreground">PNG, JPG, WebP · maks. {maxMegabytes} MB</span>
                        </span>
                    )}

                    {isUploading && (
                        <span className="absolute inset-x-0 bottom-0 flex flex-col gap-1.5 bg-black/60 p-3 text-left text-xs font-medium text-white">
                            <span className="tabular-nums">Mengunggah {Math.round(progress)}%</span>
                            <span role="progressbar" aria-label={`Unggah ${label.toLowerCase()}`} aria-valuenow={Math.round(progress)} aria-valuemin={0} aria-valuemax={100} className="block h-1 overflow-hidden rounded-full bg-white/30">
                                <span className="block h-full rounded-full bg-white transition-[width]" style={{ width: `${progress}%` }} />
                            </span>
                        </span>
                    )}
                </button>

                <input
                    ref={fileInput}
                    id={name}
                    name={name}
                    type="file"
                    accept=".png,.jpg,.jpeg,.webp"
                    aria-invalid={Boolean(message)}
                    tabIndex={-1}
                    className="sr-only"
                    onChange={(event) => selectFile(event.target.files?.[0])}
                />
                {isRemoved && <input type="hidden" name={`remove_${name}`} value="1" />}

                {(selected || currentUrl) && (
                    <div className="flex items-center justify-between gap-2 py-2 pr-2 pl-3.5">
                        <div className="min-w-0 flex-1 text-xs">
                            <p className={cn('truncate font-medium', isRemoved && 'text-destructive')} title={selected?.file.name}>
                                {selected ? selected.file.name : isRemoved ? 'Dihapus setelah disimpan' : 'Gambar tersimpan'}
                            </p>
                            {previewUrl && (
                                <p className="truncate text-muted-foreground tabular-nums">
                                    {[selected && IMAGE_TYPES[selected.file.type], selected && formatFileSize(selected.file.size), dimensions].filter(Boolean).join(' · ')}
                                </p>
                            )}
                        </div>
                        {selected ? (
                            <Button type="button" variant="ghost" size="sm" onClick={clearSelection}>
                                <Undo2 data-icon="inline-start" />
                                Batalkan
                            </Button>
                        ) : (
                            <Button type="button" variant="ghost" size="sm" className={isRemoved ? undefined : 'text-destructive hover:bg-destructive/10 hover:text-destructive'} onClick={() => setIsRemoved(!isRemoved)}>
                                {isRemoved ? <Undo2 data-icon="inline-start" /> : <Trash2 data-icon="inline-start" />}
                                {isRemoved ? 'Batal hapus' : 'Hapus'}
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </FieldShell>
    );
}
