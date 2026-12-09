<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use App\Model\Book\Isbn;
use Nette\Utils\Json;
use Nette\Utils\JsonException;
use Nette\Utils\Strings;

/**
 * Turns the content of books.json into BookData objects.
 * Accepts common key variants (English / Czech, camelCase / snake_case), because the file format is not fixed.
 */
final class BookRecordParser
{
	public const MAX_RECORDS = 5000;

	private const LIST_KEYS = [
		'books',
		'knihy',
		'items',
		'data',
		'records',
	];

	private const FIELD_ALIASES = [
		'title' => [
			'title',
			'name',
			'nazev',
			'název',
			'booktitle',
			'book_title',
		],
		'author' => [
			'author',
			'authors',
			'autor',
			'autori',
			'autoři',
			'writer',
		],
		'year' => [
			'year',
			'published',
			'publishedyear',
			'published_year',
			'publicationyear',
			'publication_year',
			'year_published',
			'publishedat',
			'published_at',
			'rok',
			'rokvydani',
			'rok_vydani',
			'rok_vydání',
			'rokvydání',
		],
		'genre' => [
			'genre',
			'genres',
			'zanr',
			'žánr',
			'category',
		],
		'isbn' => [
			'isbn',
			'isbn13',
			'isbn_13',
			'isbn10',
			'isbn_10',
		],
		'annotation' => [
			'annotation',
			'description',
			'summary',
			'abstract',
			'anotace',
			'popis',
		],
		'rating' => [
			'rating',
			'score',
			'stars',
			'hodnoceni',
			'hodnocení',
		],
	];


	/**
	 * @return list<BookData|string> BookData, or an error message for records that are not objects
	 * @throws ImportException
	 */
	public function parse(string $content): array
	{
		$content = Strings::trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $content));

		if ($content === '') {
			throw new ImportException('Soubor je prázdný.');
		}

		try {
			$data = Json::decode($content, forceArrays: true);
		} catch (JsonException $e) {
			throw new ImportException(match ($e->getCode()) {
				JSON_ERROR_UTF8, JSON_ERROR_UTF16 => 'Soubor není v kódování UTF-8. Uložte ho prosím znovu jako UTF-8 (v Poznámkovém bloku: Uložit jako → Kódování UTF-8).',
				default => 'Soubor není platný JSON. Zkontrolujte prosím uvozovky, čárky a závorky.',
			});
		}

		$records = $this->extractRecords($data);

		if ($records === []) {
			throw new ImportException('Soubor neobsahuje žádné knihy.');
		}

		if (count($records) > self::MAX_RECORDS) {
			throw new ImportException('Soubor obsahuje víc než ' . self::MAX_RECORDS . ' knih. Rozdělte ho prosím na menší části.');
		}

		return array_map(
			fn (mixed $record): BookData|string => is_array($record)
				? $this->toBookData($record)
				: 'Záznam není objekt s údaji o knize.',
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

		if (is_array($data)) {
			foreach ($data as $key => $value) {
				if (in_array(Strings::lower((string) $key), self::LIST_KEYS, true) && is_array($value) && array_is_list($value)) {
					return $value;
				}
			}

			if ($this->pick($data, 'title') !== null) {
				return [$data];
			}
		}

		throw new ImportException('V souboru jsme nenašli seznam knih. Očekáváme pole objektů, např. [{"title": "…", "author": "…", "year": 1990}].');
	}


	/**
	 * @param array<mixed> $record
	 */
	private function toBookData(array $record): BookData
	{
		$isbn = $this->toText($this->pick($record, 'isbn'));

		return new BookData(
			title: $this->toText($this->pick($record, 'title')) ?? '',
			author: $this->toNameList($this->pick($record, 'author')) ?? '',
			publishedYear: $this->toYear($this->pick($record, 'year')),
			genre: $this->toNameList($this->pick($record, 'genre')),
			isbn: $isbn === null ? null : Isbn::normalize($isbn),
			annotation: $this->toText($this->pick($record, 'annotation'), multiline: true),
			rating: $this->toRating($this->pick($record, 'rating')),
		);
	}


	/**
	 * @param array<mixed> $record
	 */
	private function pick(array $record, string $field): mixed
	{
		$normalized = [];

		foreach ($record as $key => $value) {
			$normalized[Strings::lower((string) $key)] = $value;
		}

		foreach (self::FIELD_ALIASES[$field] as $alias) {
			if (array_key_exists($alias, $normalized)) {
				return $normalized[$alias];
			}
		}

		return null;
	}


	private function toText(mixed $value, bool $multiline = false): ?string
	{
		if (!is_scalar($value)) {
			return null;
		}

		$text = $multiline
			? Strings::trim(Strings::normalize((string) $value))
			: Strings::trim((string) preg_replace('/\s+/u', ' ', (string) $value));

		return $text === '' ? null : $text;
	}


	/**
	 * Authors (and genres) may come as a string, a list of strings or objects with a "name" key.
	 */
	private function toNameList(mixed $value): ?string
	{
		if (is_array($value) && isset($value['name'])) {
			return $this->toText($value['name']);
		}

		if (is_array($value)) {
			$names = array_filter(array_map(
				fn (mixed $item): ?string => is_array($item) ? $this->toText($item['name'] ?? null) : $this->toText($item),
				$value,
			));

			return $names === [] ? null : implode(', ', $names);
		}

		return $this->toText($value);
	}


	private function toYear(mixed $value): ?int
	{
		if (is_int($value)) {
			return $value;
		}

		if (is_float($value)) {
			return (int) $value;
		}

		if (is_string($value) && preg_match('/^\s*(-?\d{1,4})(?:\D|$)/', $value, $match) === 1) {
			return (int) $match[1];
		}

		return null;
	}


	private function toRating(mixed $value): ?int
	{
		if (is_string($value) && is_numeric(str_replace(',', '.', $value))) {
			$value = (float) str_replace(',', '.', $value);
		}

		if (!is_int($value) && !is_float($value)) {
			return null;
		}

		$rating = (int) round($value);

		return $rating === 0 ? null : $rating;
	}
}
