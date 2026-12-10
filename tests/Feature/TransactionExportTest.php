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

    public function test_search_filters_are_shared_by_history_pagination_and_csv(): void
    {
        $account = User::factory()->create();
        $other = User::factory()->create();
        $oldest = $this->record($account, 'EDUCAÇÃO', '2026-12-01', '45.20');
        foreach (range(1, 10) as $entry) {
            $this->record($account, 'Educação', '2026-12-02', '45.20');
        }
        $this->record($account, 'Educação', '2026-12-02', '45.21');
        $this->record($account, 'Educação', '2026-11-30', '45.20');
        $this->record($account, 'Educação', '2026-12-03', '45.20');
        $literal = $this->record($account, 'Educa%ção', '2026-12-02', '45.20');
        $travel = $this->record($account, 'Viagens', '2026-12-01', '45.20');
        $this->record($other, 'Educação externa', '2026-12-02', '45.20');

        $filters = ['period' => 'custom', 'start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'category' => 'educaç', 'amount' => '45,20'];
        $this->actingAs($account);
        $list = $this->get(route('transactions.index', $filters + ['page' => 2]))->assertOk()->viewData('transactions');
        $this->assertSame(11, $list->total());
        $this->assertSame([$oldest->id], $list->getCollection()->modelKeys());
        $this->assertStringContainsString('amount=45%2C20', $list->previousPageUrl());
        $this->assertStringContainsString('category=educa%C3%A7', $list->previousPageUrl());

        $csv = $this->get(route('transactions.export', $filters + ['page' => 2]))->assertDownload('meu-saldo-certo-lancamentos.csv');
        $this->assertSame([
            ['Data', 'Tipo', 'Categoria', 'Valor (BRL)'],
            ...array_fill(0, 10, ['2026-12-02', 'Despesa', 'Educação', '45,20']),
            ['2026-12-01', 'Despesa', 'EDUCAÇÃO', '45,20'],
        ], $this->rows($csv));

        $this->get(route('transactions.index', $filters + ['focus' => 'viagens']))->assertOk()
            ->assertViewHas('transactions', fn ($rows) => $rows->total() === 0);
        $this->get(route('transactions.index', ['category' => 'via', 'amount' => '45.20', 'focus' => 'viagens'] + $filters))->assertOk()
            ->assertViewHas('transactions', fn ($rows) => $rows->getCollection()->modelKeys() === [$travel->id]);
        $this->get(route('transactions.index', ['category' => 'educa%'] + $filters))->assertOk()
            ->assertViewHas('transactions', fn ($rows) => $rows->getCollection()->modelKeys() === [$literal->id]);
    }

    public function test_invalid_search_fields_never_broaden_history_or_download(): void
    {
        $account = User::factory()->create();
        $this->record($account, 'Dados que não devem ser exibidos', '2026-12-01', '45.20');
        $this->actingAs($account);
        foreach (['45,201', '1.000,00', '1e3', '-1', ['45,20']] as $invalid) {
            $this->get(route('transactions.index', ['period' => 'this_month', 'category' => 'educaç', 'amount' => $invalid]))
                ->assertUnprocessable()
                ->assertSeeText('Corrija os campos da busca')
                ->assertSee('educaç')
                ->assertDontSee('Dados que não devem ser exibidos');
            $this->get(route('transactions.export', ['amount' => $invalid]))
                ->assertUnprocessable()->assertHeaderMissing('Content-Disposition');
        }
        $this->get(route('transactions.index', ['category' => ['educaç']]))->assertUnprocessable();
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
