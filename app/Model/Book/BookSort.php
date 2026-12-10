<?php

declare(strict_types=1);

namespace App\Model\Book;

/** Sortable catalog columns; values are the URL parameter values. */
enum BookSort: string
{
    case Title = 'title';
    case Author = 'author';
    case Year = 'year';
    case Rating = 'rating';

    public function column(): string
    {
        return match ($this) {
            self::Title => 'title',
            self::Author => 'author',
            self::Year => 'published_year',
            self::Rating => 'rating',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Title => 'book.column.title',
            self::Author => 'book.column.author',
            self::Year => 'book.column.year',
            self::Rating => 'book.column.rating',
        };
    }

    public function defaultDescending(): bool
    {
        return $this === self::Rating || $this === self::Year;
    }
}
