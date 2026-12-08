<?php

namespace App\Support;

use App\Enums\ExpenseFocus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class TransactionHistory
{
    public static function query(User $user, TransactionPeriod $period, ?ExpenseFocus $focus): Builder
    {
        $query = $period->apply($user->transactions()->getQuery());

        if ($focus) {
            $focus->filter($query);
        }

        return $query->latest('date')->latest('id');
    }
}
