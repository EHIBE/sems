<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

interface PasswordChangeAware
{
    public function mustChangePassword(): bool;
}
