<?php

namespace App\Policies;

use App\Models\Tree;
use App\Models\User;

class TreePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Tree $tree): bool
    {
        return $user->id === $tree->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Tree $tree): bool
    {
        return $user->id === $tree->user_id;
    }

    public function delete(User $user, Tree $tree): bool
    {
        return $user->id === $tree->user_id;
    }

    public function restore(User $user, Tree $tree): bool
    {
        return false;
    }

    public function forceDelete(User $user, Tree $tree): bool
    {
        return false;
    }

    public function care(User $user, Tree $tree): bool
    {
        return $user->id === $tree->user_id;
    }

    public function harvest(User $user, Tree $tree): bool
    {
        return $user->id === $tree->user_id;
    }
}
