<?php

namespace App\Policies;

use App\Models\AnalysisRule;
use App\Models\User;

/**
 * Смотреть правила может любой пользователь, менять — только администратор.
 */
class AnalysisRulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, AnalysisRule $rule): bool
    {
        return $user->isAdmin();
    }
}
