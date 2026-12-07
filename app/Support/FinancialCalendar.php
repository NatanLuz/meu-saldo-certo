<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class FinancialCalendar
{
    public static function today(): Carbon
    {
        return today(config('app.calendar_timezone'));
    }
}
