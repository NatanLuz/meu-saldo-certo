<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\TransactionCsvPreview;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

final class TransactionImportPreviewController extends Controller
{
    public function show(): Response
    {
        $this->authorize('viewAny', Transaction::class);

        return $this->page();
    }

    public function preview(Request $request, TransactionCsvPreview $preview): Response
    {
        $this->authorize('viewAny', Transaction::class);

        $validation = Validator::make($request->all(), [
            'csv' => ['bail', 'required', 'file', 'extensions:csv', 'max:'.TransactionCsvPreview::MAX_FILE_KIB],
        ], [
            'csv.required' => 'Escolha um arquivo CSV.',
            'csv.file' => 'Não foi possível ler o arquivo enviado.',
            'csv.uploaded' => 'Não foi possível receber o arquivo enviado.',
            'csv.extensions' => 'Escolha um arquivo com a extensão .csv.',
            'csv.max' => 'O arquivo pode ter até 256 KB.',
        ]);

        if ($validation->fails()) {
            return $this->page(error: $validation->errors()->first('csv'));
        }

        $content = $request->file('csv')->get();
        if ($content === false) {
            return $this->page(error: 'Não foi possível ler o arquivo enviado.');
        }

        try {
            return $this->page($preview->inspect($content, $request->user()));
        } catch (InvalidArgumentException $exception) {
            return $this->page(error: $exception->getMessage());
        }
    }

    private function page(?array $rows = null, ?string $error = null): Response
    {
        $invalidCount = count(array_filter($rows ?? [], fn (array $row) => $row['errors'] !== []));
        $warningCount = count(array_filter($rows ?? [], fn (array $row) => $row['errors'] === [] && $row['warnings'] !== []));

        return response()->view(
            'transactions.import-preview',
            compact('rows', 'error', 'invalidCount', 'warningCount'),
            $error === null ? 200 : 422,
            ['Cache-Control' => 'private, no-store'],
        );
    }
}
