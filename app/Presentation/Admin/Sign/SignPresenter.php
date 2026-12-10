<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Sign;

use App\Model\User\DemoCredentials;
use App\Presentation\BasePresenter;
use Nette\Application\Attributes\Persistent;
use Nette\Application\UI\Form;

final class SignPresenter extends BasePresenter
{
    #[Persistent]
    public string $backlink = '';

    public function __construct(
        private readonly SignInFormFactory $signInFormFactory,
        private readonly DemoCredentials $demoCredentials,
    ) {
        parent::__construct();
    }

    public function actionIn(): void
    {
        if ($this->getUser()->isLoggedIn()) {
            $this->redirect(':Admin:Book:default');
        }
    }

    public function renderIn(): void
    {
        $this->template->demoCredentials = $this->demoCredentials->visible ? $this->demoCredentials : null;
    }

    public function actionOut(): void
    {
        $this->getUser()->logout(true);
        $this->flashMessage('sign.flash.signedOut', self::FLASH_INFO);
        $this->redirect(':Front:Book:default');
    }

    protected function createComponentSignInForm(): Form
    {
        return $this->signInFormFactory->create(function (): void {
            $this->restoreRequest($this->backlink);
            $this->redirect(':Admin:Book:default');
        });
    }
}
