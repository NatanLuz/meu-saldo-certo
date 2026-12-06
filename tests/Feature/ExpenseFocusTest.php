<?php

namespace Tests\Feature;

use App\Enums\ExpenseFocus;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseFocusTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_current_month_expenses_for_the_signed_in_user_only(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->startOfDay());

        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $this->record($user, 'viagem', '200.25', '2026-12-01');
        $this->record($user, 'Viagens', '11.75', '2026-12-31');
        $this->record($user, 'Academia', '95.00', '2026-12-02');
        $this->record($user, 'Mercado', '201.00', '2026-12-04');
        $this->record($user, 'Viagens', '400.00', '2026-11-30');
        $this->record($user, 'Academia', '500.00', '2027-01-01');
        $this->record($user, 'Academia', '600.00', '2026-12-12', Transaction::TYPE_INCOME);
        $this->record($anotherUser, 'Viagens', '700.00', '2026-12-13');

        $this->actingAs($user)
            ->get(route('dashboard', ['period' => '7days']))
            ->assertOk()
            ->assertSee('Gastos em destaque')
            ->assertViewHas('expenseFocuses', function (array $focuses): bool {
                $totals = collect($focuses)->mapWithKeys(fn ($item) => [
                    $item['focus']->value => (float) $item['total'],
                ]);

                return $totals[ExpenseFocus::Travel->value] === 212.0
                    && $totals[ExpenseFocus::Fitness->value] === 95.0;
            });
    }

    public function test_shortcut_prefills_a_normal_expense_and_history_filters_it(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->startOfDay());
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        $otherCategory = $this->record($user, 'Academia', '90.00', '2026-12-01');
        $otherMonth = $this->record($user, 'Viagem', '900.00', '2027-01-01');
        $otherAccount = $this->record($anotherUser, 'Viagens', '9000.00', '2026-12-03');
        $url = route('transactions.index', ['new_expense' => 'viagens']);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Registrar despesa: Viagens')
            ->assertSee('value="Viagens"', false)
            ->assertSee('value="expense" selected', false);

        $this->post(route('transactions.store'), [
            'type' => Transaction::TYPE_EXPENSE,
            'category_name' => 'Viagens',
            'amount' => '75.50',
            'date' => '2026-12-14',
        ])->assertRedirect(route('transactions.index'));

        $expense = $user->transactions()->where('amount', '75.50')->sole();

        $this->get(route('transactions.index', ['focus' => 'viagens', 'period' => 'this_month']))
            ->assertOk()
            ->assertSee('Despesas: Viagens')
            ->assertViewHas('transactions', fn ($transactions) => $transactions->pluck('id')->all() === [$expense->id])
            ->assertDontSee(route('transactions.edit', $otherCategory))
            ->assertDontSee(route('transactions.edit', $otherMonth))
            ->assertDontSee(route('transactions.edit', $otherAccount));

        $this->get(route('transactions.index', ['new_expense' => 'academia']))
            ->assertSee('Registrar despesa: Academia')
            ->assertSee('value="Academia"', false);

        $this->get(route('transactions.index', ['focus' => ['viagens'], 'new_expense' => 'invalid']))
            ->assertOk()
            ->assertViewHas('expenseFocus', null)
            ->assertViewHas('expensePreset', null);
    }

    private function record(User $user, string $categoryName, string $amount, string $date, string $type = Transaction::TYPE_EXPENSE): Transaction
    {
        $category = Category::query()->create([
            'user_id' => $user->id,
            'name' => $categoryName,
            'type' => $type,
        ]);

        return $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => $amount,
            'date' => $date,
            'type' => $type,
        ]);
    }
}
