<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Book;

use App\Model\Book\Book;
use App\Model\Book\BookRepository;
use App\Model\Book\BookRules;
use App\Model\Book\Isbn;
use Nette\Application\UI\Form;
use Nette\Forms\Controls\TextInput;

/** Add / edit book form with the same rules on the client and the server. */
final class BookFormFactory
{
	public const NO_RATING = 0;
	private const ISBN_PATTERN = '(?:\d[\- ]?){9}[\dXx]|(?:\d[\- ]?){12}\d';


	public function __construct(
		private readonly BookRepository $books,
	) {
	}


	public function create(?Book $book = null): Form
	{
		$form = new Form();

		$form->addText('title', 'Název')
			->setRequired('Vyplňte název knihy.')
			->addRule($form::MaxLength, 'Název může mít nejvýše %d znaků.', BookRules::TITLE_MAX_LENGTH);

		$form->addText('author', 'Autor')
			->setRequired('Vyplňte autora.')
			->addRule($form::MaxLength, 'Jméno autora může mít nejvýše %d znaků.', BookRules::AUTHOR_MAX_LENGTH)
			->setHtmlAttribute('list', 'author-options')
			->setHtmlAttribute('autocomplete', 'off');

		$form->addInteger('publishedYear', 'Rok vydání')
			->setRequired('Vyplňte rok vydání.')
			->addRule(
				$form::Range,
				'Rok vydání musí být mezi %d a %d.',
				[
					BookRules::YEAR_MIN,
					BookRules::yearMax(),
				],
			)
			->setHtmlAttribute('inputmode', 'numeric')
			->setHtmlAttribute('placeholder', 'např. ' . BookRules::yearMax());

		$form->addText('genre', 'Žánr')
			->setNullable()
			->addRule($form::MaxLength, 'Žánr může mít nejvýše %d znaků.', BookRules::GENRE_MAX_LENGTH)
			->setHtmlAttribute('list', 'genre-options')
			->setHtmlAttribute('autocomplete', 'off');

		$form->addText('isbn', 'ISBN')
			->setNullable()
			->setHtmlAttribute('inputmode', 'numeric')
			->setHtmlAttribute('placeholder', 'např. 978-80-7335-123-4')
			->addCondition($form::Filled)
				->addRule($form::Pattern, 'ISBN musí mít 10 nebo 13 číslic (pomlčky a mezery nevadí).', self::ISBN_PATTERN)
				->addRule(
					static fn (TextInput $input): bool => Isbn::isValid((string) $input->getValue()),
					'ISBN nemá platný kontrolní součet – zkontrolujte, zda jste ho opsali správně.',
				);

		$form->addRadioList('rating', 'Hodnocení', $this->ratingItems())
			->setDefaultValue(self::NO_RATING);

		$form->addTextArea('annotation', 'Anotace')
			->setNullable()
			->addRule($form::MaxLength, 'Anotace může mít nejvýše %d znaků.', BookRules::ANNOTATION_MAX_LENGTH)
			->setHtmlAttribute('rows', 7)
			->setHtmlAttribute('data-counter', BookRules::ANNOTATION_MAX_LENGTH);

		$form->addSubmit('save', $book === null ? 'Přidat knihu' : 'Uložit změny');

		if ($book === null) {
			$form->addSubmit('saveAndNew', 'Přidat a založit další');
		}

		if ($book !== null) {
			$form->setDefaults([
				'title' => $book->title,
				'author' => $book->author,
				'publishedYear' => $book->publishedYear,
				'genre' => $book->genre,
				'isbn' => $book->isbn,
				'rating' => $book->rating ?? self::NO_RATING,
				'annotation' => $book->annotation,
			]);
		}

		$form->onValidate[] = function (Form $form) use ($book): void {
			$this->validateUniqueness($form, $book?->id);
		};

		return $form;
	}


	/**
	 * @return list<string>
	 */
	public function authorSuggestions(): array
	{
		return $this->books->distinctValues('author');
	}


	/**
	 * @return list<string>
	 */
	public function genreSuggestions(): array
	{
		return $this->books->distinctValues('genre');
	}


	private function validateUniqueness(Form $form, ?int $bookId): void
	{
		if ($form->hasErrors()) {
			return;
		}

		$data = $form->getUntrustedValues(BookFormData::class)->toBookData();

		if ($this->books->findDuplicateId($data, $bookId) !== null) {
			$form->addError("Kniha „{$data->title}“ od autora {$data->author} z roku {$data->publishedYear} už v katalogu je.");
		}

		if ($data->isbn !== null && $this->books->isIsbnTaken($data->isbn, $bookId)) {
			/** @var TextInput $isbnInput */
			$isbnInput = $form['isbn'];
			$isbnInput->addError('Kniha s tímto ISBN už v katalogu je.');
		}
	}


	/**
	 * @return array<int, string>
	 */
	private function ratingItems(): array
	{
		$items = [self::NO_RATING => 'Bez hodnocení'];

		for ($stars = BookRules::RATING_MIN; $stars <= BookRules::RATING_MAX; $stars++) {
			$items[$stars] = "{$stars} z " . BookRules::RATING_MAX;
		}

		return $items;
	}
}
