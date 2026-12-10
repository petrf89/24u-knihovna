<?php

declare(strict_types=1);

namespace App\Model\Book;

use App\Model\Convert;
use DateTimeInterface;
use Dibi\Row;

/** Stored book as shown in the catalog and administration. */
final readonly class Book
{
    public function __construct(
        public int $id,
        public string $title,
        public string $author,
        public int $publishedYear,
        public ?string $genre,
        public ?string $isbn,
        public ?string $annotation,
        public ?int $rating,
        public DateTimeInterface $createdAt,
    ) {
    }

    public static function fromRow(Row $row): self
    {
        return new self(
            id: Convert::toInt($row['id']),
            title: Convert::toString($row['title']),
            author: Convert::toString($row['author']),
            publishedYear: Convert::toInt($row['published_year']),
            genre: Convert::toText($row['genre']),
            isbn: Convert::toText($row['isbn']),
            annotation: Convert::toMultilineText($row['annotation']),
            rating: Convert::toIntOrNull($row['rating']),
            createdAt: Convert::toDateTime($row['created_at']),
        );
    }
}
