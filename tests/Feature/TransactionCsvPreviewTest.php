<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TransactionCsvPreviewTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "Data;Tipo;Categoria;Valor (BRL)\n";

    public function test_the_form_and_upload_require_authentication(): void
    {
        $this->get(route('transactions.import'))->assertRedirect(route('login'));
        $this->upload(self::HEADER)->assertRedirect(route('login'));
    }

    public function test_round_trip_from_the_apps_export_preserves_accents_quotes_and_exact_cents_without_writes(): void
    {
        $account = User::factory()->create();
        $this->record($account, 'Educação; "Aulas"', '20.05');
        $this->record($account, 'Salário', '9999999999.99', Transaction::TYPE_INCOME);
        $this->record($account, '=1+1', '1.09');
        $beforeCategories = Category::count();
        $beforeTransactions = Transaction::count();

        $this->actingAs($account)->get(route('transactions.index'))->assertOk()->assertSee(route('transactions.import'));
        $this->get(route('transactions.import'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Arquivo CSV');
        $export = $this->get(route('transactions.export'))->assertOk()->streamedContent();
        $response = $this->upload($export)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Educação; "Aulas"')->assertSee('R$ 20,05')->assertSee('R$ 9.999.999.999,99')
            ->assertSee('29/02/2028')->assertSee('Confira o apóstrofo inicial');

        $rows = collect($response->viewData('rows'))->keyBy('category');
        $this->assertSame('20.05', $rows['Educação; "Aulas"']['amount']);
        $this->assertSame('income', $rows['Salário']['type']);
        $this->assertSame('9999999999.99', $rows['Salário']['amount']);
        $this->assertSame(['Possível duplicata no seu histórico.'], $rows['Salário']['warnings']);
        $this->assertTrue($rows->has("'=1+1"));
        $this->assertDatabaseCount('categories', $beforeCategories);
        $this->assertDatabaseCount('transactions', $beforeTransactions);
    }

    public function test_duplicate_warnings_keep_all_rows_and_cannot_disclose_another_accounts_data(): void
    {
        $account = User::factory()->create();
        $other = User::factory()->create();
        $this->record($account, 'Educação', '20.05');
        $this->record($other, 'Exclusiva', '20.05');

        $rows = $this->actingAs($account)->upload(self::HEADER
            ."2028-02-29;Despesa;Educação;20,05\n"
            ."2028-02-29;Despesa;Educação;20,05\n"
            ."2028-02-29;Despesa;Exclusiva;20,05\n")->assertOk()->viewData('rows');

        $this->assertCount(3, $rows);
        $this->assertSame(['Possível duplicata no arquivo.', 'Possível duplicata no seu histórico.'], $rows[0]['warnings']);
        $this->assertSame($rows[0]['warnings'], $rows[1]['warnings']);
        $this->assertSame([], $rows[2]['warnings']);
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('categories', 2);
    }

    public function test_row_validation_keeps_good_rows_and_renders_uploaded_text_as_text(): void
    {
        $this->actingAs(User::factory()->create());
        $rows = $this->upload(self::HEADER
            ."2028-02-31;Transferência;;20.05\n"
            ."2028-02-29;Despesa;incompleto\n"
            ."2028-02-29;Despesa;<b>Educação</b>;0,01\n"
            ."2028-02-29;Despesa;\"Educação\ne cultura\";0,00\n"
            ."2028-02-29;Receita;Salário;10000000000,00\n"
            .'2028-02-29;Receita;'.str_repeat('Á', 81).";100,00\n"
            .'2028-02-29;Receita;Salário;100,00')->assertOk()
            ->assertSee('Data inválida')->assertSee('Tipo inválido')
            ->assertSee('quatro campos')->assertSee('<b>Educação</b>')->assertDontSee('<b>Educação</b>', false)
            ->viewData('rows');

        $this->assertCount(4, $rows[0]['errors']);
        $this->assertSame([], $rows[2]['errors']);
        $this->assertSame("Educação\ne cultura", $rows[3]['category']);
        $this->assertNull($rows[3]['amount']);
        $this->assertNull($rows[4]['amount']);
        $this->assertNull($rows[5]['category']);
        $this->assertSame('100.00', $rows[6]['amount']);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_limits_header_encoding_and_malformed_quotes_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->upload("Date,Amount\n")->assertUnprocessable()->assertSee('Use o cabeçalho');
        $this->upload(self::HEADER."\xFF")->assertUnprocessable()->assertSee('UTF-8');
        $this->upload(self::HEADER."2028-02-29;Despesa;\"incompleto;20,05\n")->assertUnprocessable()->assertSee('estrutura do CSV é inválida');
        $this->upload(self::HEADER.'2028-02-29;Despesa;"Fechado"x;20,05')->assertUnprocessable();
        $this->upload(self::HEADER, 'teste.xlsx')->assertUnprocessable()->assertSee('extensão .csv');
        $this->upload(self::HEADER.str_repeat('x', 256 * 1024))->assertUnprocessable()->assertSee('256 KB');
        $this->upload(self::HEADER.str_repeat("2028-02-29;Despesa;Educação;20,05\n", 1001))->assertUnprocessable()->assertSee('1.000 registros');
        $this->upload(self::HEADER."\n")->assertOk()->assertSee('contém apenas o cabeçalho');
    }

    private function upload(string $content, string $filename = 'teste.csv'): TestResponse
    {
        return $this->post(route('transactions.import.preview'), [
            'csv' => UploadedFile::fake()->createWithContent($filename, $content),
        ]);
    }

    private function record(User $account, string $category, string $amount, string $type = Transaction::TYPE_EXPENSE): void
    {
        $category = Category::create(['user_id' => $account->id, 'name' => $category, 'type' => $type]);
        $account->transactions()->create([
            'category_id' => $category->id,
            'date' => '2028-02-29',
            'amount' => $amount,
            'type' => $type,
        ]);
    }
}
