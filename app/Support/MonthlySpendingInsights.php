<?php

namespace App\Support;

final class MonthlySpendingInsights
{
    /**
     * Summarize the already scoped, equivalent date windows; no additional data access.
     *
     * @param  array{current: array{expense: int}, previous: array{expense: int}, topExpenses: list<array{label: string, current: int}>}  $comparison
     * @return array{current: int, delta: int, changePercent: ?float, topCategory: ?array{label: string, amount: int, sharePercent: float}}
     */
    public static function fromComparison(array $comparison): array
    {
        $current = $comparison['current']['expense'];
        $previous = $comparison['previous']['expense'];
        $delta = $current - $previous;
        $largest = $comparison['topExpenses'][0] ?? null;

        return [
            'current' => $current,
            'delta' => $delta,
            'changePercent' => $previous > 0 ? abs($delta) / $previous * 100 : null,
            'topCategory' => $largest !== null && $current > 0 ? [
                'label' => $largest['label'],
                'amount' => $largest['current'],
                'sharePercent' => $largest['current'] / $current * 100,
            ] : null,
        ];
    }
}
