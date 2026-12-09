<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonthlyBudgetAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerts_start_at_exactly_eighty_percent_and_distinguish_reaching_and_exceeding_the_limit(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00', 'America/Sao_Paulo'));
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->budget('Abaixo do aviso', '2026-12', '100,25');
        $this->entry($user, 'Abaixo do aviso', '2026-12-01', '80.19');
        $this->budget('Educação', '2026-12', '100,25');
        $this->entry($user, 'Educação', '2026-12-01', '35.10');
        $this->entry($user, 'educação', '2026-12-15', '45.10');
        $this->budget('Academia', '2026-12', '100');
        $this->entry($user, 'Academia', '2026-12-01', '100.00');
        $this->budget('Viagens', '2026-12', '50');
        $this->entry($user, 'Viagens', '2026-12-01', '50.01');

        $this->get(route('dashboard', ['period' => 'custom', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30']))
            ->assertOk()->assertSeeText('Avisos de orçamento')
            ->assertSeeTextInOrder([
                'Viagens', 'Acima do limite em R$ 0,01.', 'Academia', 'Limite atingido.',
                'Educação', 'R$ 80,20 de R$ 100,25', 'Próximo do limite. Restam R$ 20,05.',
            ])
            ->assertDontSeeText('Abaixo do aviso')
            ->assertSee(route('budgets.index', ['month' => '2026-12']));
    }

    public function test_alerts_use_the_local_month_and_exclude_income_and_other_accounts(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2027-01-01 02:59:59', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($other);
        $this->budget('Orçamento privado', '2026-12', '20,00');
        $this->entry($other, 'Orçamento privado', '2026-12-31', '100.00');
        $this->entry($other, 'Viagens', '2026-12-31', '999.99');

        $this->actingAs($user);
        $this->budget('Viagens', '2026-12', '50,00');
        $this->entry($user, 'Viagens', '2026-12-31', '40.00');
        $this->entry($user, 'Viagens', '2026-12-31', '100.00', Transaction::TYPE_INCOME);

        $this->get(route('dashboard'))->assertOk()
            ->assertSeeText('R$ 40,00 de R$ 50,00')
            ->assertDontSeeText('Orçamento privado')->assertDontSeeText('999,99');

        $this->travelTo(Carbon::parse('2027-01-01 03:00:00', 'UTC'));
        $this->get(route('dashboard'))->assertOk()->assertDontSeeText('Avisos de orçamento');
    }

    public function test_accounts_without_budgets_skip_the_budget_spending_query(): void
    {
        $user = User::factory()->create();
        DB::enableQueryLog();
        try {
            $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSeeText('Avisos de orçamento');
            $queries = collect(DB::getQueryLog())->pluck('query');
            $this->assertSame(1, $queries->filter(fn ($sql) => str_contains($sql, 'monthly_budgets'))->count());
            $this->assertFalse($queries->contains(fn ($sql) => str_contains($sql, 'SUM(ROUND')));
        } finally {
            DB::disableQueryLog();
        }
    }

    private function budget(string $category, string $month, string $limit): void
    {
        $this->post(route('budgets.store'), ['month' => $month, 'category_name' => $category, 'limit' => $limit])->assertRedirect();
    }

    private function entry(User $user, string $name, string $date, string $amount, string $type = Transaction::TYPE_EXPENSE): void
    {
        $category = $user->categories()->create(['name' => $name, 'type' => $type]);
        $user->transactions()->create(['type' => $type, 'amount' => $amount, 'date' => $date, 'category_id' => $category->id]);
    }
}
