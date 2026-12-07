<?php

namespace App\Support;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class TransactionPeriod
{
    private function __construct(
        public readonly string $key,
        public readonly ?Carbon $start,
        public readonly ?Carbon $end,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $value = $request->query('period');
        $key = Transaction::normalizePeriod(is_string($value) ? $value : null);

        if ($key === Transaction::PERIOD_CUSTOM) {
            $start = self::parseDate($request->query('start_date'));
            $end = self::parseDate($request->query('end_date'));

            if ($start && $end && $start->greaterThan($end)) {
                [$start, $end] = [$end, $start];
            }

            return new self($key, $start, $end);
        }

        return self::preset($key);
    }

    public static function preset(string $key): self
    {
        $today = today();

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

    private static function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $parts)
            || (int) $parts[1] < 1000 || (int) $parts[1] > 9998
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return Carbon::createFromFormat('!Y-m-d', $value);
    }
}
