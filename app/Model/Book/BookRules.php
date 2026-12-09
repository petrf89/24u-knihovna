<?php

declare(strict_types=1);

namespace App\Model\Book;

/** Validation limits shared by the admin form and the JSON import. */
final class BookRules
{
	public const TITLE_MAX_LENGTH = 255;
	public const AUTHOR_MAX_LENGTH = 255;
	public const GENRE_MAX_LENGTH = 100;
	public const ANNOTATION_MAX_LENGTH = 5000;
	public const YEAR_MIN = 1;
	public const RATING_MIN = 1;
	public const RATING_MAX = 5;


	public static function yearMax(): int
	{
		return (int) date('Y');
	}


	/**
	 * @return list<string>
	 */
	public static function validate(BookData $book): array
	{
		$errors = [];

		if ($book->title === '') {
			$errors[] = 'Chybí název knihy.';
		} elseif (mb_strlen($book->title) > self::TITLE_MAX_LENGTH) {
			$errors[] = 'Název je delší než ' . self::TITLE_MAX_LENGTH . ' znaků.';
		}

		if ($book->author === '') {
			$errors[] = 'Chybí autor.';
		} elseif (mb_strlen($book->author) > self::AUTHOR_MAX_LENGTH) {
			$errors[] = 'Jméno autora je delší než ' . self::AUTHOR_MAX_LENGTH . ' znaků.';
		}

		if ($book->publishedYear === null) {
			$errors[] = 'Chybí rok vydání.';
		} elseif ($book->publishedYear < self::YEAR_MIN || $book->publishedYear > self::yearMax()) {
			$errors[] = 'Rok vydání musí být mezi ' . self::YEAR_MIN . ' a ' . self::yearMax() . '.';
		}

		if ($book->genre !== null && mb_strlen($book->genre) > self::GENRE_MAX_LENGTH) {
			$errors[] = 'Žánr je delší než ' . self::GENRE_MAX_LENGTH . ' znaků.';
		}

		if ($book->isbn !== null && !Isbn::isValid($book->isbn)) {
			$errors[] = "ISBN {$book->isbn} není platné.";
		}

		if ($book->annotation !== null && mb_strlen($book->annotation) > self::ANNOTATION_MAX_LENGTH) {
			$errors[] = 'Anotace je delší než ' . self::ANNOTATION_MAX_LENGTH . ' znaků.';
		}

		if ($book->rating !== null && ($book->rating < self::RATING_MIN || $book->rating > self::RATING_MAX)) {
			$errors[] = 'Hodnocení musí být od ' . self::RATING_MIN . ' do ' . self::RATING_MAX . '.';
		}

		return $errors;
	}
}
