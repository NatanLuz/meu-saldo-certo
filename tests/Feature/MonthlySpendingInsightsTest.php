<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonthlySpendingInsightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_insights_use_only_the_signed_in_accounts_expenses_in_the_compared_days(): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2026-12-09 01:30:00', 'UTC'));
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->entry($user, 'Educação', '2026-12-01', '60.05');
        $this->entry($user, 'educação', '2026-12-08', '15.10');
        $this->entry($user, 'Academia', '2026-12-08', '25.05');
        $this->entry($user, 'Academia', '2026-11-08', '80.00');
        $this->entry($user, 'Salário', '2026-12-07', '500.20', Transaction::TYPE_INCOME);
        $this->entry($user, 'Gasto fora do período', '2026-11-09', '777.00');
        $this->entry($other, 'Gasto de outra conta', '2026-12-01', '999.99');

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSeeText('O que mudou nos gastos');

        $this->get(route('dashboard', ['comparison' => 'monthly', 'period' => '7days']))
            ->assertOk()
            ->assertSeeText('Seus gastos aumentaram 25,3%: uma diferença de R$ 20,20')
            ->assertSeeText('Educação somou R$ 75,15, ou 75,0% das despesas deste período.')
            ->assertDontSeeText('Gasto fora do período')
            ->assertDontSeeText('Gasto de outra conta');
    }

    #[DataProvider('spendingCases')]
    public function test_insights_handle_zero_baselines_and_small_changes(string $current, string $previous, string $message): void
    {
        config(['app.calendar_timezone' => 'America/Sao_Paulo']);
        $this->travelTo(Carbon::parse('2026-12-08 15:00:00', 'UTC'));
        $user = User::factory()->create();

        // Income ensures the comparison is available even with no expenses.
        $this->entry($user, 'Salário', '2026-12-01', '100.00', Transaction::TYPE_INCOME);

        if ($current !== '0.00') {
            $this->entry($user, 'Viagens', '2026-12-01', $current);
        }

        if ($previous !== '0.00') {
            $this->entry($user, 'Viagens', '2026-11-01', $previous);
        }

        $this->actingAs($user)->get(route('dashboard', ['comparison' => 'monthly']))
            ->assertOk()->assertSeeText($message)->assertDontSeeText('NaN');
    }

    public static function spendingCases(): array
    {
        return [
            'no previous expenses' => ['50.50', '0.00', 'Você gastou R$ 50,50. Não houve despesas no período anterior para calcular a variação.'],
            'income only' => ['0.00', '0.00', 'Nenhuma despesa nos dois períodos comparados.'],
            'equal totals' => ['50.50', '50.50', 'O total de despesas ficou igual ao do período anterior.'],
            'no current expenses' => ['0.00', '50.50', 'Seus gastos diminuíram 100,0%'],
            'difference below display precision' => ['1000.00', '1000.01', 'Seus gastos diminuíram menos de 0,1%'],
        ];
    }

    private function entry(User $user, string $label, string $date, string $amount, string $type = Transaction::TYPE_EXPENSE): void
    {
        $category = $user->categories()->create(['name' => $label, 'type' => $type]);
        $user->transactions()->create(['type' => $type, 'amount' => $amount, 'category_id' => $category->id, 'date' => $date]);
    }
}
