import { useHttp } from '@inertiajs/react';
import Image from '@tiptap/extension-image';
import { Placeholder } from '@tiptap/extensions';
import type { Editor } from '@tiptap/react';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link2,
    Link2Off,
    List,
    ListOrdered,
    Minus,
    Pilcrow,
    Quote,
    Redo2,
    Strikethrough,
    Underline,
    Undo2,
} from 'lucide-react';
import type {
    ClipboardEvent,
    ComponentType,
    DragEvent,
    FormEvent,
} from 'react';
import { useRef, useState } from 'react';
import { FieldShell } from '@/components/admin/setting-fields';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Spinner } from '@/components/ui/spinner';
import type { RichTextFieldProps } from '@/components/admin/rich-text-field';
import { toEditorHtml } from '@/components/admin/rich-text-field';
import { readingMinutes } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
const IMAGE_EXTENSIONS = '.png,.jpg,.jpeg,.webp,.gif';
const MAX_IMAGE_BYTES = 4 * 1024 * 1024;

/**
 * The Tiptap editor behind RichTextField. Loaded on demand, so pages pay for Tiptap only once a field renders.
 */
export function RichTextEditor({
    name,
    label,
    value,
    error,
    hint,
    placeholder = 'Tulis isi di sini',
    markRequired = false,
    imageUpload,
    onChange,
    minHeightClass = 'min-h-80',
    isArticle = false,
}: RichTextFieldProps) {
    const [html, setHtml] = useState(() => toEditorHtml(value));
    const [isDraggingFile, setIsDraggingFile] = useState(false);

    const editor = useEditor({
        immediatelyRender: false,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                },
            }),
            Image.configure({ HTMLAttributes: { loading: 'lazy' } }),
            Placeholder.configure({ placeholder }),
        ],
        content: html,
        editorProps: {
            attributes: {
                id: name,
                'aria-label': label,
                class: `rich-text ${minHeightClass} px-4 py-3 outline-none`,
            },
        },
        onUpdate: ({ editor: current }) => {
            const nextHtml = current.isEmpty ? '' : current.getHTML();
            setHtml(nextHtml);
            onChange?.(nextHtml);
        },
    });
    const { upload, isUploading } = useImageUpload(editor, imageUpload);

    /** Files dragged from the desktop, not an image being moved inside the editor. */
    const carriesFiles = (event: DragEvent) =>
        imageUpload !== undefined &&
        !editor?.view.dragging &&
        event.dataTransfer.types.includes('Files');

    const handleDragOver = (event: DragEvent) => {
        if (carriesFiles(event)) {
            event.preventDefault();
            setIsDraggingFile(true);
        }
    };

    const handleDragLeave = (event: DragEvent) => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
            setIsDraggingFile(false);
        }
    };

    const handleDrop = (event: DragEvent) => {
        setIsDraggingFile(false);

        if (!carriesFiles(event)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const target = editor?.view.posAtCoords({
            left: event.clientX,
            top: event.clientY,
        });
        void upload([...event.dataTransfer.files], target?.pos);
    };

    const handlePaste = (event: ClipboardEvent) => {
        const files = [...event.clipboardData.files].filter((file) =>
            file.type.startsWith('image/'),
        );

        // Office apps add a picture of copied text, so text always wins over the image.
        if (
            !imageUpload ||
            files.length === 0 ||
            event.clipboardData.getData('text/plain').trim() !== ''
        ) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        void upload(files);
    };

    return (
        <FieldShell
            name={name}
            label={label}
            error={error}
            hint={hint}
            required={markRequired}
        >
            <input type="hidden" name={name} value={html} />
            <div
                aria-invalid={Boolean(error)}
                onDragOverCapture={handleDragOver}
                onDragLeave={handleDragLeave}
                onDropCapture={handleDrop}
                onPasteCapture={handlePaste}
                className={cn(
                    'relative rounded-2xl bg-background focus-within:ring-[3px] focus-within:ring-ring/50 aria-invalid:ring-[3px] aria-invalid:ring-destructive/20',
                    isArticle ? 'overflow-clip' : 'overflow-hidden',
                )}
            >
                {editor && (
                    <Toolbar
                        editor={editor}
                        className={isArticle ? 'top-16' : 'top-0'}
                        isUploading={isUploading}
                        onImages={
                            imageUpload
                                ? (files) => void upload(files)
                                : undefined
                        }
                    />
                )}
                <EditorContent editor={editor} />
                {isArticle && editor && <WordCount editor={editor} />}
                {isDraggingFile && (
                    <div className="pointer-events-none absolute inset-0 z-20 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-primary bg-accent/90 text-sm font-semibold text-accent-foreground">
                        <ImagePlus className="size-6" aria-hidden />
                        Lepaskan gambar untuk menyisipkan
                    </div>
                )}
            </div>
        </FieldShell>
    );
}

type ToolbarButtonProps = {
    icon: ComponentType<{ className?: string }>;
    label: string;
    isActive?: boolean;
    disabled?: boolean;
    onClick: () => void;
};

function ToolbarButton({
    icon: Icon,
    label,
    isActive = false,
    disabled = false,
    onClick,
}: ToolbarButtonProps) {
    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            title={label}
            aria-label={label}
            aria-pressed={isActive}
            disabled={disabled}
            onMouseDown={(event) => event.preventDefault()}
            onClick={onClick}
            className={cn(
                'size-8 text-muted-foreground',
                isActive && 'bg-accent text-accent-foreground',
            )}
        >
            <Icon className="size-4" />
        </Button>
    );
}

function ToolbarDivider() {
    return <span aria-hidden className="mx-1 h-5 w-px bg-border" />;
}

function Toolbar({
    editor,
    className,
    isUploading,
    onImages,
}: {
    editor: Editor;
    className: string;
    isUploading: boolean;
    /** Hides the image button when omitted. */
    onImages?: (files: File[]) => void;
}) {
    const state = useEditorState({
        editor,
        selector: ({ editor: current }) => ({
            isParagraph:
                current.isActive('paragraph') &&
                !current.isActive('bulletList') &&
                !current.isActive('orderedList') &&
                !current.isActive('blockquote'),
            isHeading2: current.isActive('heading', { level: 2 }),
            isHeading3: current.isActive('heading', { level: 3 }),
            isBold: current.isActive('bold'),
            isItalic: current.isActive('italic'),
            isUnderline: current.isActive('underline'),
            isStrike: current.isActive('strike'),
            isLink: current.isActive('link'),
            isBulletList: current.isActive('bulletList'),
            isOrderedList: current.isActive('orderedList'),
            isBlockquote: current.isActive('blockquote'),
            canUndo: current.can().undo(),
            canRedo: current.can().redo(),
        }),
    });

    const chain = () => editor.chain().focus();

    return (
        <div
            role="toolbar"
            aria-label="Format teks"
            className={cn(
                'sticky z-10 flex flex-wrap items-center gap-0.5 border-b border-border bg-background px-2 py-1.5',
                className,
            )}
        >
            <ToolbarButton
                icon={Pilcrow}
                label="Paragraf"
                isActive={state.isParagraph}
                onClick={() => chain().setParagraph().run()}
            />
            <ToolbarButton
                icon={Heading2}
                label="Judul besar"
                isActive={state.isHeading2}
                onClick={() => chain().toggleHeading({ level: 2 }).run()}
            />
            <ToolbarButton
                icon={Heading3}
                label="Judul kecil"
                isActive={state.isHeading3}
                onClick={() => chain().toggleHeading({ level: 3 }).run()}
            />
            <ToolbarDivider />
            <ToolbarButton
                icon={Bold}
                label="Tebal"
                isActive={state.isBold}
                onClick={() => chain().toggleBold().run()}
            />
            <ToolbarButton
                icon={Italic}
                label="Miring"
                isActive={state.isItalic}
                onClick={() => chain().toggleItalic().run()}
            />
            <ToolbarButton
                icon={Underline}
                label="Garis bawah"
                isActive={state.isUnderline}
                onClick={() => chain().toggleUnderline().run()}
            />
            <ToolbarButton
                icon={Strikethrough}
                label="Coret"
                isActive={state.isStrike}
                onClick={() => chain().toggleStrike().run()}
            />
            <ToolbarDivider />
            <ToolbarButton
                icon={List}
                label="Daftar poin"
                isActive={state.isBulletList}
                onClick={() => chain().toggleBulletList().run()}
            />
            <ToolbarButton
                icon={ListOrdered}
                label="Daftar nomor"
                isActive={state.isOrderedList}
                onClick={() => chain().toggleOrderedList().run()}
            />
            <ToolbarButton
                icon={Quote}
                label="Kutipan"
                isActive={state.isBlockquote}
                onClick={() => chain().toggleBlockquote().run()}
            />
            <ToolbarButton
                icon={Minus}
                label="Garis pemisah"
                onClick={() => chain().setHorizontalRule().run()}
            />
            <ToolbarDivider />
            <LinkButton editor={editor} isActive={state.isLink} />
            {state.isLink && (
                <ToolbarButton
                    icon={Link2Off}
                    label="Hapus tautan"
                    onClick={() =>
                        chain().extendMarkRange('link').unsetLink().run()
                    }
                />
            )}
            {onImages && (
                <ImageButton isUploading={isUploading} onSelect={onImages} />
            )}
            <ToolbarDivider />
            <ToolbarButton
                icon={Undo2}
                label="Urungkan"
                disabled={!state.canUndo}
                onClick={() => chain().undo().run()}
            />
            <ToolbarButton
                icon={Redo2}
                label="Ulangi"
                disabled={!state.canRedo}
                onClick={() => chain().redo().run()}
            />
        </div>
    );
}

function LinkButton({
    editor,
    isActive,
}: {
    editor: Editor;
    isActive: boolean;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [url, setUrl] = useState('');

    const open = (nextOpen: boolean) => {
        if (nextOpen) {
            setUrl(
                (editor.getAttributes('link').href as string | undefined) ?? '',
            );
        }

        setIsOpen(nextOpen);
    };

    const apply = (event: FormEvent) => {
        event.preventDefault();
        event.stopPropagation();

        const href = url.trim();
        const chain = editor.chain().focus().extendMarkRange('link');

        if (href === '') {
            chain.unsetLink().run();
        } else {
            chain
                .setLink({
                    href: /^(https?:\/\/|mailto:|tel:|\/)/i.test(href)
                        ? href
                        : `https://${href}`,
                })
                .run();
        }

        setIsOpen(false);
    };

    return (
        <Popover open={isOpen} onOpenChange={open}>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    title="Tautan"
                    aria-label="Tautan"
                    aria-pressed={isActive}
                    className={cn(
                        'size-8 text-muted-foreground',
                        isActive && 'bg-accent text-accent-foreground',
                    )}
                >
                    <Link2 className="size-4" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-80 p-3">
                {/* A nested <form> would submit the outer content form, so this uses a div with key handling. */}
                <div
                    className="flex gap-2"
                    onKeyDown={(event) => event.key === 'Enter' && apply(event)}
                >
                    <Input
                        value={url}
                        onChange={(event) => setUrl(event.target.value)}
                        placeholder="https://contoh.com"
                        aria-label="Alamat tautan"
                        autoFocus
                        className="h-9"
                    />
                    <Button
                        type="button"
                        className="h-9 shrink-0"
                        onClick={apply}
                    >
                        Simpan
                    </Button>
                </div>
            </PopoverContent>
        </Popover>
    );
}

function ImageButton({
    isUploading,
    onSelect,
}: {
    isUploading: boolean;
    onSelect: (files: File[]) => void;
}) {
    const fileInput = useRef<HTMLInputElement>(null);

    return (
        <>
            <input
                ref={fileInput}
                type="file"
                multiple
                accept={IMAGE_EXTENSIONS}
                aria-label="Pilih gambar isi"
                tabIndex={-1}
                className="hidden"
                onChange={(event) => {
                    onSelect([...(event.target.files ?? [])]);
                    event.target.value = '';
                }}
            />
            {isUploading ? (
                <span className="flex size-8 items-center justify-center text-muted-foreground">
                    <Spinner />
                </span>
            ) : (
                <ToolbarButton
                    icon={ImagePlus}
                    label="Sisipkan gambar"
                    onClick={() => fileInput.current?.click()}
                />
            )}
        </>
    );
}

function WordCount({ editor }: { editor: Editor }) {
    const words = useEditorState({
        editor,
        selector: ({ editor: current }) =>
            current.getText({ blockSeparator: ' ' }).match(/\S+/g)?.length ?? 0,
    });

    return (
        <p className="border-t border-border px-4 py-2 text-right text-xs text-muted-foreground tabular-nums">
            {words.toLocaleString('id-ID')} kata
            {words > 0 && ` · ${readingMinutes(words)} menit baca`}
        </p>
    );
}

/** Uploads pasted, dropped, or picked images, then inserts them together at the given position or the cursor. */
function useImageUpload(
    editor: Editor | null,
    endpoint: RouteDefinition<'post'> | undefined,
) {
    const http = useHttp<{ image: File | null }, { url: string }>({
        image: null,
    });

    const upload = async (files: File[], position?: number) => {
        if (!editor || !endpoint || files.length === 0) {
            return;
        }

        if (http.processing) {
            toast.info('Tunggu unggahan sebelumnya selesai.');

            return;
        }

        const images: { type: 'image'; attrs: { src: string; alt: string } }[] =
            [];

        for (const file of files) {
            if (
                !IMAGE_TYPES.includes(file.type) ||
                file.size > MAX_IMAGE_BYTES
            ) {
                toast.error(
                    `${file.name} dilewati. Gunakan PNG, JPG, WebP, atau GIF maksimal 4 MB.`,
                );

                continue;
            }

            http.transform(() => ({ image: file }));

            try {
                const { url } = await http.submit(endpoint);
                images.push({
                    type: 'image',
                    attrs: { src: url, alt: file.name.replace(/\.[^.]+$/, '') },
                });
            } catch {
                toast.error(`${file.name} gagal diunggah. Coba lagi.`);
            }
        }

        if (images.length === 0 || editor.isDestroyed) {
            return;
        }

        // Inserts after the selection, because replacing it would delete a selected image.
        editor
            .chain()
            .focus()
            .insertContentAt(
                Math.min(
                    position ?? editor.state.selection.to,
                    editor.state.doc.content.size,
                ),
                images,
            )
            .run();
    };

    return { upload, isUploading: http.processing };
}
