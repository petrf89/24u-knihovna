<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Book;

use App\Model\Book\Book;
use App\Model\Book\BookRepository;
use App\Presentation\Accessory\BookGrid\BookGridPresenter;
use App\Presentation\Admin\AdminPresenter;
use Contributte\Translation\Wrappers\Message;
use Nette\Application\Attributes\Requires;
use Nette\Application\UI\Form;
use Nette\Forms\Controls\SubmitButton;

final class BookPresenter extends AdminPresenter
{
    use BookGridPresenter;

    private ?Book $book = null;

    public function __construct(
        private readonly BookRepository $books,
        private readonly BookFormFactory $bookFormFactory,
    ) {
        parent::__construct();
    }

    public function renderAdd(): void
    {
        $this->prepareSuggestions();
    }

    public function actionEdit(int $id): void
    {
        $this->book = $this->books->find($id);

        if ($this->book === null) {
            $this->error('Book not found.');
        }
    }

    public function renderEdit(): void
    {
        $this->template->book = $this->book;
        $this->prepareSuggestions();
    }

    #[Requires(methods: 'POST', sameOrigin: true)]
    public function handleDelete(int $id): void
    {
        $book = $this->books->find($id);

        if ($book === null) {
            $this->flashMessage('book.flash.notFound', self::FLASH_INFO);
            $this->redirect('default');
        }

        $this->books->delete($id);
        $this->flashMessage(new Message('book.flash.deleted', ['title' => $book->title]), self::FLASH_SUCCESS);
        $this->redirect('default');
    }

    protected function createComponentBookForm(): Form
    {
        $form = $this->bookFormFactory->create($this->book);
        $form->onSuccess[] = $this->bookFormSucceeded(...);

        return $form;
    }

    private function bookFormSucceeded(Form $form): void
    {
        $data = $form->getValues(BookFormData::class)->toBookData();

        if ($this->book !== null) {
            $this->books->update($this->book->id, $data);
            $this->flashBookSaved('book.flash.updated', $data->title, $this->book->id);
            $this->redirect('default');
        }

        $id = $this->books->insert($data);
        $this->flashBookSaved('book.flash.added', $data->title, $id);

        /** @var SubmitButton $saveAndNew */
        $saveAndNew = $form['saveAndNew'];
        $this->redirect($saveAndNew->isSubmittedBy() ? 'add' : 'default');
    }

    private function flashBookSaved(string $message, string $title, int $id): void
    {
        $flash = $this->flashMessage(new Message($message, ['title' => $title]), self::FLASH_SUCCESS);
        $flash->linkLabel = $this->translator->translate('book.flash.showInCatalog');
        $flash->linkUrl = $this->link(':Front:Book:detail', $id);
    }

    private function prepareSuggestions(): void
    {
        $this->template->authorSuggestions = $this->books->distinctValues('author');
        $this->template->genreSuggestions = $this->books->distinctValues('genre');
    }
}
