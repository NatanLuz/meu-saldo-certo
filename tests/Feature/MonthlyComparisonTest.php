<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_comparison_groups_legacy_categories_and_uses_only_the_accounts_equal_windows(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2026-12-08 15:00:00', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->entry($user, 'Mercado', '2026-12-01', '0.10');
        $this->entry($user, 'mercado', '2026-12-08', '20.20');
        $this->entry($user, 'Mercado', '2026-11-08', '10.30');
        $this->entry($user, 'Educação', '2026-12-08', '3.50');
        $this->entry($user, 'Lazer', '2026-11-01', '5.20');
        $this->entry($user, 'Salário', '2026-12-02', '100.05', Transaction::TYPE_INCOME);
        $this->entry($user, 'Salário', '2026-11-02', '80.10', Transaction::TYPE_INCOME);
        $this->entry($user, 'Fora da janela', '2026-12-09', '777.00');
        $this->entry($user, 'Fora da janela', '2026-11-09', '888.00');
        $this->entry($other, 'Outra conta', '2026-12-02', '999.00');

        $filter = ['period' => 'custom', 'start_date' => '2026-12-02', 'end_date' => '2026-12-02'];
        $this->actingAs($user)->get(route('dashboard', $filter))
            ->assertOk()->assertViewHas('monthlyComparison', fn ($report): bool => $report === null)
            ->assertSee(route('dashboard', $filter + ['comparison' => 'monthly']).'#comparativo-mensal');

        $response = $this->get(route('dashboard', $filter + ['comparison' => 'monthly']));
        $response->assertOk()->assertViewHas('incomeTotal', '100.05')
            ->assertViewHas('expenseTotal', '0.00')
            ->assertSeeText('De 1 até o dia 8 de cada mês.')
            ->assertSeeText('01/12/2026 a 08/12/2026')
            ->assertSeeText('01/11/2026 a 08/11/2026')
            ->assertSeeText('Educação')->assertDontSeeText('Outra conta');

        $data = $response->viewData('monthlyComparison');
        $this->assertSame(['income' => 10005, 'expense' => 2380, 'balance' => 7625], $data['current']);
        $this->assertSame(1165, $data['balanceDelta']);
        $this->assertSame(['income' => 8010, 'expense' => 1550, 'balance' => 6460], $data['previous']);
        $this->assertSame([
            ['label' => 'Mercado', 'current' => 2030, 'previous' => 1030, 'delta' => 1000],
            ['label' => 'Educação', 'current' => 350, 'previous' => 0, 'delta' => 350],
        ], $data['increases']);
    }

    public function test_shorter_previous_month_bounds_both_windows_including_leap_day(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2028-03-31 15:00:00', 'UTC'));
        $user = User::factory()->create();

        $this->entry($user, 'Mercado', '2028-02-29', '10.00');
        $this->entry($user, 'Mercado', '2028-03-29', '12.00');
        $this->entry($user, 'Mercado', '2028-03-30', '70.00');
        $this->entry($user, 'Mercado', '2028-03-31', '80.00');

        $response = $this->actingAs($user)->get(route('dashboard', ['comparison' => 'monthly']))->assertOk()
            ->assertSeeText('01/03/2028 a 29/03/2028')->assertSeeText('01/02/2028 a 29/02/2028');
        $data = $response->viewData('monthlyComparison');
        $this->assertSame(1200, $data['current']['expense']);
        $this->assertSame(1000, $data['previous']['expense']);
    }

    public function test_report_uses_the_local_day_and_rolls_over_to_the_previous_year(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $user = User::factory()->create();
        $this->entry($user, 'Mercado', '2026-12-01', '10.00');
        $this->entry($user, 'Mercado', '2027-01-01', '25.00');

        $url = route('dashboard', ['comparison' => 'monthly']);
        $this->travelTo(Carbon::parse('2027-01-01 01:59:59', 'UTC'));
        $this->actingAs($user)->get($url)->assertOk()
            ->assertSeeText('01/12/2026 a 30/12/2026')
            ->assertSeeText('01/11/2026 a 30/11/2026');

        $this->travelTo(Carbon::parse('2027-01-01 03:00:00', 'UTC'));
        $response = $this->get($url)->assertOk()
            ->assertSeeText('01/01/2027 a 01/01/2027')
            ->assertSeeText('01/12/2026 a 01/12/2026');
        $this->assertSame(1500, $response->viewData('monthlyComparison')['increases'][0]['delta']);
    }

    public function test_empty_comparison_has_an_explicit_message(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard', ['comparison' => 'monthly']))
            ->assertOk()->assertSeeText('Nenhum lançamento nos dois períodos comparados.');
    }

    private function entry(User $user, string $label, string $date, string $amount, string $type = Transaction::TYPE_EXPENSE): void
    {
        $category = $user->categories()->create(['name' => $label, 'type' => $type]);
        $user->transactions()->create(['type' => $type, 'amount' => $amount, 'category_id' => $category->id, 'date' => $date]);
    }
}
