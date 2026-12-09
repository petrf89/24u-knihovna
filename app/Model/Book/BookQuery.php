<?php

declare(strict_types=1);

namespace App\Model\Book;

/** Catalog filter: substring search and sorting, built from URL parameters. */
final readonly class BookQuery
{
	public const DIRECTION_ASC = 'asc';
	public const DIRECTION_DESC = 'desc';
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


	public function direction(): string
	{
		return $this->descending ? self::DIRECTION_DESC : self::DIRECTION_ASC;
	}


	public function isFiltered(): bool
	{
		return $this->search !== '';
	}


	/**
	 * Parameters for a link that sorts by the given column (clicking the active column flips direction).
	 *
	 * @return array{q: ?string, razeni: string, smer: string}
	 */
	public function sortLinkParameters(BookSort $column): array
	{
		$descending = $column === $this->sort ? !$this->descending : $column->defaultDescending();

		return [
			'q' => $this->search === '' ? null : $this->search,
			'razeni' => $column->value,
			'smer' => $descending ? self::DIRECTION_DESC : self::DIRECTION_ASC,
		];
	}


	/**
	 * @return array{q: ?string, razeni: ?string, smer: ?string}
	 */
	public function linkParameters(): array
	{
		$isDefault = $this->sort === BookSort::Title && !$this->descending;

		return [
			'q' => $this->search === '' ? null : $this->search,
			'razeni' => $isDefault ? null : $this->sort->value,
			'smer' => $isDefault ? null : $this->direction(),
		];
	}
}
