<?php

namespace Tests\Fixtures;

use App\Contracts\MenuAccessChecker;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;

class VerifiedMenuAccessChecker implements MenuAccessChecker
{
    public function allowsMenu(Authenticatable $user): bool
    {
        return ! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail();
    }
}
