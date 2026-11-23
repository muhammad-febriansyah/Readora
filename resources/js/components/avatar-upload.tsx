import { ImageUp, Trash2 } from 'lucide-react';
import type { ChangeEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';

type AvatarUploadProps = {
    userName: string;
    avatarUrl: string | null;
    error?: string;
};

export function AvatarUpload({ userName, avatarUrl, error }: AvatarUploadProps) {
    const getInitials = useInitials();
    const inputRef = useRef<HTMLInputElement>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [isRemoved, setIsRemoved] = useState(false);
    const shownUrl = previewUrl ?? (isRemoved ? null : avatarUrl);

    useEffect(
        () => () => {
            if (previewUrl !== null) {
                URL.revokeObjectURL(previewUrl);
            }
        },
        [previewUrl],
    );

    function handleFileChange(event: ChangeEvent<HTMLInputElement>): void {
        const file = event.target.files?.[0];

        if (file === undefined) {
            return;
        }

        setPreviewUrl(URL.createObjectURL(file));
        setIsRemoved(false);
    }

    function handleRemove(): void {
        if (inputRef.current !== null) {
            inputRef.current.value = '';
        }

        setPreviewUrl(null);
        setIsRemoved(true);
    }

    return (
        <div className="grid gap-2">
            <span className="text-sm font-medium">Foto profil</span>
            <div className="flex items-center gap-4">
                <Avatar className="size-16 shrink-0">
                    <AvatarImage src={shownUrl ?? undefined} alt={userName} className="object-cover" />
                    <AvatarFallback className="bg-accent text-lg font-semibold text-accent-foreground">{getInitials(userName)}</AvatarFallback>
                </Avatar>
                <div className="flex min-w-0 flex-col gap-2">
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="secondary" size="sm" onClick={() => inputRef.current?.click()}>
                            <ImageUp data-icon="inline-start" />
                            Pilih foto
                        </Button>
                        {shownUrl !== null && (
                            <Button type="button" variant="ghost" size="sm" onClick={handleRemove}>
                                <Trash2 data-icon="inline-start" />
                                Hapus
                            </Button>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                </div>
            </div>
            <input ref={inputRef} type="file" name="avatar" accept="image/jpeg,image/png,image/webp" aria-label="Pilih foto profil" className="sr-only" tabIndex={-1} onChange={handleFileChange} />
            {isRemoved && <input type="hidden" name="remove_avatar" value="1" />}
            <InputError message={error} />
        </div>
    );
}
