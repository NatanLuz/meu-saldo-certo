<?php

namespace Tests\Feature;

use App\Enums\ExpenseFocus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FinancialCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_month_changes_at_local_midnight_and_transactions_keep_their_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-01-01 02:59:59', 'UTC'));
        $this->actingAs(User::factory()->create());
        $this->expense('2025-12-31', '12.34');
        $this->expense('2026-01-01', '56.78');
        $this->assertSame('UTC', config('app.timezone'));

        $this->assertMonthlyViews('2025-12-31', '12.34');
        foreach (['7days', '30days'] as $period) {
            $this->get(route('dashboard', ['period' => $period]))->assertOk()
                ->assertViewHas('expenseTotal', '12.34');
        }

        $this->travel(1)->second();
        $this->assertMonthlyViews('2026-01-01', '56.78');
        $expenses = Transaction::query()->orderBy('id')->get();
        $this->assertSame(['2025-12-31', '2026-01-01'], $expenses->map(fn (Transaction $expense) => $expense->date->toDateString())->all());
        $this->assertSame('2026-01-01 02:59:59', $expenses->first()->created_at->toDateTimeString());
    }

    public function test_calendar_timezone_can_be_configured_independently_of_utc(): void
    {
        config(['app.calendar_timezone' => 'America/Manaus']);
        $this->travelTo(Carbon::parse('2026-01-01 03:30:00', 'UTC'));
        $this->actingAs(User::factory()->create());

        $this->get(route('transactions.index'))->assertOk()->assertViewHas('today', '2025-12-31');
        $this->assertSame('UTC', date_default_timezone_get());
    }

    #[DataProvider('invalidDates')]
    public function test_invalid_custom_dates_never_show_financial_results(mixed $invalidDate): void
    {
        $this->actingAs(User::factory()->create());
        $this->expense('2026-01-01', '12.34');

        foreach (['dashboard', 'transactions.index'] as $route) {
            $url = route($route, [
                'period' => 'custom',
                'start_date' => $invalidDate,
                'end_date' => '2026-02-28',
                'focus' => 'viagens',
            ]);

            $response = $this->get($url)->assertUnprocessable()
                ->assertViewIs('transactions.invalid-period')
                ->assertSee('Informe uma data inicial válida.')
                ->assertSee('aria-describedby="start_date-error"', false)
                ->assertSee('value="2026-02-28"', false)
                ->assertDontSee('12,34');

            if ($route === 'transactions.index') {
                $response->assertSee('name="focus" value="viagens"', false);
            }

            $this->getJson($url)->assertUnprocessable()->assertJsonValidationErrors('start_date');
        }
    }

    public static function invalidDates(): array
    {
        return [
            'non-leap February' => ['2026-02-29'],
            'ambiguous format' => ['31/01/2026'],
            'array' => [['2026-01-01']],
            'below storage range' => ['0999-12-31'],
            'above filter range' => ['9999-01-01'],
        ];
    }

    public function test_custom_filter_keeps_valid_leap_day_and_accepts_an_open_boundary(): void
    {
        $this->actingAs(User::factory()->create());
        $this->expense('2024-02-28', '12.34');
        $this->expense('2024-02-29', '56.78');

        $filters = ['period' => 'custom', 'start_date' => '', 'end_date' => '2024-02-29'];
        $this->get(route('dashboard', $filters))->assertOk()->assertViewHas('expenseTotal', '69.12');

        $filters = ['period' => 'custom', 'start_date' => '2024-02-29'];
        $this->get(route('transactions.index', $filters))->assertOk()
            ->assertViewHas('transactions', fn ($results) => $results->total() === 1);
    }

    private function assertMonthlyViews(string $date, string $amount): void
    {
        $filters = ['period' => Transaction::PERIOD_THIS_MONTH];

        $this->get(route('dashboard', $filters))->assertOk()
            ->assertViewHas('expenseTotal', $amount)
            ->assertViewHas('expenseFocuses', fn (array $cards) => collect($cards)->contains(
                fn (array $card) => $card['focus'] === ExpenseFocus::Travel
                    && number_format((float) $card['total'], 2, '.', '') === $amount,
            ));
        $this->get(route('transactions.index', $filters))->assertOk()
            ->assertViewHas('today', $date)
            ->assertSee('value="'.$date.'"', false)
            ->assertViewHas('transactions', fn ($results) => $results->total() === 1
                && $results->first()->date->toDateString() === $date);
    }

    private function expense(string $date, string $amount): void
    {
        $this->post(route('transactions.store'), [
            'date' => $date,
            'amount' => $amount,
            'type' => Transaction::TYPE_EXPENSE,
            'category_name' => 'Viagens',
        ])->assertRedirect(route('transactions.index'));
    }
}
