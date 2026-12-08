<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TransactionExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_download_requires_authentication(): void
    {
        $this->get(route('transactions.export'))->assertRedirect(route('login'));
    }

    public function test_export_includes_only_the_signed_in_accounts_entries_in_the_selected_period(): void
    {
        $account = User::factory()->create();
        $other = User::factory()->create();

        $this->record($account, 'Viagens', '2026-12-01', '12.30');
        $this->record($account, 'Bônus', '2026-12-02', '1000.00', Transaction::TYPE_INCOME);
        $this->record($account, 'Academia', '2026-12-02', '49.99');
        $this->record($account, 'Novembro', '2026-11-30', '45.00');
        $this->record($account, 'Depois do filtro', '2026-12-03', '55.00');
        $this->record($other, 'Gasto particular', '2026-12-02', '987.65');

        $params = ['period' => 'custom', 'start_date' => '2026-12-01', 'end_date' => '2026-12-02'];
        $this->actingAs($account)->get(route('transactions.index', $params + ['page' => 2]))
            ->assertOk()->assertSee(route('transactions.export', $params));

        $download = $this->get(route('transactions.export', $params));
        $download->assertOk()->assertDownload('meu-saldo-certo-lancamentos.csv')
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame([
            ['Data', 'Tipo', 'Categoria', 'Valor (BRL)'],
            ['2026-12-02', 'Despesa', 'Academia', '49,99'],
            ['2026-12-02', 'Receita', 'Bônus', '1000,00'],
            ['2026-12-01', 'Despesa', 'Viagens', '12,30'],
        ], $this->rows($download));
    }

    public function test_export_keeps_the_selected_expense_focus(): void
    {
        $account = User::factory()->create();
        $this->record($account, 'Viagens', '2026-12-01', '12.30');
        $this->record($account, 'Academia', '2026-12-01', '15.30');
        $this->record($account, 'Viagens', '2026-12-01', '99.00', Transaction::TYPE_INCOME);

        $params = ['period' => 'all', 'focus' => 'viagens'];
        $this->actingAs($account)->get(route('transactions.index', $params))
            ->assertOk()->assertSee(route('transactions.export', $params));

        $this->assertSame([
            ['Data', 'Tipo', 'Categoria', 'Valor (BRL)'],
            ['2026-12-01', 'Despesa', 'Viagens', '12,30'],
        ], $this->rows($this->get(route('transactions.export', $params))));
    }

    public function test_invalid_dates_do_not_download_unfiltered_records(): void
    {
        $account = User::factory()->create();
        $this->actingAs($account)->get(route('transactions.export', ['period' => 'custom', 'start_date' => '2026-02-29']))
            ->assertUnprocessable()->assertHeaderMissing('Content-Disposition')
            ->assertViewHas('filterRoute', 'transactions.index');
    }

    public function test_empty_export_has_headers_and_no_data(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertSame([
            ['Data', 'Tipo', 'Categoria', 'Valor (BRL)'],
        ], $this->rows($this->get(route('transactions.export'))));
    }

    public function test_export_preserves_quoted_names_and_keeps_spreadsheet_formulas_as_text(): void
    {
        $account = User::factory()->create();
        $this->record($account, 'Lazer; "Cinema"', '2026-12-01', '12.30');
        $this->record($account, ' =1+1', '2026-12-02', '99.00');

        $rows = $this->rows($this->actingAs($account)->get(route('transactions.export')));
        $this->assertSame("' =1+1", $rows[1][2]);
        $this->assertSame('Lazer; "Cinema"', $rows[2][2]);
    }

    public function test_accented_names_and_cent_values_are_preserved_without_changing_dashboard_totals(): void
    {
        $account = User::factory()->create();
        $this->record($account, 'Salário', '2026-12-01', '0.10', Transaction::TYPE_INCOME);
        $this->record($account, 'Bônus', '2026-12-02', '0.20', Transaction::TYPE_INCOME);
        $this->record($account, 'Educação', '2026-12-03', '0.01');

        $this->actingAs($account);
        $this->assertSame([
            ['Data', 'Tipo', 'Categoria', 'Valor (BRL)'],
            ['2026-12-03', 'Despesa', 'Educação', '0,01'],
            ['2026-12-02', 'Receita', 'Bônus', '0,20'],
            ['2026-12-01', 'Receita', 'Salário', '0,10'],
        ], $this->rows($this->get(route('transactions.export'))));

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('incomeTotal', '0.30')
            ->assertViewHas('expenseTotal', '0.01')
            ->assertViewHas('balance', 0.29);

        $this->assertDatabaseHas('transactions', ['user_id' => $account->id, 'amount' => '0.10']);
        $this->assertDatabaseHas('transactions', ['user_id' => $account->id, 'amount' => '0.20']);
        $this->assertDatabaseHas('transactions', ['user_id' => $account->id, 'amount' => '0.01']);
    }

    public function test_export_includes_later_batches_and_ignores_the_current_page_number(): void
    {
        $account = User::factory()->create();
        $first = $this->record($account, 'Último lançamento na ordem do CSV', '2026-11-30', '1.00');
        $newer = $this->record($account, 'Outros lançamentos', '2026-12-01', '2.00');
        $row = [
            'user_id' => $account->id,
            'category_id' => $newer->category_id,
            'type' => Transaction::TYPE_EXPENSE,
            'amount' => '2.00',
            'date' => '2026-12-01',
        ];
        for ($batch = 0; $batch < 5; $batch++) {
            DB::table('transactions')->insert(array_fill(0, 100, $row));
        }

        $rows = $this->rows($this->actingAs($account)->get(route('transactions.export', ['page' => 3])));
        $this->assertCount(503, $rows);
        $this->assertSame(['2026-12-01', 'Despesa', 'Outros lançamentos', '2,00'], $rows[1]);
        $this->assertSame(['2026-11-30', 'Despesa', $first->category->name, '1,00'], $rows[502]);
    }

    private function record(User $user, string $category, string $date, string $amount, string $type = Transaction::TYPE_EXPENSE): Transaction
    {
        $category = $user->categories()->create(['name' => $category, 'type' => $type]);

        return $user->transactions()->create(['category_id' => $category->id, 'date' => $date, 'amount' => $amount, 'type' => $type]);
    }

    /** @return list<list<string>> */
    private function rows(TestResponse $response): array
    {
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $stream = fopen('php://memory', 'w+b');
        fwrite($stream, substr($csv, 3));
        rewind($stream);
        $rows = [];

        while (($row = fgetcsv($stream, null, ';', '"', '')) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }
}
