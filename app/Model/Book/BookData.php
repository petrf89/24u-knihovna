<?php

declare(strict_types=1);

namespace App\Model\Book;

use Nette\Utils\Strings;

/** Book values from the form or an import, before saving. */
final readonly class BookData
{
    public function __construct(
        public string $title,
        public string $author,
        public ?int $publishedYear,
        public ?string $genre = null,
        public ?string $isbn = null,
        public ?string $annotation = null,
        public ?int $rating = null,
    ) {
    }

    /**
     * Same title, author and year (case-insensitive) is considered the same book.
     */
    public function duplicateKey(): string
    {
        return self::key($this->title, $this->author, $this->publishedYear);
    }

    public static function key(string $title, string $author, ?int $year): string
    {
        $normalize = static fn (string $value): string => Strings::lower(Strings::normalize($value));

        return "{$normalize($title)}|{$normalize($author)}|{$year}";
    }

    /**
     * @return array<string, string|int|null>
     */
    public function toRow(): array
    {
        return [
            'title' => $this->title,
            'author' => $this->author,
            'published_year' => $this->publishedYear,
            'genre' => $this->genre,
            'isbn' => $this->isbn,
            'annotation' => $this->annotation,
            'rating' => $this->rating,
        ];
    }
}
