<?php

declare(strict_types=1);

namespace App\Model\Book;

use Contributte\Translation\Wrappers\Message;

/** Book validation for the form and the import; the server-side source of truth. */
final class BookRules
{
    public const TITLE_MAX_LENGTH = 255;
    public const AUTHOR_MAX_LENGTH = 255;
    public const GENRE_MAX_LENGTH = 100;
    public const ISBN_MAX_LENGTH = 20;
    public const ANNOTATION_MAX_LENGTH = 5000;
    public const YEAR_MIN = 1;
    public const RATING_MIN = 1;
    public const RATING_MAX = 5;

    public static function yearMax(): int
    {
        return (int) date('Y');
    }

    /**
     * @return list<Message>
     */
    public static function validate(BookData $book): array
    {
        $errors = [];

        if ($book->title === '') {
            $errors[] = new Message('book.validation.titleMissing');
        }

        if ($book->author === '') {
            $errors[] = new Message('book.validation.authorMissing');
        }

        if ($book->publishedYear === null) {
            $errors[] = new Message('book.validation.yearMissing');
        } elseif (!self::inRange($book->publishedYear, self::YEAR_MIN, self::yearMax())) {
            $errors[] = new Message('book.validation.yearRange', ['min' => self::YEAR_MIN, 'max' => self::yearMax()]);
        }

        $lengthLimits = [
            'titleTooLong' => [$book->title, self::TITLE_MAX_LENGTH],
            'authorTooLong' => [$book->author, self::AUTHOR_MAX_LENGTH],
            'genreTooLong' => [$book->genre, self::GENRE_MAX_LENGTH],
            'isbnTooLong' => [$book->isbn, self::ISBN_MAX_LENGTH],
            'annotationTooLong' => [$book->annotation, self::ANNOTATION_MAX_LENGTH],
        ];

        foreach ($lengthLimits as $key => [$value, $max]) {
            if (mb_strlen((string) $value) > $max) {
                $errors[] = new Message("book.validation.{$key}", $max);
            }
        }

        if ($book->rating !== null && !self::inRange($book->rating, self::RATING_MIN, self::RATING_MAX)) {
            $errors[] = new Message('book.validation.ratingRange', [
                'min' => self::RATING_MIN,
                'max' => self::RATING_MAX,
            ]);
        }

        return $errors;
    }

    private static function inRange(int $value, int $min, int $max): bool
    {
        return $value >= $min && $value <= $max;
    }
}
