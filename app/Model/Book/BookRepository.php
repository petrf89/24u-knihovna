<?php

declare(strict_types=1);

namespace App\Model\Book;

use Dibi\Connection;
use Dibi\Fluent;
use Dibi\Row;

/** Database access for the books table. */
final class BookRepository
{
	private const TABLE = 'books';
	private const SEARCH_COLLATION = 'utf8mb4_unicode_ci';


	public function __construct(
		private readonly Connection $db,
	) {
	}


	/**
	 * @return list<Book>
	 */
	public function search(BookQuery $query, ?int $limit = null, int $offset = 0): array
	{
		$fluent = $this->filtered($query);

		if ($query->sort === BookSort::Rating) {
			$fluent->orderBy('rating IS NULL');
		}

		$fluent->orderBy('%n %sql', $query->sort->column(), $query->descending ? 'DESC' : 'ASC')
			->orderBy('title, id');

		if ($limit !== null) {
			$fluent->limit($limit)->offset($offset);
		}

		return $this->toBooks($fluent->fetchAll());
	}


	public function count(BookQuery $query): int
	{
		return $this->filtered($query)->count();
	}


	public function countAll(): int
	{
		return (int) $this->db->fetchSingle('SELECT COUNT(*) FROM %n', self::TABLE);
	}


	public function find(int $id): ?Book
	{
		$row = $this->db->fetch('SELECT * FROM %n WHERE id = %i', self::TABLE, $id);

		return $row === null ? null : Book::fromRow($row);
	}


	public function insert(BookData $book): int
	{
		$this->db->query('INSERT INTO %n %v', self::TABLE, $book->toRow());

		return $this->db->getInsertId();
	}


	/**
	 * @param list<BookData> $books
	 */
	public function insertMany(array $books): int
	{
		return $this->db->transaction(function () use ($books): int {
			foreach ($books as $book) {
				$this->insert($book);
			}

			return count($books);
		});
	}


	public function update(int $id, BookData $book): void
	{
		$this->db->query('UPDATE %n SET %a WHERE id = %i', self::TABLE, $book->toRow(), $id);
	}


	public function delete(int $id): void
	{
		$this->db->query('DELETE FROM %n WHERE id = %i', self::TABLE, $id);
	}


	public function findDuplicateId(BookData $book, ?int $exceptId = null): ?int
	{
		$id = $this->db->fetchSingle(
			'SELECT id
			FROM %n
			WHERE title = %s
				AND author = %s
				AND published_year = %i
				%if AND id != %i %end
			LIMIT 1',
			self::TABLE,
			$book->title,
			$book->author,
			$book->publishedYear,
			$exceptId !== null,
			$exceptId,
		);

		return $id === null ? null : (int) $id;
	}


	public function isIsbnTaken(string $isbn, ?int $exceptId = null): bool
	{
		return $this->db->fetchSingle(
			'SELECT 1
			FROM %n
			WHERE isbn = %s
				%if AND id != %i %end
			LIMIT 1',
			self::TABLE,
			$isbn,
			$exceptId !== null,
			$exceptId,
		) !== null;
	}


	/**
	 * Keys of stored books for duplicate detection during import.
	 *
	 * @return array{keys: array<string, true>, isbns: array<string, true>}
	 */
	public function existingKeys(): array
	{
		$keys = [];
		$isbns = [];
		$rows = $this->db->query('SELECT title, author, published_year, isbn FROM %n', self::TABLE);

		foreach ($rows as $row) {
			$keys[BookData::key((string) $row['title'], (string) $row['author'], (int) $row['published_year'])] = true;

			if ($row['isbn'] !== null) {
				$isbns[(string) $row['isbn']] = true;
			}
		}

		return [
			'keys' => $keys,
			'isbns' => $isbns,
		];
	}


	/**
	 * Distinct authors or genres for form autocompletion.
	 *
	 * @return list<string>
	 */
	public function distinctValues(string $column): array
	{
		if (!in_array($column, ['author', 'genre'], true)) {
			throw new \InvalidArgumentException("Column '{$column}' is not allowed.");
		}

		$values = $this->db->fetchPairs(
			'SELECT DISTINCT %n
			FROM %n
			WHERE %n IS NOT NULL
			ORDER BY %n',
			$column,
			self::TABLE,
			$column,
			$column,
		);

		return array_values(array_map(strval(...), $values));
	}


	private function filtered(BookQuery $query): Fluent
	{
		$fluent = $this->db->select('*')->from(self::TABLE);

		if ($query->search !== '') {
			$fluent->where(
				'(title COLLATE %sql LIKE %~like~ OR author COLLATE %sql LIKE %~like~ OR genre COLLATE %sql LIKE %~like~)',
				self::SEARCH_COLLATION,
				$query->search,
				self::SEARCH_COLLATION,
				$query->search,
				self::SEARCH_COLLATION,
				$query->search,
			);
		}

		return $fluent;
	}


	/**
	 * @param array<Row> $rows
	 * @return list<Book>
	 */
	private function toBooks(array $rows): array
	{
		return array_values(array_map(Book::fromRow(...), $rows));
	}
}
