<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Import;

use App\Model\Book\Import\BookImporter;
use App\Model\Book\Import\ImportException;
use App\Model\Book\Import\ImportPreview;
use App\Model\Book\Import\ImportStatus;
use App\Presentation\Admin\AdminPresenter;
use Nette\Application\Attributes\Requires;
use Nette\Application\UI\Form;
use Nette\Http\FileUpload;
use Nette\Http\SessionSection;

/** Import of books from JSON: upload, preview with validation, confirmation. */
final class ImportPresenter extends AdminPresenter
{
	private const SESSION_SECTION = 'bookImport';
	private const MAX_FILE_SIZE = 5 * 1024 * 1024;


	public function __construct(
		private readonly BookImporter $importer,
	) {
		parent::__construct();
	}


	public function renderDefault(): void
	{
		$preview = $this->getPreview();
		$this->template->preview = $preview;
		$this->template->statuses = ImportStatus::cases();
		$this->template->maxFileSizeMb = self::MAX_FILE_SIZE / 1024 / 1024;
	}


	#[Requires(methods: 'POST', sameOrigin: true)]
	public function handleUseSample(): void
	{
		$this->createPreview(fn (): ImportPreview => $this->importer->previewSample());
	}


	#[Requires(methods: 'POST', sameOrigin: true)]
	public function handleCancel(): void
	{
		$this->session()->remove();
		$this->redirect('this');
	}


	protected function createComponentUploadForm(): Form
	{
		$form = new Form();
		$form->addUpload('file', 'Soubor JSON')
			->setRequired('Vyberte soubor s knihami.')
			->addRule($form::MaxFileSize, 'Soubor může mít nejvýše %d bajtů.', self::MAX_FILE_SIZE)
			->setHtmlAttribute('accept', '.json,application/json');
		$form->addSubmit('send', 'Načíst a zkontrolovat');

		$form->onSuccess[] = function (Form $form, array $values): void {
			$file = $values['file'];

			if (!$file instanceof FileUpload || !$file->isOk()) {
				$form->addError('Soubor se nepodařilo nahrát. Zkuste to prosím znovu.');

				return;
			}

			$fileName = basename($file->getUntrustedName());

			if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'json') {
				$form->addError('Nahrajte prosím soubor s příponou .json.');

				return;
			}

			$this->createPreview(
				fn (): ImportPreview => $this->importer->preview($file->getContents() ?? '', $fileName),
				$form,
			);
		};

		return $form;
	}


	protected function createComponentConfirmForm(): Form
	{
		$form = new Form();
		$form->addSubmit('import', 'Importovat');

		$form->onSuccess[] = function (): void {
			$preview = $this->getPreview();

			if ($preview === null) {
				$this->flashMessage('Náhled importu vypršel. Načtěte soubor prosím znovu.', self::FLASH_INFO);
				$this->redirect('this');
			}

			$imported = $this->importer->import($preview);
			$skipped = count($preview->rows) - $imported;
			$this->session()->remove();

			$message = "Importováno: {$imported}.";

			if ($skipped > 0) {
				$message .= " Přeskočeno: {$skipped} (duplicity nebo chyby).";
			}

			$this->flashMessage($message, self::FLASH_SUCCESS);
			$this->redirect(':Admin:Book:default');
		};

		return $form;
	}


	/**
	 * @param callable(): ImportPreview $factory
	 */
	private function createPreview(callable $factory, ?Form $form = null): void
	{
		try {
			$preview = $factory();
		} catch (ImportException $e) {
			if ($form !== null) {
				$form->addError($e->getMessage());

				return;
			}

			$this->flashMessage($e->getMessage(), self::FLASH_ERROR);
			$this->redirect('this');
		}

		$this->session()->set('preview', $preview);
		$this->redirect('this');
	}


	private function getPreview(): ?ImportPreview
	{
		$preview = $this->session()->get('preview');

		return $preview instanceof ImportPreview ? $preview : null;
	}


	private function session(): SessionSection
	{
		return $this->getSession(self::SESSION_SECTION);
	}
}
