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
import type { ComponentType, FormEvent, ReactNode } from 'react';
import { useRef, useState } from 'react';
import { FieldShell } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

type RichTextFieldProps = {
    name: string;
    label: string;
    value?: string | null;
    error?: string;
    hint?: ReactNode;
    placeholder?: string;
    /** Shows the required mark without the native attribute, for fields inside hidden tabs. */
    markRequired?: boolean;
    /** Endpoint that accepts an `image` upload and responds with `{ url }`. Hides the image button when omitted. */
    imageUpload?: RouteDefinition<'post'>;
    /** Called with the current HTML ('' when empty) after every edit. */
    onChange?: (html: string) => void;
    /** Minimum height of the writing area, as a Tailwind class. */
    minHeightClass?: string;
};

/**
 * Turns legacy plain-text bodies into paragraphs so they keep their line breaks in the editor.
 */
function toEditorHtml(value: string | null | undefined): string {
    const content = value?.trim() ?? '';

    if (content === '' || /<\/?[a-z][\s\S]*>/i.test(content)) {
        return content;
    }

    const escape = (text: string) =>
        text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    return content
        .split(/\n{2,}/)
        .map(
            (paragraph) => `<p>${escape(paragraph).replace(/\n/g, '<br>')}</p>`,
        )
        .join('');
}

export function RichTextField({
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
}: RichTextFieldProps) {
    const [html, setHtml] = useState(() => toEditorHtml(value));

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
                className="overflow-hidden rounded-2xl bg-background focus-within:ring-[3px] focus-within:ring-ring/50 aria-invalid:ring-[3px] aria-invalid:ring-destructive/20"
            >
                {editor && (
                    <Toolbar editor={editor} imageUpload={imageUpload} />
                )}
                <EditorContent editor={editor} />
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
    imageUpload,
}: {
    editor: Editor;
    imageUpload?: RouteDefinition<'post'>;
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
            className="sticky top-0 z-10 flex flex-wrap items-center gap-0.5 border-b border-border bg-background px-2 py-1.5"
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
            {imageUpload && (
                <ImageButton editor={editor} endpoint={imageUpload} />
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
    editor,
    endpoint,
}: {
    editor: Editor;
    endpoint: RouteDefinition<'post'>;
}) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [uploadError, setUploadError] = useState<string | null>(null);
    const http = useHttp<{ image: File | null }, { url: string }>({
        image: null,
    });

    const upload = async (file: File) => {
        setUploadError(null);
        http.transform(() => ({ image: file }));

        try {
            const { url } = await http.submit(endpoint);
            editor
                .chain()
                .focus()
                .setImage({ src: url, alt: file.name.replace(/\.[^.]+$/, '') })
                .run();
        } catch {
            setUploadError(
                'Gagal mengunggah gambar. Pastikan PNG, JPG, WebP, atau GIF maksimal 4 MB.',
            );
        } finally {
            if (fileInput.current) {
                fileInput.current.value = '';
            }
        }
    };

    return (
        <>
            <input
                ref={fileInput}
                type="file"
                accept=".png,.jpg,.jpeg,.webp,.gif"
                className="hidden"
                onChange={(event) => {
                    const file = event.target.files?.[0];

                    if (file) {
                        void upload(file);
                    }
                }}
            />
            {http.processing ? (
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
            {uploadError && (
                <span
                    role="alert"
                    className="basis-full px-1 text-xs text-destructive"
                >
                    {uploadError}
                </span>
            )}
        </>
    );
}
