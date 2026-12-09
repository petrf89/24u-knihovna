<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Sign;

use Nette\Application\UI\Form;
use Nette\Security\AuthenticationException;
use Nette\Security\User;

final class SignInFormFactory
{
	private const SHORT_SESSION = '30 minutes';
	private const LONG_SESSION = '14 days';


	public function __construct(
		private readonly User $user,
	) {
	}


	/**
	 * @param callable(): void $onSuccess
	 */
	public function create(callable $onSuccess): Form
	{
		$form = new Form();
		$form->addText('username', 'Uživatelské jméno')
			->setRequired('Vyplňte uživatelské jméno.')
			->setHtmlAttribute('autocomplete', 'username')
			->setHtmlAttribute('autocapitalize', 'none')
			->setHtmlAttribute('spellcheck', 'false');
		$form->addPassword('password', 'Heslo')
			->setRequired('Vyplňte heslo.')
			->setHtmlAttribute('autocomplete', 'current-password');
		$form->addCheckbox('remember', 'Zůstat přihlášen 14 dní');
		$form->addSubmit('send', 'Přihlásit se');

		$form->onSuccess[] = function (Form $form, SignInFormData $data) use ($onSuccess): void {
			try {
				$this->user->setExpiration($data->remember ? self::LONG_SESSION : self::SHORT_SESSION);
				$this->user->login($data->username, $data->password);
			} catch (AuthenticationException $e) {
				$form->addError($e->getMessage());

				return;
			}

			$onSuccess();
		};

		return $form;
	}
}
