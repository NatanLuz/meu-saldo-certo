<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_route_checks_database_and_hides_internal_errors(): void
    {
        $this->getJson('/healthz')->assertOk()->assertExactJson(['status' => 'ok']);

        DB::shouldReceive('select')->once()->with('SELECT 1')
            ->andThrow(new PDOException('private database details'));

        $this->getJson('/healthz')->assertStatus(503)->assertExactJson(['status' => 'unavailable']);
    }

    public function test_custom_dates_filter_before_pagination_and_include_both_endpoints(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        for ($day = 10; $day <= 22; $day++) {
            $this->record(sprintf('2026-03-%02d', $day));
        }

        $this->record('2026-02-01');
        $this->record('2026-02-02');

        $filters = ['period' => 'custom', 'start_date' => '2026-02-02', 'end_date' => '2026-02-01'];
        $this->get(route('transactions.index', $filters))
            ->assertOk()
            ->assertViewHas('customStartDate', '2026-02-01')
            ->assertViewHas('customEndDate', '2026-02-02')
            ->assertViewHas('transactions', fn ($result) => $result->total() === 2
                && $result->getCollection()->map(fn ($item) => $item->date->toDateString())->all()
                    === ['2026-02-02', '2026-02-01']);

        $this->get(route('dashboard', $filters))
            ->assertOk()
            ->assertViewHas('expenseTotal', '20.00')
            ->assertViewHas('monthlyData', [
                'labels' => ['01/02/2026', '02/02/2026'],
                'income' => [0.0, 0.0],
                'expense' => [10.0, 10.0],
            ]);
    }

    public function test_chart_separates_the_same_month_from_different_years(): void
    {
        $this->actingAs(User::factory()->create());
        $this->record('2025-01-15', '15.00');
        $this->record('2026-01-15', '42.00');

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('expenseTotal', '57.00')
            ->assertViewHas('monthlyData', function ($chart): bool {
                $totals = array_combine($chart['labels'], $chart['expense']);

                return $totals['01/2025'] === 15.0 && $totals['01/2026'] === 42.0;
            });
    }

    public function test_last_seven_days_includes_today_and_excludes_future_transactions(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 10)->setTime(16, 0));
        $this->actingAs(User::factory()->create());
        foreach (['2026-03-03', '2026-03-04', '2026-03-10', '2026-03-11'] as $date) {
            $this->record($date);
        }

        $this->get(route('dashboard', ['period' => '7days']))->assertOk()
            ->assertViewHas('expenseTotal', '20.00')
            ->assertViewHas('monthlyData', fn (array $chart) => count($chart['labels']) === 7
                && array_sum($chart['expense']) === 20.0);
        $this->get(route('transactions.index', ['period' => '7days']))->assertOk()
            ->assertViewHas('transactions', fn ($result) => $result->total() === 2);
    }

    public function test_values_that_do_not_fit_the_database_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['10.999', '10000000000.00', '0.001'] as $amount) {
            $this->post(route('transactions.store'), $this->data('2026-02-01', $amount))
                ->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_deleting_account_with_expenses_removes_only_its_own_data(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other);
        $this->record('2026-02-01');

        $this->actingAs($user);
        $this->record('2026-02-01');
        $this->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('transactions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('categories', ['user_id' => $user->id]);
        $this->assertDatabaseHas('transactions', ['user_id' => $other->id]);
        $this->assertDatabaseHas('categories', ['user_id' => $other->id]);
    }

    private function record(string $date, string $amount = '10.00'): void
    {
        $this->post(route('transactions.store'), $this->data($date, $amount))
            ->assertRedirect(route('transactions.index'));
    }

    private function data(string $date, string $amount): array
    {
        return [
            'date' => $date,
            'amount' => $amount,
            'type' => Transaction::TYPE_EXPENSE,
            'category_name' => 'Viagens',
        ];
    }
}
