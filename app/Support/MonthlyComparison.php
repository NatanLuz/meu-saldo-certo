<?php

namespace App\Support;

use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\JoinClause;

final class MonthlyComparison
{
    public static function for(User $user, CarbonInterface $today): array
    {
        $currentStart = $today->toImmutable()->startOfMonth();
        $previousStart = $currentStart->subMonth();
        $days = min($today->day, $previousStart->daysInMonth);
        $currentEnd = $currentStart->addDays($days - 1);
        $previousEnd = $previousStart->addDays($days - 1);

        $currentRange = [$currentStart->toDateString(), $currentEnd->addDay()->toDateString()];
        $previousRange = [$previousStart->toDateString(), $previousEnd->addDay()->toDateString()];

        $rows = $user->transactions()->toBase()
            ->leftJoin('categories', function (JoinClause $join) use ($user): void {
                $join->on('transactions.category_id', '=', 'categories.id')
                    ->where(fn ($owners) => $owners->where('categories.user_id', $user->id)
                        ->orWhereNull('categories.user_id'));
            })
            ->where(function ($query) use ($currentRange, $previousRange): void {
                $query->where(fn ($range) => $range->where('transactions.date', '>=', $currentRange[0])
                    ->where('transactions.date', '<', $currentRange[1]))
                    ->orWhere(fn ($range) => $range->where('transactions.date', '>=', $previousRange[0])
                        ->where('transactions.date', '<', $previousRange[1]));
            })
            ->selectRaw('CASE WHEN transactions.date >= ? THEN 1 ELSE 0 END AS current_month', [$currentRange[0]])
            ->selectRaw('transactions.type, categories.name AS label, SUM(ROUND(transactions.amount * 100)) AS cents')
            ->groupBy('current_month', 'transactions.type', 'transactions.category_id', 'categories.name')
            ->get();

        $current = ['income' => 0, 'expense' => 0];
        $previous = $current;
        $categories = [];

        foreach ($rows as $row) {
            $isCurrent = (bool) $row->current_month;
            $cents = (int) $row->cents;

            if ($isCurrent) {
                $current[$row->type] += $cents;
            } else {
                $previous[$row->type] += $cents;
            }

            if ($row->type !== Transaction::TYPE_EXPENSE) {
                continue;
            }

            // Old entries can use separate category IDs for the same label.
            $label = trim($row->label ?? '') ?: 'Sem categoria';
            $key = mb_strtolower($label);
            $bucket = $categories[$key] ?? ['label' => $label, 'current' => 0, 'previous' => 0];
            // Pick a deterministic display label if historical entries differ in casing.
            $bucket['label'] = strcmp($label, $bucket['label']) < 0 ? $label : $bucket['label'];
            $bucket[$isCurrent ? 'current' : 'previous'] += $cents;
            $categories[$key] = $bucket;
        }

        $current['balance'] = $current['income'] - $current['expense'];
        $previous['balance'] = $previous['income'] - $previous['expense'];
        $increases = [];

        foreach ($categories as $bucket) {
            $delta = $bucket['current'] - $bucket['previous'];
            if ($delta > 0) {
                $increases[] = $bucket + ['delta' => $delta];
            }
        }
        usort($increases, fn (array $a, array $b): int => $b['delta'] <=> $a['delta'] ?: strcasecmp($a['label'], $b['label']));

        $topExpenses = array_filter($categories, fn (array $category): bool => $category['current'] > 0);
        usort($topExpenses, fn (array $a, array $b): int => $b['current'] <=> $a['current'] ?: strcasecmp($a['label'], $b['label']));

        return [
            'current' => $current,
            'previous' => $previous,
            'currentDates' => [$currentStart->format('d/m/Y'), $currentEnd->format('d/m/Y')],
            'previousDates' => [$previousStart->format('d/m/Y'), $previousEnd->format('d/m/Y')],
            'days' => $days,
            'increases' => array_slice($increases, 0, 3),
            'topExpenses' => array_slice($topExpenses, 0, 5),
            'balanceDelta' => $current['balance'] - $previous['balance'],
            'hasEntries' => $rows->isNotEmpty(),
        ];
    }
}
