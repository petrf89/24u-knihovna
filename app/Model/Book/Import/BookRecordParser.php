<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use App\Model\Convert;
use Contributte\Translation\Wrappers\Message;
use Nette\Utils\Json;
use Nette\Utils\JsonException;
use Nette\Utils\Strings;

/**
 * Parses the import JSON into BookData; keys may be English or Czech, in any case, with or without diacritics.
 */
final class BookRecordParser
{
    private const LIST_KEYS = [
        'books',
        'knihy',
        'items',
        'data',
    ];

    private const FIELD_ALIASES = [
        'title' => ['title', 'name', 'nazev'],
        'author' => ['author', 'authors', 'autor', 'autori'],
        'year' => ['year', 'published', 'publishedyear', 'publicationyear', 'rok', 'rokvydani'],
        'genre' => ['genre', 'genres', 'zanr'],
        'isbn' => ['isbn'],
        'annotation' => ['annotation', 'description', 'anotace', 'popis'],
        'rating' => ['rating', 'hodnoceni'],
    ];

    /**
     * @return list<BookData|Message> BookData, or an error for records that are not objects
     * @throws ImportException
     */
    public function parse(string $content): array
    {
        if (!Strings::checkEncoding($content)) {
            throw new ImportException(new Message('import.error.encoding'));
        }

        $content = Strings::trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $content));

        if ($content === '') {
            throw new ImportException(new Message('import.error.empty'));
        }

        try {
            $data = Json::decode($content, forceArrays: true);
        } catch (JsonException) {
            throw new ImportException(new Message('import.error.json'));
        }

        $records = $this->extractRecords($data);

        if ($records === []) {
            throw new ImportException(new Message('import.error.noBooks'));
        }

        return array_map(
            fn (mixed $record): BookData|Message => is_array($record)
                ? $this->toBookData($record)
                : new Message('import.error.notObject'),
            $records,
        );
    }

    /**
     * @return list<mixed>
     */
    private function extractRecords(mixed $data): array
    {
        if (is_array($data) && array_is_list($data)) {
            return $data;
        }

        foreach (is_array($data) ? $data : [] as $key => $value) {
            $isList = is_array($value) && array_is_list($value);

            if ($isList && in_array(self::normalizeKey($key), self::LIST_KEYS, true)) {
                return $value;
            }
        }

        throw new ImportException(new Message('import.error.noList'));
    }

    /**
     * @param array<mixed> $record
     */
    private function toBookData(array $record): BookData
    {
        $values = [];

        foreach ($record as $key => $value) {
            $values[self::normalizeKey($key)] = $value;
        }

        $pick = static function (string $field) use ($values): mixed {
            foreach (self::FIELD_ALIASES[$field] as $alias) {
                if (array_key_exists($alias, $values)) {
                    return $values[$alias];
                }
            }

            return null;
        };

        return new BookData(
            title: Convert::toText($pick('title')) ?? '',
            author: $this->toNameList($pick('author')) ?? '',
            publishedYear: $this->toYear($pick('year')),
            genre: $this->toNameList($pick('genre')),
            isbn: Convert::toText($pick('isbn')),
            annotation: Convert::toMultilineText($pick('annotation')),
            rating: $this->toRating($pick('rating')),
        );
    }

    private static function normalizeKey(int|string $key): string
    {
        return (string) preg_replace('/[^a-z]/', '', Strings::toAscii(Strings::lower((string) $key)));
    }

    /**
     * Accepts a string or a list of strings.
     */
    private function toNameList(mixed $value): ?string
    {
        if (!is_array($value)) {
            return Convert::toText($value);
        }

        $names = array_filter(array_map(Convert::toText(...), $value));

        return $names === [] ? null : implode(', ', $names);
    }

    private function toYear(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^\s*(-?\d{1,4})(?:\D|$)/', $value, $match) === 1) {
            return (int) $match[1];
        }

        return null;
    }

    private function toRating(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', $value);
        }

        if (!is_numeric($value)) {
            return null;
        }

        $rating = (int) round((float) $value);

        return $rating === 0 ? null : $rating;
    }
}
