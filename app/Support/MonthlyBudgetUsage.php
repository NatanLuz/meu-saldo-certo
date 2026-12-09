<?php

namespace App\Support;

use App\Models\MonthlyBudget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;

final class MonthlyBudgetUsage
{
    /**
     * @return list<array{category: string, limit: int, spent: int, status: 'near'|'reached'|'over'}>
     */
    public static function alerts(User $user, CarbonImmutable $start): array
    {
        $budgets = $user->monthlyBudgets()->where('month_start', $start->toDateString())
            ->orderBy('id')->get(['category_key', 'category_name', 'limit_cents']);

        if ($budgets->isEmpty()) {
            return [];
        }

        $spending = self::spendingByCategory($user, $start);
        $alerts = [];

        foreach ($budgets as $budget) {
            $limit = $budget->limit_cents;
            $spent = $spending[$budget->category_key] ?? 0;

            // Compare whole cents to the ceiling of 80% so rounding never triggers an alert early.
            if ($limit <= 0 || $spent < intdiv($limit * 4 + 4, 5)) {
                continue;
            }

            $alerts[] = [
                'category' => $budget->category_name,
                'limit' => $limit,
                'spent' => $spent,
                'status' => match (true) {
                    $spent > $limit => 'over',
                    $spent === $limit => 'reached',
                    default => 'near',
                },
            ];
        }

        usort($alerts, fn (array $a, array $b): int => ($b['spent'] / $b['limit']) <=> ($a['spent'] / $a['limit']));

        return $alerts;
    }

    /** @return array<string, int> */
    public static function spendingByCategory(User $user, CarbonImmutable $start): array
    {
        $rows = $user->transactions()->toBase()
            ->join('categories', function (JoinClause $join) use ($user): void {
                $join->on('transactions.category_id', '=', 'categories.id')
                    ->where(fn ($owners) => $owners->where('categories.user_id', $user->id)
                        ->orWhereNull('categories.user_id'));
            })
            ->where('transactions.type', Transaction::TYPE_EXPENSE)
            ->where('transactions.date', '>=', $start->toDateString())
            ->where('transactions.date', '<', $start->addMonth()->toDateString())
            ->selectRaw('categories.name, SUM(ROUND(transactions.amount * 100)) AS cents')
            ->groupBy('transactions.category_id', 'categories.name')->get();

        $spent = [];

        foreach ($rows as $row) {
            // Separate historical category IDs can refer to the same expense name.
            $key = MonthlyBudget::categoryKey($row->name);
            $spent[$key] = ($spent[$key] ?? 0) + (int) $row->cents;
        }

        return $spent;
    }
}
