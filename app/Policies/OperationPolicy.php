<?php

namespace App\Policies;

use App\Models\Operation;
use App\Models\User;

class OperationPolicy
{
    public function view(User $user, Operation $operation): bool
    {
        return $user->id === $operation->user_id && session('owner') === $operation->owner;
    }
}
