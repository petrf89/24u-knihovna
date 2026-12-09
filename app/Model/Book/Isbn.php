<?php

declare(strict_types=1);

namespace App\Model\Book;

/** ISBN-10 / ISBN-13 normalization and checksum validation. */
final class Isbn
{
	public static function normalize(string $value): string
	{
		return strtoupper((string) preg_replace('/[\s\-]+/', '', $value));
	}


	public static function isValid(string $value): bool
	{
		$isbn = self::normalize($value);

		if (preg_match('/^\d{9}[\dX]$/', $isbn) === 1) {
			return self::isValidIsbn10($isbn);
		}

		if (preg_match('/^97[89]\d{10}$/', $isbn) === 1) {
			return self::isValidIsbn13($isbn);
		}

		return false;
	}


	private static function isValidIsbn10(string $isbn): bool
	{
		$sum = 0;

		for ($i = 0; $i < 10; $i++) {
			$digit = $isbn[$i] === 'X' ? 10 : (int) $isbn[$i];
			$sum += $digit * (10 - $i);
		}

		return $sum % 11 === 0;
	}


	private static function isValidIsbn13(string $isbn): bool
	{
		$sum = 0;

		for ($i = 0; $i < 13; $i++) {
			$sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
		}

		return $sum % 10 === 0;
	}
}
