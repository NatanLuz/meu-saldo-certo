<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_use_only_the_current_accounts_categories_and_group_by_type(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $expense = $this->category($user, Transaction::TYPE_EXPENSE, 'Academia');
        $this->category($user, Transaction::TYPE_EXPENSE, 'Academia');
        $this->category($user, Transaction::TYPE_INCOME, 'Salário');
        $this->category($other, Transaction::TYPE_EXPENSE, 'Categoria da outra conta');

        $entry = $user->transactions()->create([
            'category_id' => $expense->id,
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => '15.00',
            'date' => '2026-12-01',
        ]);

        foreach ([route('transactions.index'), route('transactions.edit', $entry)] as $url) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertViewHas('categorySuggestions', ['income' => ['Salário'], 'expense' => ['Academia']])
                ->assertSee('id="category-options-expense"', false)
                ->assertDontSee('Categoria da outra conta');
        }
    }

    public function test_category_reuse_does_not_cross_accounts_or_transaction_types(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $income = $this->category($owner, Transaction::TYPE_INCOME, 'Serviço');
        $otherExpense = $this->category($other, Transaction::TYPE_EXPENSE, 'Serviço');

        foreach (['Serviço', '  Serviço  '] as $name) {
            $this->actingAs($owner)->post(route('transactions.store'), [
                'category_name' => $name,
                'type' => Transaction::TYPE_EXPENSE,
                'amount' => '20.00',
                'date' => '2026-12-01',
            ])->assertRedirect(route('transactions.index'))->assertSessionHasNoErrors();
        }

        $category = $owner->categories()->where('type', Transaction::TYPE_EXPENSE)->sole();
        $this->assertSame('Serviço', $category->name);
        $this->assertNotSame($income->id, $category->id);
        $this->assertNotSame($otherExpense->id, $category->id);
        $this->assertEquals([$category->id, $category->id], $owner->transactions()->orderBy('id')->pluck('category_id')->all());
    }

    public function test_an_amount_edit_preserves_legacy_category_links_and_focus_totals(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(15, 0));
        $user = User::factory()->create();
        $first = $this->category($user, Transaction::TYPE_EXPENSE, 'Academia');
        $duplicate = $this->category($user, Transaction::TYPE_EXPENSE, 'Academia');
        $travel = $this->category($user, Transaction::TYPE_EXPENSE, 'Viagens');

        $entries = collect([$first, $duplicate, $travel])->map(fn (Category $category): Transaction => $user->transactions()->create([
            'category_id' => $category->id,
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => '20.00',
            'date' => '2026-12-02',
        ]));

        $this->actingAs($user)->patch(route('transactions.update', $entries[1]), [
            'category_name' => 'Academia',
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => '30.00',
            'date' => '2026-12-02',
        ])->assertRedirect(route('transactions.index'))->assertSessionHasNoErrors();

        $this->assertSame(3, $user->categories()->count());
        $this->assertEquals([$first->id, $duplicate->id, $travel->id], $user->transactions()->orderBy('id')->pluck('category_id')->all());

        $this->get(route('dashboard'))->assertOk()->assertViewHas(
            'expenseFocuses',
            fn (array $focuses): bool => collect($focuses)->mapWithKeys(
                fn (array $focus): array => [$focus['focus']->value => (float) $focus['total']],
            )->all() === ['viagens' => 20.0, 'academia' => 50.0],
        );
    }

    private function category(User $user, string $type, string $name): Category
    {
        return $user->categories()->create(['type' => $type, 'name' => $name]);
    }
}
