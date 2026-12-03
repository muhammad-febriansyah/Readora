<?php

use App\Services\HtmlSanitizer;

test('it keeps allowed rich text formatting', function () {
    $html = '<h2>Judul</h2><p><strong>Tebal</strong>, <em>miring</em>, <u>garis</u>, <s>coret</s></p><ul><li><p>Satu</p></li></ul><ol start="3"><li><p>Tiga</p></li></ol><blockquote><p>Kutipan</p></blockquote><hr><p><img src="/storage/content-images/a.png" alt="Sampul"></p>';

    expect((new HtmlSanitizer)->clean($html))->toBe($html);
});

test('it removes unsafe markup', function (string $dirty, string $clean) {
    expect((new HtmlSanitizer)->clean($dirty))->toBe($clean);
})->with([
    'script with its content' => ['<p>Halo</p><script>alert(1)</script>', '<p>Halo</p>'],
    'iframe' => ['<p>Halo</p><iframe src="https://evil.test"></iframe>', '<p>Halo</p>'],
    'event handler attributes' => ['<p onclick="alert(1)" class="x" style="color:red">Halo</p>', '<p>Halo</p>'],
    'unknown wrappers keep their text' => ['<div><span>Halo</span> dunia</div>', 'Halo dunia'],
    'html comments' => ['<p>Halo<!-- rahasia --></p>', '<p>Halo</p>'],
    'javascript links' => ['<p><a href="javascript:alert(1)">Klik</a></p>', '<p><a>Klik</a></p>'],
    'obfuscated javascript links' => ['<p><a href=" java&#10;script:alert(1)">Klik</a></p>', '<p><a>Klik</a></p>'],
    'images with a data url' => ['<p>Halo<img src="data:image/svg+xml;base64,PHN2Zz4=">!</p>', '<p>Halo!</p>'],
    'non numeric list start' => ['<ol start="x"><li>Satu</li></ol>', '<ol><li>Satu</li></ol>'],
    'unknown link targets' => ['<p><a href="https://a.test" target="_top" rel="opener">A</a></p>', '<p><a href="https://a.test">A</a></p>'],
]);

test('it hardens links that open in a new tab', function () {
    $clean = (new HtmlSanitizer)->clean('<p><a href="https://a.test" target="_blank" rel="opener">A</a></p>');

    expect($clean)->toBe('<p><a href="https://a.test" target="_blank" rel="noopener noreferrer nofollow">A</a></p>');
});

test('it keeps contact links', function (string $href) {
    $html = '<p><a href="'.$href.'">Kontak</a></p>';

    expect((new HtmlSanitizer)->clean($html))->toBe($html);
})->with(['mailto:halo@readora.test', 'tel:+6281234', '/blog/cara-membaca', '#bab-1']);

test('it returns null when no content is left', function (?string $html) {
    expect((new HtmlSanitizer)->clean($html))->toBeNull();
})->with([
    'null' => [null],
    'whitespace' => ['   '],
    'empty editor paragraph' => ['<p></p>'],
    'only line breaks and spaces' => ['<p><br>&nbsp;</p>'],
    'only a script' => ['<script>alert(1)</script>'],
]);

test('it keeps content that is only an image', function () {
    expect((new HtmlSanitizer)->clean('<p><img src="https://cdn.test/a.png"></p>'))->toBe('<p><img src="https://cdn.test/a.png"></p>');
});

test('legacy plain text becomes paragraphs and html is left alone', function () {
    expect(HtmlSanitizer::fromPlainText("Satu & dua\nbaris\n\nDua < tiga"))->toBe('<p>Satu &amp; dua<br>baris</p><p>Dua &lt; tiga</p>')
        ->and(HtmlSanitizer::fromPlainText('<p>Sudah HTML</p>'))->toBe('<p>Sudah HTML</p>')
        ->and(HtmlSanitizer::fromPlainText('   '))->toBeNull();
});

test('html becomes readable plain text for speech and offsets', function () {
    $html = '<h2>Judul</h2><p>Satu <strong>tebal</strong> &amp; dua<br>baris</p><ul><li><p>Poin</p></li></ul>';

    expect(HtmlSanitizer::toPlainText($html))->toBe("Judul\n\nSatu tebal & dua\nbaris\n\n• Poin")
        ->and(HtmlSanitizer::toPlainText("Teks lama\n\ntanpa tag"))->toBe("Teks lama\n\ntanpa tag");
});
