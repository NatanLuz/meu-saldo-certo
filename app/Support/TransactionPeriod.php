<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class TransactionPeriod
{
    private function __construct(
        public readonly string $key,
        public readonly ?Carbon $start,
        public readonly ?Carbon $end,
    ) {}

    public static function custom(?string $startDate, ?string $endDate): self
    {
        // Validated date-only inputs are labels, not instants to convert between timezones.
        $start = $startDate === null ? null : Carbon::createFromFormat('!Y-m-d', $startDate, 'UTC');
        $end = $endDate === null ? null : Carbon::createFromFormat('!Y-m-d', $endDate, 'UTC');

        if ($start && $end && $start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        return new self(Transaction::PERIOD_CUSTOM, $start, $end);
    }

    public static function preset(string $key, ?Carbon $today = null): self
    {
        $today ??= FinancialCalendar::today();

        return match ($key) {
            Transaction::PERIOD_7_DAYS => new self($key, $today->copy()->subDays(6), $today),
            Transaction::PERIOD_30_DAYS => new self($key, $today->copy()->subDays(29), $today),
            Transaction::PERIOD_THIS_MONTH => new self($key, $today->copy()->startOfMonth(), $today->copy()->endOfMonth()),
            default => new self($key, null, null),
        };
    }

    public function apply(Builder $query): Builder
    {
        if ($this->start) {
            $query->where('date', '>=', $this->start->toDateString());
        }

        if ($this->end) {
            $query->where('date', '<', $this->end->copy()->addDay()->toDateString());
        }

        return $query;
    }
}
