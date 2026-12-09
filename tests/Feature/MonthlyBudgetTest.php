<?php

namespace Tests\Feature;

use App\Models\MonthlyBudget;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyBudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_create_or_remove_budgets(): void
    {
        $this->get(route('budgets.index'))->assertRedirect(route('login'));
        $this->post(route('budgets.store'))->assertRedirect(route('login'));
        $this->delete(route('budgets.destroy', 1))->assertRedirect(route('login'));
    }

    public function test_budget_totals_use_only_expenses_in_its_account_category_and_calendar_month(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2027-01-01 01:00:00', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->entry($user, 'Educação', '2026-12-01', '100.20');
        $this->entry($user, 'educação', '2026-12-31', '25.30');
        $this->entry($user, 'Educação', '2027-01-01', '500.00');
        $this->entry($user, 'Educação', '2026-11-30', '400.00');
        $this->entry($user, 'Educação', '2026-12-01', '999.00', Transaction::TYPE_INCOME);
        $this->entry($user, 'Academia', '2026-12-01', '55.30');
        $this->entry($other, 'Educação', '2026-12-01', '888.00');

        $month = ['month' => '2026-12'];
        $this->actingAs($user)->post(route('budgets.store'), $month + ['category_name' => 'Educação', 'limit' => '125,00'])
            ->assertRedirect(route('budgets.index', $month));
        $this->assertDatabaseHas('monthly_budgets', ['user_id' => $user->id, 'limit_cents' => 12500]);

        $this->get(route('budgets.index'))->assertOk()
            ->assertSeeText('R$ 125,50 de R$ 125,00')
            ->assertSeeText('Acima do limite em R$ 0,50.')
            ->assertSee('max="12500" value="12500"', false);

        $this->get(route('budgets.index', ['month' => '2027-01']))->assertOk()
            ->assertSeeText('Nenhum limite para este mês.');
    }

    public function test_saving_the_same_category_updates_only_that_month_and_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $data = ['month' => '2026-12', 'category_name' => 'Academia', 'limit' => '20.1'];
        $this->actingAs($other)->post(route('budgets.store'), $data + ['user_id' => $user->id])->assertRedirect();
        $otherBudget = $other->monthlyBudgets()->sole();

        $this->actingAs($user)->post(route('budgets.store'), $data)->assertRedirect();
        $this->post(route('budgets.store'), ['month' => '2026-11'] + $data)->assertRedirect();
        $this->post(route('budgets.store'), ['category_name' => ' academia ', 'limit' => '65,42'] + $data)->assertRedirect();

        $this->assertDatabaseCount('monthly_budgets', 3);
        $this->assertDatabaseHas('monthly_budgets', [
            'user_id' => $user->id, 'month_start' => '2026-12-01', 'limit_cents' => 6542,
        ]);
        $this->assertSame(2010, $otherBudget->fresh()->limit_cents);
        $this->get(route('budgets.index', ['month' => '2026-12', 'edit' => $otherBudget->id]))->assertNotFound();
        $this->delete(route('budgets.destroy', $otherBudget))->assertNotFound();

        $ownBudget = $user->monthlyBudgets()->where('month_start', '2026-12-01')->sole();
        $this->entry($user, 'Academia', '2026-12-01', '2.10');
        $this->delete(route('budgets.destroy', $ownBudget))->assertRedirect(route('budgets.index', ['month' => '2026-12']));
        $this->assertModelMissing($ownBudget);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id]);
    }

    public function test_budget_page_does_not_disclose_other_account_limits_or_category_suggestions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->entry($other, 'Categoria confidencial', '2026-12-01', '10.00');
        $this->actingAs($other)->post(route('budgets.store'), [
            'month' => '2026-12', 'category_name' => 'Limite confidencial', 'limit' => '1234,56',
        ])->assertRedirect();

        $this->actingAs($user)->get(route('budgets.index', ['month' => '2026-12']))->assertOk()
            ->assertDontSee('Categoria confidencial')->assertDontSeeText('Limite confidencial')
            ->assertDontSeeText('1.234,56');
    }

    public function test_budget_requires_a_real_month_and_a_positive_two_decimal_limit(): void
    {
        $this->actingAs(User::factory()->create());
        $payload = ['month' => '2026-12', 'category_name' => 'Academia', 'limit' => '1,00'];

        foreach (['0,00', '-0,01', '1.000,20', '1e2', '20,001', '10000000000'] as $invalid) {
            $this->postJson(route('budgets.store'), ['limit' => $invalid] + $payload)->assertUnprocessable()
                ->assertJsonValidationErrors('limit');
        }

        foreach (['2026-13', '2026-2', '9999-12'] as $invalid) {
            $this->get(route('budgets.index', ['month' => $invalid]))->assertUnprocessable();
            $this->postJson(route('budgets.store'), ['month' => $invalid] + $payload)->assertUnprocessable()
                ->assertJsonValidationErrors('month');
        }

        $this->assertDatabaseCount('monthly_budgets', 0);
        $this->post(route('budgets.store'), ['limit' => '0,01'] + $payload)->assertRedirect();
        $this->assertSame(1, MonthlyBudget::sole()->limit_cents);
    }

    private function entry(User $user, string $name, string $date, string $amount, string $type = Transaction::TYPE_EXPENSE): void
    {
        $category = $user->categories()->create(['name' => $name, 'type' => $type]);
        $user->transactions()->create(['type' => $type, 'amount' => $amount, 'date' => $date, 'category_id' => $category->id]);
    }
}
