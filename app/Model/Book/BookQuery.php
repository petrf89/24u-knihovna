<?php

declare(strict_types=1);

namespace App\Model\Book;

/** Catalog filter: substring search and sorting, built from URL parameters. */
final readonly class BookQuery
{
    private const DIRECTION_ASC = 'asc';
    private const DIRECTION_DESC = 'desc';
    private const SEARCH_MAX_LENGTH = 100;

    public function __construct(
        public string $search = '',
        public BookSort $sort = BookSort::Title,
        public bool $descending = false,
    ) {
    }

    public static function fromParameters(?string $search, ?string $sort, ?string $direction): self
    {
        $sortColumn = BookSort::tryFrom((string) $sort) ?? BookSort::Title;
        $descending = match ($direction) {
            self::DIRECTION_DESC => true,
            self::DIRECTION_ASC => false,
            default => $sort !== null && $sortColumn->defaultDescending(),
        };

        return new self(
            search: mb_substr(trim((string) $search), 0, self::SEARCH_MAX_LENGTH),
            sort: $sortColumn,
            descending: $descending,
        );
    }

    public function isFiltered(): bool
    {
        return $this->search !== '';
    }

    /**
     * @return array{q: ?string, sort: ?string, dir: ?string}
     */
    public function linkParameters(): array
    {
        return $this->parameters($this->sort, $this->descending);
    }

    /**
     * Link parameters for sorting by a column; the active column flips direction.
     *
     * @return array{q: ?string, sort: ?string, dir: ?string}
     */
    public function sortLinkParameters(BookSort $column): array
    {
        $descending = $column === $this->sort ? !$this->descending : $column->defaultDescending();

        return $this->parameters($column, $descending);
    }

    /**
     * @return array{q: ?string, sort: ?string, dir: ?string}
     */
    private function parameters(BookSort $sort, bool $descending): array
    {
        $isDefault = $sort === BookSort::Title && !$descending;

        return [
            'q' => $this->isFiltered() ? $this->search : null,
            'sort' => $isDefault ? null : $sort->value,
            'dir' => match (true) {
                $isDefault => null,
                $descending => self::DIRECTION_DESC,
                default => self::DIRECTION_ASC,
            },
        ];
    }
}
