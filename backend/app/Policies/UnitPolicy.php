<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

/**
 * 単元を見たり変えたりできるのは、その単元を作った教員だけ。
 */
final class UnitPolicy
{
    public function view(User $user, Unit $unit): bool
    {
        return $unit->user_id === $user->id;
    }

    public function update(User $user, Unit $unit): bool
    {
        return $unit->user_id === $user->id;
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $unit->user_id === $user->id;
    }
}
