<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseFocus;
use App\Http\Requests\TransactionPeriodRequest;
use App\Models\Transaction;
use App\Support\FinancialCalendar;
use App\Support\MonthlyBudgetUsage;
use App\Support\MonthlyComparison;
use App\Support\MonthlySpendingInsights;
use App\Support\TransactionPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TransactionPeriodRequest $request): View
    {
        $today = FinancialCalendar::today();
        $period = $request->period($today);
        $transactions = $request->user()->transactions();
        $baseQuery = $period->apply($transactions->getQuery());
        $totals = (clone $baseQuery)->toBase()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS income,
                 COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS expenses,
                 COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE -amount END), 0) AS balance',
                [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE, Transaction::TYPE_INCOME],
            )
            ->first();
        $monthlyExpenses = $request->user()->transactions()->getQuery();
        TransactionPeriod::preset(Transaction::PERIOD_THIS_MONTH, $today)->apply($monthlyExpenses);

        $comparison = $request->query('comparison') === 'monthly'
            ? MonthlyComparison::for($request->user(), $today)
            : null;

        return view('dashboard', [
            'budgetAlerts' => MonthlyBudgetUsage::alerts($request->user(), $today->toImmutable()->startOfMonth()),
            'budgetMonth' => $today->format('Y-m'),
            'incomeTotal' => number_format((float) $totals->income, 2, '.', ''),
            'expenseTotal' => number_format((float) $totals->expenses, 2, '.', ''),
            'balance' => round((float) $totals->balance, 2),
            'selectedPeriod' => $period->key,
            'periodOptions' => Transaction::periodOptions(),
            'customStartDate' => $period->key === Transaction::PERIOD_CUSTOM ? $period->start?->toDateString() : null,
            'customEndDate' => $period->key === Transaction::PERIOD_CUSTOM ? $period->end?->toDateString() : null,
            'monthlyComparison' => $comparison,
            'monthlySpendingInsights' => $comparison === null ? null : MonthlySpendingInsights::fromComparison($comparison),
            'monthlyData' => $this->series($baseQuery, $period),
            'expenseFocuses' => array_map(fn (ExpenseFocus $focus): array => [
                'focus' => $focus,
                'total' => $focus->filter(clone $monthlyExpenses)->sum('amount'),
            ], ExpenseFocus::cases()),
        ]);
    }

    private function series(Builder $query, TransactionPeriod $period): array
    {
        $byDay = $period->start && $period->end && $period->start->diffInDays($period->end) <= 92;
        $length = $byDay ? 10 : 7;
        $rows = (clone $query)->whereNotNull('date')->toBase()
            ->selectRaw("SUBSTR(date, 1, {$length}) AS period_key, type, SUM(amount) AS total")
            ->groupBy('period_key', 'type')
            ->orderBy('period_key')
            ->get();

        $keys = [];
        $values = [];

        if ($byDay) {
            $cursor = $period->start->copy();
            while ($cursor->lessThanOrEqualTo($period->end)) {
                $keys[] = $cursor->toDateString();
                $cursor->addDay();
            }
        } elseif ($period->key === Transaction::PERIOD_ALL) {
            $years = $rows->map(fn ($row) => substr($row->period_key, 0, 4))->unique();
            foreach ($years as $year) {
                for ($month = 1; $month <= 12; $month++) {
                    $keys[] = sprintf('%s-%02d', $year, $month);
                }
            }
        } else {
            $keys = $rows->pluck('period_key')->unique()->values()->all();
        }

        foreach ($rows as $row) {
            $values[$row->period_key][$row->type] = (float) $row->total;
        }

        return [
            'labels' => array_map(fn (string $key): string => $byDay
                ? substr($key, 8, 2).'/'.substr($key, 5, 2).'/'.substr($key, 0, 4)
                : substr($key, 5, 2).'/'.substr($key, 0, 4), $keys),
            'income' => array_map(fn (string $key): float => $values[$key][Transaction::TYPE_INCOME] ?? 0.0, $keys),
            'expense' => array_map(fn (string $key): float => $values[$key][Transaction::TYPE_EXPENSE] ?? 0.0, $keys),
        ];
    }
}
