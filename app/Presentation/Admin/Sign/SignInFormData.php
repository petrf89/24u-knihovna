<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Sign;

final class SignInFormData
{
    public string $username;

    public string $password;

    public bool $remember;
}
