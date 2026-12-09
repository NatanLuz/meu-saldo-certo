<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionPeriodRequest;
use App\Models\Transaction;
use App\Support\FinancialCalendar;
use App\Support\MonthlyComparison;
use Illuminate\Http\Response;

final class MonthlyReportController extends Controller
{
    public function __invoke(TransactionPeriodRequest $request): Response
    {
        $today = FinancialCalendar::today();
        $period = $request->period($today);
        $filters = ['period' => $period->key, 'comparison' => 'monthly'];

        if ($period->key === Transaction::PERIOD_CUSTOM) {
            $filters += [
                'start_date' => $period->start?->toDateString(),
                'end_date' => $period->end?->toDateString(),
            ];
        }

        return response()->view('reports.monthly', [
            'report' => MonthlyComparison::for($request->user(), $today),
            'dashboardUrl' => route('dashboard', $filters).'#comparativo-mensal',
        ])->header('Cache-Control', 'private, no-store');
    }
}
