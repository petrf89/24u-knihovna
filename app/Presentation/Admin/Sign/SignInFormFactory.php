<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Sign;

use App\Model\User\LoginThrottle;
use Nette\Application\UI\Form;
use Nette\Http\IRequest;
use Nette\Security\AuthenticationException;
use Nette\Security\User;

final class SignInFormFactory
{
	private const SHORT_SESSION = '30 minutes';
	private const LONG_SESSION = '14 days';


	public function __construct(
		private readonly User $user,
		private readonly LoginThrottle $throttle,
		private readonly IRequest $request,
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
			$ip = $this->request->getRemoteAddress() ?? '';

			if ($this->throttle->isBlocked($ip)) {
				$form->addError('Příliš mnoho neúspěšných pokusů o přihlášení. Zkuste to prosím znovu za ' . LoginThrottle::WINDOW_MINUTES . ' minut.');

				return;
			}

			try {
				$this->user->setExpiration($data->remember ? self::LONG_SESSION : self::SHORT_SESSION);
				$this->user->login($data->username, $data->password);
			} catch (AuthenticationException $e) {
				$this->throttle->recordFailure($ip);
				$form->addError($e->getMessage());

				return;
			}

			$this->throttle->reset($ip);

			$onSuccess();
		};

		return $form;
	}
}
