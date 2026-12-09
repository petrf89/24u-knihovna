<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

enum ImportStatus: string
{
	case New = 'new';
	case Duplicate = 'duplicate';
	case Invalid = 'invalid';


	public function label(): string
	{
		return match ($this) {
			self::New => 'Nová',
			self::Duplicate => 'Už v evidenci',
			self::Invalid => 'Chyba',
		};
	}
}
