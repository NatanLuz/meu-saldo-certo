<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TransactionCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_the_calendar(): void
    {
        $this->get(route('calendar.index'))->assertRedirect(route('login'));
    }

    public function test_defaults_to_the_local_month_and_navigates_across_years(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->actingAs(User::factory()->create());
        $this->travelTo(Carbon::parse('2027-01-01 02:59:59', 'UTC'));

        $this->get(route('calendar.index'))->assertOk()
            ->assertViewHas('month', '2026-12')
            ->assertViewHas('today', '2026-12-31')
            ->assertViewHas('previousMonth', '2026-11')
            ->assertViewHas('nextMonth', '2027-01')
            ->assertSeeText('Nenhum lançamento neste mês.');

        $this->travelTo(Carbon::parse('2027-01-01 03:00:00', 'UTC'));
        $this->get(route('calendar.index'))->assertOk()
            ->assertViewHas('month', '2027-01')
            ->assertViewHas('previousMonth', '2026-12');
    }

    public function test_groups_cents_by_date_without_other_months_or_accounts_and_links_to_the_exact_day(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->entry($user, '2028-01-31', '880.00', 'Janeiro');
        $this->entry($user, '2028-02-01', '0.10', 'Educação');
        $this->entry($user, '2028-02-01', '0.20', 'Educação');
        $this->entry($user, '2028-02-29', '500.25', 'Salário', Transaction::TYPE_INCOME);
        $this->entry($user, '2028-02-29', '15.02', 'Viagens');
        $this->entry($user, '2028-03-01', '990.00', 'Março');
        $this->entry($other, '2028-02-29', '999.99', 'Outra conta');

        $dayHistory = route('transactions.index', ['period' => 'custom', 'start_date' => '2028-02-29', 'end_date' => '2028-02-29']);
        $this->actingAs($user)->get(route('calendar.index', ['month' => '2028-02']))
            ->assertOk()
            ->assertViewHas('weeks', fn (array $weeks): bool => $weeks[0][0] === null && $weeks[0][1] === '2028-02-01' && $weeks[4][1] === '2028-02-29')
            ->assertViewHas('days', [
                '2028-02-01' => ['income' => 0, 'expense' => 30, 'count' => 2],
                '2028-02-29' => ['income' => 50025, 'expense' => 1502, 'count' => 2],
            ])
            ->assertViewHas('totals', ['income' => 50025, 'expense' => 1532])
            ->assertSeeText('R$ 484,93')->assertSeeText('R$ 0,30')
            ->assertSee($dayHistory)->assertDontSeeText('999,99');

        $this->get($dayHistory)->assertOk()
            ->assertSeeText('Salário')->assertSeeText('Viagens')
            ->assertDontSeeText('Outra conta')->assertDontSeeText('999,99');
    }

    public function test_a_single_day_history_suggests_that_date_without_changing_other_periods(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2026-12-02 01:00:00', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->entry($user, '2028-02-29', '20.05', 'Educação');
        $this->entry($user, '2028-03-01', '99.99', 'Próximo mês');
        $this->entry($other, '2028-02-29', '999.99', 'Outra conta');

        $filters = ['period' => 'custom', 'start_date' => '2028-02-29', 'end_date' => '2028-02-29'];
        $history = route('transactions.index', $filters);
        $this->actingAs($user)->get($history)->assertOk()
            ->assertSee('id="date" name="date" type="date" value="2028-02-29"', false)
            ->assertViewHas('transactions', fn ($rows) => $rows->total() === 1)
            ->assertDontSeeText('Próximo mês')->assertDontSeeText('Outra conta');

        $this->entry($user, '2028-02-29', '0.10', 'Educação');
        $this->get(route('calendar.index', ['month' => '2028-02']))->assertOk()
            ->assertViewHas('days', ['2028-02-29' => ['income' => 0, 'expense' => 2015, 'count' => 2]])
            ->assertViewHas('totals', ['income' => 0, 'expense' => 2015]);
        $this->get(route('dashboard', ['period' => 'custom', 'start_date' => '2028-02-01', 'end_date' => '2028-02-29']))
            ->assertOk()->assertViewHas('expenseTotal', '20.15');

        foreach ([
            [],
            ['period' => 'custom', 'start_date' => '2028-02-29'],
            ['period' => 'custom', 'end_date' => '2028-02-29'],
            ['period' => 'custom', 'start_date' => '2028-02-28', 'end_date' => '2028-02-29'],
            ['period' => 'all', 'start_date' => '2028-02-29', 'end_date' => '2028-02-29'],
            ['period' => 'this_month'],
        ] as $range) {
            $this->get(route('transactions.index', $range))->assertOk()
                ->assertSee('id="date" name="date" type="date" value="2026-12-01"', false);
        }

        $this->get(route('transactions.index', ['period' => 'custom', 'start_date' => '2027-02-29', 'end_date' => '2027-02-29']))
            ->assertUnprocessable()->assertDontSee('name="date" type="date"', false);

        $this->from($history)->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => '0.00',
            'date' => '2028-02-28',
            'category_name' => 'Educação',
        ])->assertRedirect($history)->assertSessionHasErrors('amount');

        $this->get($history)->assertOk()
            ->assertSee('id="date" name="date" type="date" value="2028-02-28"', false);
        $this->assertSame(3, $user->transactions()->count());
        $this->assertSame(1, $other->transactions()->count());
    }

    public function test_malformed_month_does_not_silently_show_the_current_month(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['2028-13', '2028-2', '2028-02-01', '0999-12', '9999-01', '', ['2028-02']] as $month) {
            $this->get(route('calendar.index', ['month' => $month]))
                ->assertUnprocessable()
                ->assertSeeText('Mês inválido.')
                ->assertDontSeeText('Movimentações por dia');
        }
    }

    public function test_month_navigation_stays_within_supported_transaction_dates(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('calendar.index', ['month' => '1000-01']))
            ->assertOk()->assertViewHas('previousMonth', null)->assertViewHas('nextMonth', '1000-02');

        $this->get(route('calendar.index', ['month' => '9998-12']))
            ->assertOk()->assertViewHas('previousMonth', '9998-11')->assertViewHas('nextMonth', null);
    }

    private function entry(User $user, string $date, string $amount, string $category, string $type = Transaction::TYPE_EXPENSE): void
    {
        $this->actingAs($user)->post(route('transactions.store'), [
            'date' => $date,
            'amount' => $amount,
            'category_name' => $category,
            'type' => $type,
        ])->assertRedirect(route('transactions.index'))->assertSessionHasNoErrors();
    }
}
