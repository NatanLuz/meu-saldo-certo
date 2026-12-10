<?php

namespace App\Support;

use App\Enums\ExpenseFocus;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class TransactionHistory
{
    public static function query(
        User $user,
        TransactionPeriod $period,
        ?ExpenseFocus $focus,
        ?string $category = null,
        ?string $amount = null,
    ): Builder {
        $query = $period->apply($user->transactions()->getQuery());

        if ($focus) {
            $focus->filter($query);
        }

        if ($category !== null) {
            // Use the same Unicode case matching on SQLite, MySQL and MariaDB.
            $ids = Category::where(fn ($owners) => $owners->where('user_id', $user->id)->orWhereNull('user_id'))
                ->select('id', 'name')->cursor()
                ->filter(fn (Category $candidate): bool => mb_stripos($candidate->name, $category, 0, 'UTF-8') !== false)
                ->pluck('id')->all();

            $query->whereIntegerInRaw('category_id', $ids);
        }

        if ($amount !== null) {
            $query->where('amount', $amount);
        }

        return $query->latest('date')->latest('id');
    }
}
