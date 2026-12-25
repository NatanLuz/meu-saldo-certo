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
