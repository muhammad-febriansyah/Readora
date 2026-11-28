<?php

namespace App\Services;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Reduces rich-text HTML from the admin editor to a small, safe allowlist before it is stored and served to apps.
 */
class HtmlSanitizer
{
    /**
     * Allowed elements mapped to the attributes each may keep.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_ELEMENTS = [
        'p' => [],
        'br' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'code' => [],
        'pre' => [],
        'blockquote' => [],
        'ul' => [],
        'ol' => ['start'],
        'li' => [],
        'hr' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'title'],
    ];

    /**
     * Elements removed together with everything inside them.
     *
     * @var list<string>
     */
    private const DROPPED_ELEMENTS = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'noscript', 'template',
        'svg', 'math', 'form', 'input', 'button', 'select', 'textarea', 'head', 'title', 'meta', 'link', 'base',
    ];

    /**
     * Return sanitized HTML, or null when nothing meaningful is left.
     */
    public function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR, 'UTF-8');
        $body = $document->body;

        if ($body === null) {
            return null;
        }

        $this->cleanChildren($body);

        $cleaned = trim($body->innerHTML);
        $text = trim(html_entity_decode(strip_tags($cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{00A0}");

        return $text === '' && ! str_contains($cleaned, '<img') ? null : $cleaned;
    }

    /**
     * One line of text that may only keep bold and italic, or null when nothing is left.
     */
    public function cleanInline(?string $html): ?string
    {
        $cleaned = $this->clean($html);

        if ($cleaned === null) {
            return null;
        }

        $inline = trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace(['</p>', '<br>'], ' ', $cleaned), '<em><strong>')) ?? '');

        return $inline === '' ? null : $inline;
    }

    /**
     * Wrap legacy plain text (paragraphs separated by blank lines) in paragraph tags; HTML is returned as is.
     */
    public static function fromPlainText(?string $text): ?string
    {
        $text = trim((string) $text);

        if ($text === '' || preg_match('/<\/?[a-z][^>]*>/i', $text) === 1) {
            return $text === '' ? null : $text;
        }

        return collect(preg_split('/\R{2,}/u', $text) ?: [])
            ->map(fn (string $paragraph): string => '<p>'.preg_replace('/\R/u', '<br>', e(trim($paragraph))).'</p>')
            ->implode('');
    }

    /**
     * Readable plain text for speech, word counts, AI prompts, and character offsets.
     * Block elements become line breaks and paragraphs are separated by a blank line.
     */
    public static function toPlainText(?string $html): string
    {
        $html = (string) $html;

        if (preg_match('/<\/?[a-z][^>]*>/i', $html) !== 1) {
            return trim($html);
        }

        $text = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<li[^>]*>/i', '• ', $text) ?? $text;
        $text = preg_replace('/<\/(p|h[1-6]|li|blockquote|pre|ul|ol)>|<hr\s*\/?>/i', "\n\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/u", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function cleanChildren(Node $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof Text) {
                continue;
            }

            if (! $node instanceof Element) {
                $node->remove();

                continue;
            }

            $tag = strtolower($node->localName);

            if (in_array($tag, self::DROPPED_ELEMENTS, true)) {
                $node->remove();

                continue;
            }

            if (! array_key_exists($tag, self::ALLOWED_ELEMENTS)) {
                $this->cleanChildren($node);
                $node->replaceWith(...iterator_to_array($node->childNodes));

                continue;
            }

            if (! $this->cleanAttributes($node, $tag)) {
                $node->remove();

                continue;
            }

            $this->cleanChildren($node);
        }
    }

    /**
     * Strip attributes outside the allowlist. Returns false when the element must be removed entirely.
     */
    private function cleanAttributes(Element $element, string $tag): bool
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! in_array(strtolower($attribute->name), self::ALLOWED_ELEMENTS[$tag], true)) {
                $element->removeAttribute($attribute->name);
            }
        }

        return match ($tag) {
            'a' => $this->cleanLink($element),
            'img' => $this->isSafeUrl($element->getAttribute('src'), allowContactSchemes: false),
            'ol' => $this->cleanListStart($element),
            default => true,
        };
    }

    private function cleanLink(Element $link): bool
    {
        if (! $this->isSafeUrl($link->getAttribute('href'), allowContactSchemes: true)) {
            $link->removeAttribute('href');
        }

        if ($link->getAttribute('target') === '_blank') {
            $link->setAttribute('rel', 'noopener noreferrer nofollow');
        } else {
            $link->removeAttribute('target');
            $link->removeAttribute('rel');
        }

        return true;
    }

    private function cleanListStart(Element $list): bool
    {
        $start = $list->getAttribute('start');

        if ($start !== null && ! ctype_digit($start)) {
            $list->removeAttribute('start');
        }

        return true;
    }

    private function isSafeUrl(?string $url, bool $allowContactSchemes): bool
    {
        $url = preg_replace('/[\x00-\x20]+/', '', (string) $url) ?? '';

        if ($url === '') {
            return false;
        }

        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $schemes = $allowContactSchemes ? 'https?|mailto|tel' : 'https?';

        return preg_match('/^(?:'.$schemes.'):/i', $url) === 1;
    }
}
