<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Import;

use App\Model\Book\Import\BookImporter;
use App\Model\Book\Import\ImportException;
use App\Model\Book\Import\ImportPreview;
use App\Model\Book\Import\ImportPreviewStore;
use App\Model\Book\Import\ImportStatus;
use App\Presentation\Admin\AdminPresenter;
use Contributte\Translation\Wrappers\Message;
use Nette\Application\Attributes\Requires;
use Nette\Application\UI\Form;
use Nette\Http\FileUpload;

final class ImportPresenter extends AdminPresenter
{
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    public function __construct(
        private readonly BookImporter $importer,
        private readonly ImportPreviewStore $previews,
    ) {
        parent::__construct();
    }

    public function actionDefault(): void
    {
        $request = $this->getHttpRequest();

        $postDiscarded = $request->isMethod('POST')
            && (int) $request->getHeader('Content-Length') > 0
            && $request->getPost() === []
            && $request->getFiles() === [];

        if ($postDiscarded) {
            $message = new Message('import.error.tooBig', ['max' => $this->maxFileSizeMb()]);
            $this->flashMessage($message, self::FLASH_ERROR);
            $this->redirect('this');
        }
    }

    public function renderDefault(): void
    {
        $this->template->preview = $this->previews->load();
        $this->template->statuses = ImportStatus::cases();
        $this->template->maxFileSizeMb = $this->maxFileSizeMb();
    }

    #[Requires(methods: 'POST', sameOrigin: true)]
    public function handleUseSample(): void
    {
        $this->createPreview(fn (): ImportPreview => $this->importer->previewSample());
    }

    #[Requires(methods: 'POST', sameOrigin: true)]
    public function handleCancel(): void
    {
        $this->previews->discard();
        $this->redirect('this');
    }

    protected function createComponentUploadForm(): Form
    {
        $form = new Form();
        $form->addUpload('file', 'import.upload.file')
            ->setRequired('import.upload.fileRequired')
            ->addRule(
                Form::MaxFileSize,
                new Message('import.upload.fileTooBig', ['max' => $this->maxFileSizeMb()]),
                self::MAX_FILE_SIZE,
            )
            ->setHtmlAttribute('accept', '.json,application/json');
        $form->addSubmit('send', 'import.upload.submit');

        $form->onSuccess[] = function (Form $form): void {
            /** @var FileUpload $file */
            $file = $form->getValues('array')['file'];
            $fileName = basename($file->getUntrustedName());

            if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'json') {
                $form->addError('import.error.notJson');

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
        $form->addHidden('token', $this->previews->token());
        $form->addSubmit('import', 'import.preview.submit');

        $form->onSuccess[] = function (Form $form): void {
            $token = $this->previews->token();

            if ($token !== null && $form->getValues('array')['token'] !== $token) {
                $this->flashMessage('import.flash.otherTab', self::FLASH_INFO);
                $this->redirect('this');
            }

            $preview = $this->previews->load();

            if ($preview === null) {
                $this->flashMessage('import.flash.expired', self::FLASH_INFO);
                $this->redirect('this');
            }

            $imported = $this->importer->import($preview);
            $skipped = count($preview->rows) - $imported;
            $this->previews->discard();

            $this->flashMessage(
                new Message('import.flash.imported', $imported, ['file' => $preview->fileName]),
                self::FLASH_SUCCESS,
            );

            if ($skipped > 0) {
                $this->flashMessage(new Message('import.flash.skipped', $skipped), self::FLASH_INFO);
            }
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
                $form->addError($e->userMessage);

                return;
            }

            $this->flashMessage($e->userMessage, self::FLASH_ERROR);
            $this->redirect('this');
        }

        $this->previews->save($preview);
        $this->redirect('this');
    }

    private function maxFileSizeMb(): int
    {
        return intdiv(self::MAX_FILE_SIZE, 1024 * 1024);
    }
}
