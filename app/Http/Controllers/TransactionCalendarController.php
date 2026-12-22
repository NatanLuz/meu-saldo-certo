<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\FinancialCalendar;
use App\Support\MonthlyTransactionActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class TransactionCalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', Transaction::class);

        $today = FinancialCalendar::today();
        $currentMonth = $today->format('Y-m');
        $month = $request->query->has('month') ? $request->query('month') : $currentMonth;

        if (! is_string($month) || ! preg_match('/\A[1-9][0-9]{3}-(?:0[1-9]|1[0-2])\z/', $month) || $month > '9998-12') {
            return response()->view('calendar.invalid-month', status: 422);
        }

        $start = CarbonImmutable::createFromFormat('!Y-m', $month, $today->timezone);
        $offset = $start->dayOfWeekIso - 1;
        $cells = array_fill(0, $offset, null);

        for ($day = 0; $day < $start->daysInMonth; $day++) {
            $cells[] = $start->addDays($day)->toDateString();
        }

        $cells = array_pad($cells, (int) ceil(count($cells) / 7) * 7, null);

        return response()->view('calendar.index', MonthlyTransactionActivity::for($request->user(), $start) + [
            'month' => $month,
            'dashboardRange' => [
                'period' => 'custom',
                'start_date' => $start->toDateString(),
                'end_date' => $start->endOfMonth()->toDateString(),
            ],
            'monthLabel' => $start->locale('pt_BR')->translatedFormat('F \d\e Y'),
            'today' => $today->toDateString(),
            'currentMonth' => $currentMonth,
            'previousMonth' => $month > '1000-01' ? $start->subMonth()->format('Y-m') : null,
            'nextMonth' => $month < '9998-12' ? $start->addMonth()->format('Y-m') : null,
            'weeks' => array_chunk($cells, 7),
        ]);
    }
}
