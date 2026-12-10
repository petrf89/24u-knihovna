<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Book;

use App\Model\Book\BookData;
use App\Model\Convert;

/** Typed values of the book form. */
final class BookFormData
{
    public string $title;

    public string $author;

    public ?int $publishedYear;

    public ?string $genre;

    public ?string $isbn;

    public ?int $rating;

    public ?string $annotation;

    public function toBookData(): BookData
    {
        return new BookData(
            title: Convert::toText($this->title) ?? '',
            author: Convert::toText($this->author) ?? '',
            publishedYear: $this->publishedYear,
            genre: Convert::toText($this->genre),
            isbn: Convert::toText($this->isbn),
            annotation: Convert::toMultilineText($this->annotation),
            rating: $this->rating === BookFormFactory::NO_RATING ? null : $this->rating,
        );
    }
}
