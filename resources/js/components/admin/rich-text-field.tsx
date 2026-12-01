import type { ReactNode } from 'react';
import { lazy, Suspense } from 'react';
import { FieldShell } from '@/components/admin/setting-fields';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

export type RichTextFieldProps = {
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
    /** Long-form mode: the toolbar follows page scroll and a word count shows below the text. */
    isArticle?: boolean;
};

const RichTextEditor = lazy(() =>
    import('@/components/admin/rich-text-editor').then((module) => ({
        default: module.RichTextEditor,
    })),
);

/**
 * Turns legacy plain-text bodies into paragraphs so they keep their line breaks in the editor.
 */
export function toEditorHtml(value: string | null | undefined): string {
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

/**
 * Shown while the editor code loads. It already submits the starting value, so saving early loses nothing.
 */
function RichTextFieldPlaceholder({
    name,
    label,
    value,
    error,
    hint,
    markRequired = false,
    minHeightClass = 'min-h-80',
}: RichTextFieldProps) {
    return (
        <FieldShell
            name={name}
            label={label}
            error={error}
            hint={hint}
            required={markRequired}
        >
            <input type="hidden" name={name} value={toEditorHtml(value)} />
            <div
                className="overflow-hidden rounded-2xl bg-background"
                aria-busy
                aria-label={`Memuat editor ${label.toLowerCase()}`}
            >
                <div className="flex gap-1.5 border-b border-border p-2">
                    {[0, 1, 2, 3, 4, 5].map((button) => (
                        <Skeleton key={button} className="size-8 rounded-lg" />
                    ))}
                </div>
                <Skeleton className={cn('m-4 rounded-xl', minHeightClass)} />
            </div>
        </FieldShell>
    );
}

/**
 * A rich text field that submits HTML under `name`. The Tiptap editor loads on demand.
 */
export function RichTextField(props: RichTextFieldProps) {
    return (
        <Suspense fallback={<RichTextFieldPlaceholder {...props} />}>
            <RichTextEditor {...props} />
        </Suspense>
    );
}
