<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

final class TransactionCategories
{
    /**
     * @return array<string, list<string>>
     */
    public function suggestions(User $user): array
    {
        $suggestions = [];
        foreach ([Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE] as $type) {
            $suggestions[$type] = $user->categories()
                ->where('type', $type)
                ->select('name')
                ->distinct()
                ->orderBy('name')
                ->limit(50)
                ->pluck('name')
                ->all();
        }

        return $suggestions;
    }

    /**
     * Call inside the transaction that saves the financial entry.
     */
    public function reuseOrCreate(User $user, string $type, string $name, ?int $currentId = null): Category
    {
        // Serialize category selection/creation for this account on MySQL and MariaDB.
        User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

        $matching = $user->categories()->where('type', $type)->where('name', $name);
        if ($currentId !== null) {
            $current = (clone $matching)->whereKey($currentId)->first();
            if ($current && $current->name === $name) {
                return $current;
            }
        }

        $categories = $matching->orderBy('id')->cursor();

        // Enforce the same exact-name match regardless of the database collation.
        $existing = $categories->first(fn (Category $category): bool => $category->name === $name);

        return $existing ?? $user->categories()->create(['name' => $name, 'type' => $type]);
    }
}
