<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseFocus;
use App\Http\Requests\TransactionHistoryRequest;
use App\Models\Transaction;
use App\Support\FinancialCalendar;
use App\Support\TransactionCsvFormat;
use App\Support\TransactionHistory;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TransactionExportController extends Controller
{
    public function __invoke(TransactionHistoryRequest $request): StreamedResponse
    {
        $this->authorize('viewAny', Transaction::class);

        $user = $request->user();
        $query = TransactionHistory::query(
            $user,
            $request->period(FinancialCalendar::today()),
            ExpenseFocus::fromQuery($request->query('focus')),
            $request->categorySearch(),
            $request->amountSearch(),
        )->with(['category' => fn ($category) => $category
            ->where(fn ($owners) => $owners->where('user_id', $user->id)->orWhereNull('user_id'))
            ->select('id', 'name')]);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                // UTF-8 BOM and semicolon-separated fields are recognized by Excel in pt-BR.
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, TransactionCsvFormat::HEADER, ';', '"', '', "\r\n");

                foreach ($query->lazy(500) as $entry) {
                    fputcsv($output, [
                        $entry->date?->toDateString() ?? $entry->created_at?->toDateString() ?? '',
                        $entry->type === Transaction::TYPE_INCOME ? 'Receita' : 'Despesa',
                        $this->spreadsheetText($entry->category?->name ?? ''),
                        str_replace('.', ',', $entry->amount),
                    ], ';', '"', '', "\r\n");
                }
            } finally {
                fclose($output);
            }
        }, 'meu-saldo-certo-lancamentos.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function spreadsheetText(string $value): string
    {
        // Spreadsheet programs may evaluate cells starting with a formula marker.
        if (TransactionCsvFormat::needsSpreadsheetProtection($value)) {
            return "'".$value;
        }

        return $value;
    }
}
