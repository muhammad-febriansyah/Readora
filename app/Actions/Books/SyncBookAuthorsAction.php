<?php

namespace App\Actions\Books;

use App\Models\Author;
use App\Models\Book;
use App\Services\AuthorNameParser;

class SyncBookAuthorsAction
{
    public function __construct(private AuthorNameParser $parser) {}

    /**
     * Link a book to the authors named in free text and store the canonical display text.
     */
    public function handle(Book $book, string $authorText): void
    {
        $links = [];
        $names = [];

        foreach ($this->parser->parse($authorText) as $name) {
            $author = Author::query()->firstOrCreate(['slug' => Author::slugFor($name)], ['name' => $name]);

            if (isset($links[$author->id])) {
                continue;
            }

            $links[$author->id] = ['position' => count($links)];
            $names[] = $author->name;
        }

        $book->authors()->sync($links);
        $book->forceFill(['author' => $this->parser->format($names)])->save();
    }

    /**
     * Refresh the display text of every book written by an author after a rename.
     */
    public function refreshBooksFor(Author $author): void
    {
        $author->books()
            ->select('books.id')
            ->with('authors:id,name')
            ->chunkById(200, function ($books): void {
                foreach ($books as $book) {
                    Book::query()->whereKey($book->id)->update([
                        'author' => $this->parser->format($book->authors->pluck('name')->all()),
                    ]);
                }
            }, 'books.id', 'id');
    }
}
