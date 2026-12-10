<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Book;

use App\Model\Book\Book;
use App\Model\Book\BookRepository;
use App\Model\Book\BookRules;
use Contributte\Translation\Wrappers\Message;
use Nette\Application\UI\Form;

/** Book form; Nette rules check in the browser, BookRules and duplicates on the server. */
final class BookFormFactory
{
    public const NO_RATING = 0;

    public function __construct(
        private readonly BookRepository $books,
    ) {
    }

    public function create(?Book $book = null): Form
    {
        $form = new Form();

        $form->addText('title', 'book.form.title')
            ->setRequired('book.form.titleRequired')
            ->addRule(Form::MaxLength, 'book.validation.titleTooLong', BookRules::TITLE_MAX_LENGTH);

        $form->addText('author', 'book.form.author')
            ->setRequired('book.form.authorRequired')
            ->addRule(Form::MaxLength, 'book.validation.authorTooLong', BookRules::AUTHOR_MAX_LENGTH)
            ->setHtmlAttribute('list', 'author-options')
            ->setHtmlAttribute('autocomplete', 'off');

        $form->addInteger('publishedYear', 'book.form.year')
            ->setRequired('book.form.yearRequired')
            ->addRule(
                Form::Range,
                'book.form.yearRange',
                [
                    BookRules::YEAR_MIN,
                    BookRules::yearMax(),
                ],
            )
            ->setHtmlAttribute('inputmode', 'numeric')
            ->setHtmlAttribute(
                'placeholder',
                new Message('book.form.yearPlaceholder', ['year' => BookRules::yearMax()]),
            );

        $form->addText('genre', 'book.form.genre')
            ->setNullable()
            ->addRule(Form::MaxLength, 'book.validation.genreTooLong', BookRules::GENRE_MAX_LENGTH)
            ->setHtmlAttribute('list', 'genre-options')
            ->setHtmlAttribute('autocomplete', 'off');

        $form->addText('isbn', 'book.form.isbn')
            ->setNullable()
            ->setHtmlAttribute('placeholder', 'book.form.isbnPlaceholder')
            ->addRule(Form::MaxLength, 'book.validation.isbnTooLong', BookRules::ISBN_MAX_LENGTH)
            ->setHtmlAttribute('autocomplete', 'off');

        $form->addRadioList('rating', 'book.form.rating', $this->ratingItems())
            ->setDefaultValue(self::NO_RATING);

        $form->addTextArea('annotation', 'book.form.annotation')
            ->setNullable()
            ->addRule(Form::MaxLength, 'book.validation.annotationTooLong', BookRules::ANNOTATION_MAX_LENGTH)
            ->setHtmlAttribute('rows', 7)
            ->setHtmlAttribute('data-counter', BookRules::ANNOTATION_MAX_LENGTH);

        $form->addSubmit('save', $book === null ? 'book.form.add' : 'book.form.save');

        if ($book === null) {
            $form->addSubmit('saveAndNew', 'book.form.addAndNext');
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
            $this->validateOnServer($form, $book?->id);
        };

        return $form;
    }

    private function validateOnServer(Form $form, ?int $bookId): void
    {
        if ($form->hasErrors()) {
            return;
        }

        $data = $form->getUntrustedValues(BookFormData::class)->toBookData();

        foreach (BookRules::validate($data) as $error) {
            $form->addError($error);
        }

        if ($form->hasErrors()) {
            return;
        }

        if ($this->books->findDuplicateId($data, $bookId) !== null) {
            $form->addError(new Message('book.form.duplicate', [
                'title' => $data->title,
                'author' => $data->author,
                'year' => $data->publishedYear,
            ]));
        }
    }

    /**
     * @return array<int, string|Message>
     */
    private function ratingItems(): array
    {
        $items = [self::NO_RATING => 'book.form.noRating'];

        for ($stars = BookRules::RATING_MIN; $stars <= BookRules::RATING_MAX; $stars++) {
            $items[$stars] = new Message('book.form.ratingOf', ['rating' => $stars, 'max' => BookRules::RATING_MAX]);
        }

        return $items;
    }
}
