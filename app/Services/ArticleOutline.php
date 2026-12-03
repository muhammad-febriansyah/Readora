<?php

namespace App\Services;

use Dom\HTMLDocument;
use Illuminate\Support\Str;

/**
 * Gives the section headings of an article an anchor, so the website can show a table of contents.
 */
class ArticleOutline
{
    public function __construct(private HtmlSanitizer $sanitizer) {}

    /**
     * Sanitize the body and give each second level heading a unique id.
     *
     * @return array{html: string, headings: list<array{id: string, text: string}>}
     */
    public function build(string $body): array
    {
        $html = $this->sanitizer->clean(HtmlSanitizer::fromPlainText($body)) ?? '';

        if ($html === '') {
            return ['html' => '', 'headings' => []];
        }

        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR, 'UTF-8');
        $headings = [];
        $used = [];

        foreach ($document->querySelectorAll('h2') as $heading) {
            $text = trim(preg_replace('/\s+/u', ' ', $heading->textContent ?? '') ?? '');

            if ($text === '') {
                continue;
            }

            $base = Str::slug($text) ?: 'bagian';
            $id = $base;

            for ($suffix = 2; in_array($id, $used, true); $suffix++) {
                $id = $base.'-'.$suffix;
            }

            $used[] = $id;
            $heading->setAttribute('id', $id);
            $headings[] = ['id' => $id, 'text' => $text];
        }

        return ['html' => trim($document->body->innerHTML ?? $html), 'headings' => $headings];
    }
}
