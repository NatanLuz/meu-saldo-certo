<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;

final class MonthlyTransactionActivity
{
    public static function for(User $user, CarbonImmutable $month): array
    {
        $rows = $user->transactions()->toBase()
            ->where('date', '>=', $month->toDateString())
            ->where('date', '<', $month->addMonth()->toDateString())
            ->selectRaw('DATE(date) AS activity_date, type, COUNT(*) AS entry_count, SUM(ROUND(amount * 100)) AS cents')
            ->groupBy('activity_date', 'type')
            ->orderBy('activity_date')
            ->get();

        $days = [];
        $totals = ['income' => 0, 'expense' => 0];

        foreach ($rows as $row) {
            $days[$row->activity_date] ??= ['income' => 0, 'expense' => 0, 'count' => 0];
            $days[$row->activity_date][$row->type] = (int) $row->cents;
            $days[$row->activity_date]['count'] += (int) $row->entry_count;
            $totals[$row->type] += (int) $row->cents;
        }

        return ['days' => $days, 'totals' => $totals];
    }
}
