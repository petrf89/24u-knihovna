<?php

declare(strict_types=1);

namespace App\Model\Book;

/** Sortable catalog columns; values are the URL parameter values. */
enum BookSort: string
{
	case Title = 'nazev';
	case Author = 'autor';
	case Year = 'rok';
	case Rating = 'hodnoceni';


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
			self::Title => 'Název',
			self::Author => 'Autor',
			self::Year => 'Rok vydání',
			self::Rating => 'Hodnocení',
		};
	}


	public function defaultDescending(): bool
	{
		return $this === self::Rating || $this === self::Year;
	}
}
