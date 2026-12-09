<?php

declare(strict_types=1);

namespace App\Model\Book;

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
			id: (int) $row['id'],
			title: (string) $row['title'],
			author: (string) $row['author'],
			publishedYear: (int) $row['published_year'],
			genre: self::nullableString($row['genre']),
			isbn: self::nullableString($row['isbn']),
			annotation: self::nullableString($row['annotation']),
			rating: $row['rating'] === null ? null : (int) $row['rating'],
			createdAt: $row['created_at'],
		);
	}


	public function toData(): BookData
	{
		return new BookData(
			title: $this->title,
			author: $this->author,
			publishedYear: $this->publishedYear,
			genre: $this->genre,
			isbn: $this->isbn,
			annotation: $this->annotation,
			rating: $this->rating,
		);
	}


	/**
	 * @return list<string>
	 */
	public function annotationParagraphs(): array
	{
		if ($this->annotation === null) {
			return [];
		}

		$paragraphs = preg_split('/\R{2,}/', trim($this->annotation)) ?: [];

		return array_values(array_filter(array_map(trim(...), $paragraphs), static fn (string $p): bool => $p !== ''));
	}


	private static function nullableString(mixed $value): ?string
	{
		return $value === null || $value === '' ? null : (string) $value;
	}
}
