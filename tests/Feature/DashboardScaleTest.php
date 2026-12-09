<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardScaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_history_stay_account_scoped_with_large_histories(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 15:00:00', 'UTC'));
        $account = User::factory()->create();
        $other = User::factory()->create();
        $this->seedHistory($account, 'Mercado da conta', '1.00');
        $this->seedHistory($other, 'Categoria particular', '999.99');

        foreach ([
            'all' => ['10000.00', 10000.0],
            'this_month' => ['15.00', 15.0],
        ] as $period => [$total, $chartTotal]) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            try {
                $response = $this->actingAs($account)->get(route('dashboard', ['period' => $period]));
                $queries = collect(DB::getQueryLog())->filter(fn (array $entry): bool => str_contains($entry['query'], 'transactions'));
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }

            $response->assertOk()
                ->assertViewHas('incomeTotal', '0.00')
                ->assertViewHas('expenseTotal', $total)
                ->assertViewHas('balance', -$chartTotal)
                ->assertViewHas('monthlyData', fn (array $series): bool => array_sum($series['expense']) === $chartTotal);
            $this->assertLessThanOrEqual(4, $queries->count(), 'Dashboard transaction queries must not grow with the history.');
        }

        $this->get(route('transactions.index', ['period' => 'all']))
            ->assertOk()
            ->assertSee('Mercado da conta')
            ->assertDontSee('Categoria particular');
    }

    private function seedHistory(User $user, string $name, string $amount): void
    {
        $category = Category::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => Transaction::TYPE_EXPENSE,
        ]);
        $date = CarbonImmutable::parse('2026-12-15');
        $rows = [];

        // Exactly one entry per day; keep insert batches below SQLite's parameter limit.
        for ($day = 0; $day < 10000; $day++) {
            $rows[] = [
                'user_id' => $user->id,
                'category_id' => $category->id,
                'type' => Transaction::TYPE_EXPENSE,
                'amount' => $amount,
                'date' => $date->subDays($day)->toDateString(),
            ];

            if (count($rows) === 100) {
                DB::table('transactions')->insert($rows);
                $rows = [];
            }
        }
    }
}
