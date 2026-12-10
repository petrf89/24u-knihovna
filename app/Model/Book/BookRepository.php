<?php

declare(strict_types=1);

namespace App\Model\Book;

use App\Model\Convert;
use Dibi\Connection;
use Dibi\Fluent;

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

        return array_map(Book::fromRow(...), $fluent->fetchAll());
    }

    public function count(BookQuery $query): int
    {
        return $this->filtered($query)->count();
    }

    public function countAll(): int
    {
        return Convert::toInt($this->db->fetchSingle('SELECT COUNT(*) FROM %n', self::TABLE));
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
        $candidates = $this->db->query(
            'SELECT id, title, author
            FROM %n
            WHERE published_year = %i
                %if AND id != %i %end',
            self::TABLE,
            $book->publishedYear,
            $exceptId !== null,
            $exceptId,
        );

        foreach ($candidates as $row) {
            $key = BookData::key(
                Convert::toString($row['title']),
                Convert::toString($row['author']),
                $book->publishedYear,
            );

            if ($key === $book->duplicateKey()) {
                return Convert::toInt($row['id']);
            }
        }

        return null;
    }

    /**
     * @return array<string, true> duplicate keys of all books in the catalog
     */
    public function existingKeys(): array
    {
        $keys = [];

        foreach ($this->db->query('SELECT title, author, published_year FROM %n', self::TABLE) as $row) {
            $key = BookData::key(
                Convert::toString($row['title']),
                Convert::toString($row['author']),
                Convert::toInt($row['published_year']),
            );
            $keys[$key] = true;
        }

        return $keys;
    }

    /**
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

        return array_values(array_map(Convert::toString(...), $values));
    }

    private function filtered(BookQuery $query): Fluent
    {
        $fluent = $this->db->select('*')->from(self::TABLE);

        if ($query->search !== '') {
            $fluent->where(
                '(title COLLATE %sql LIKE %~like~'
                . ' OR author COLLATE %sql LIKE %~like~'
                . ' OR genre COLLATE %sql LIKE %~like~)',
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
}
