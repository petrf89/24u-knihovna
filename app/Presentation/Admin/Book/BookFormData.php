<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Book;

use App\Model\Book\BookData;
use App\Model\Book\Isbn;

/** Typed values of the book form (property names match the form controls). */
final class BookFormData
{
	public string $title;
	public string $author;
	public ?int $publishedYear;
	public ?string $genre;
	public ?string $isbn;
	public ?int $rating;
	public ?string $annotation;


	public function toBookData(): BookData
	{
		return new BookData(
			title: trim($this->title),
			author: trim($this->author),
			publishedYear: $this->publishedYear,
			genre: $this->genre === null ? null : trim($this->genre),
			isbn: $this->isbn === null ? null : Isbn::normalize($this->isbn),
			annotation: $this->annotation === null ? null : trim($this->annotation),
			rating: $this->rating === BookFormFactory::NO_RATING ? null : $this->rating,
		);
	}
}
