<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_report_requires_authentication(): void
    {
        $this->get(route('reports.monthly'))->assertRedirect(route('login'));
    }

    public function test_the_report_matches_the_comparison_and_does_not_include_other_accounts_or_later_dates(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2026-12-09 01:30:00', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->entry($user, 'Salário', '2026-12-01', '1480.25', Transaction::TYPE_INCOME);
        $this->entry($user, 'Educação', '2026-12-08', '200.10');
        $this->entry($user, 'educação', '2026-12-03', '0.20');
        $this->entry($user, 'Alimentação', '2026-12-08', '100.60');
        $this->entry($user, 'Educação', '2026-11-08', '150.35');
        $this->entry($user, 'Lançamento futuro', '2026-12-09', '777.77');
        $this->entry($other, 'Dado de outra conta', '2026-12-01', '999.99');

        $filters = ['period' => 'custom', 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'];
        $url = route('reports.monthly', $filters);
        $dashboard = $this->actingAs($user)->get(route('dashboard', $filters + ['comparison' => 'monthly']))
            ->assertOk()->assertSee($url);

        $report = $this->get($url)->assertOk()
            ->assertSeeText('01/12/2026 a 08/12/2026')
            ->assertSeeText('01/11/2026 a 08/11/2026')
            ->assertSeeText('1.480,25')->assertSeeText('1.179,35')
            ->assertSeeTextInOrder(['Educação', '200,30', '150,35', 'Alimentação', '100,60'])
            ->assertDontSeeText('Lançamento futuro')->assertDontSeeText('777,77')
            ->assertDontSeeText('Dado de outra conta')->assertDontSeeText('999,99')
            ->assertSee(route('dashboard', [
                'period' => 'custom', 'comparison' => 'monthly',
                'start_date' => '2026-12-01', 'end_date' => '2026-12-01',
            ]).'#comparativo-mensal');

        $this->assertSame($dashboard->viewData('monthlyComparison'), $report->viewData('report'));
        $this->assertStringContainsString('no-store', $report->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $report->headers->get('Cache-Control'));
    }

    public function test_the_empty_report_is_explicit(): void
    {
        $this->actingAs(User::factory()->create())->get(route('reports.monthly'))->assertOk()
            ->assertSeeText('Nenhum lançamento nos dois períodos comparados.')
            ->assertDontSeeText('Categorias com mais gastos neste período');
    }

    public function test_an_income_only_report_explains_the_absence_of_expenses(): void
    {
        $user = User::factory()->create();
        $today = now(config('app.calendar_timezone'))->startOfMonth()->toDateString();
        $this->entry($user, 'Salário', $today, '12.34', Transaction::TYPE_INCOME);

        $this->actingAs($user)->get(route('reports.monthly'))->assertOk()
            ->assertSeeText('12,34')->assertSeeText('Nenhuma despesa no período deste mês.');
    }

    public function test_the_report_lists_only_the_five_largest_current_expense_categories(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 15:00:00', 'UTC'));
        $user = User::factory()->create();

        foreach (range(1, 6) as $number) {
            $this->entry($user, 'Grupo '.$number, '2026-12-01', $number.'.00');
        }

        $this->entry($user, 'Somente no mês anterior', '2026-11-01', '500.50');

        $this->actingAs($user)->get(route('reports.monthly'))->assertOk()
            ->assertSeeTextInOrder(['Grupo 6', 'Grupo 5', 'Grupo 4', 'Grupo 3', 'Grupo 2'])
            ->assertDontSeeText('Grupo 1')->assertDontSeeText('Somente no mês anterior');
    }

    public function test_leap_month_totals_match_the_chart_calendar_and_printable_report(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2028-03-01 02:30:00', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->entry($user, 'Receita teste', '2028-02-01', '50.10', Transaction::TYPE_INCOME);
        $this->entry($user, 'Educação', '2028-02-29', '20.05');
        $this->entry($user, 'Mês anterior', '2028-01-30', '111.11');
        $this->entry($user, 'Próximo mês', '2028-03-01', '222.22');
        $this->entry($other, 'Outra conta', '2028-02-29', '333.33');

        $filters = ['period' => 'custom', 'start_date' => '2028-02-01', 'end_date' => '2028-02-29'];
        $dashboard = $this->actingAs($user)->get(route('dashboard', $filters))->assertOk();
        $chart = $dashboard->viewData('monthlyData');
        $this->assertCount(29, $chart['labels']);
        $this->assertSame('01/02/2028', $chart['labels'][0]);
        $this->assertSame('29/02/2028', $chart['labels'][28]);
        $this->assertSame(50.10, $chart['income'][0]);
        $this->assertSame(20.05, $chart['expense'][28]);
        $dashboard->assertSee(json_encode($chart, JSON_THROW_ON_ERROR));

        $calendar = $this->get(route('calendar.index', ['month' => '2028-02']))->assertOk()->viewData('totals');
        $this->assertSame(['income' => 5010, 'expense' => 2005], $calendar);
        $this->assertSame($calendar['income'], (int) round(array_sum($chart['income']) * 100));
        $this->assertSame($calendar['expense'], (int) round(array_sum($chart['expense']) * 100));

        $report = $this->get(route('reports.monthly', $filters))->assertOk()
            ->assertSeeText('01/02/2028 a 29/02/2028')->assertSeeText('30,05')
            ->viewData('report');
        $this->assertSame($calendar + ['balance' => 3005], $report['current']);
        $this->assertSame(0, $report['previous']['expense']);
    }

    private function entry(User $user, string $label, string $date, string $amount, string $type = Transaction::TYPE_EXPENSE): void
    {
        $category = $user->categories()->create(['name' => $label, 'type' => $type]);
        $user->transactions()->create(['type' => $type, 'amount' => $amount, 'category_id' => $category->id, 'date' => $date]);
    }
}
