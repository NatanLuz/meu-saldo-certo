<?php

namespace App\Support;

use App\Models\Transaction;
use App\Models\User;
use DateTimeImmutable;
use InvalidArgumentException;

final class TransactionCsvPreview
{
    public const MAX_FILE_KIB = 256;

    public const MAX_ROWS = 1000;

    private const RECORD = '/\G((?:"(?:[^"]++|"")*+"|[^";\r\n]*+)(?:;(?:"(?:[^"]++|"")*+"|[^";\r\n]*+))*+)(?:\r\n|\n|\z)/';

    public function inspect(string $csv, User $user): array
    {
        if (! mb_check_encoding($csv, 'UTF-8') || str_contains($csv, "\0")) {
            throw new InvalidArgumentException('Use um arquivo CSV em UTF-8.');
        }

        if (str_starts_with($csv, "\xEF\xBB\xBF")) {
            $csv = substr($csv, 3);
        }

        $offset = 0;
        if ($this->record($csv, $offset) !== TransactionCsvFormat::HEADER) {
            throw new InvalidArgumentException('Use o cabeçalho do CSV exportado pelo Meu Saldo Certo: Data;Tipo;Categoria;Valor (BRL).');
        }

        $rows = $counts = $dates = [];
        for ($number = 2; $offset < strlen($csv); $number++) {
            $fields = $this->record($csv, $offset);
            if ($fields === [null]) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw new InvalidArgumentException('O CSV pode ter até 1.000 registros por prévia.');
            }

            $row = $this->validateRow($number, $fields);
            if ($row['errors'] === []) {
                $key = $this->key($row['date'], $row['type'], $row['category'], $row['amount']);
                $row['key'] = $key;
                $counts[$key] = ($counts[$key] ?? 0) + 1;
                $dates[$row['date']] = true;
            }
            $rows[] = $row;
        }

        $existing = $this->existingMatches($user, array_keys($dates), $counts);

        foreach ($rows as &$row) {
            if (! isset($row['key'])) {
                continue;
            }

            $key = $row['key'];
            if ($counts[$key] > 1) {
                $row['warnings'][] = 'Possível duplicata no arquivo.';
            }
            if (isset($existing[$key])) {
                $row['warnings'][] = 'Possível duplicata no seu histórico.';
            }
            unset($row['key']);
        }

        return $rows;
    }

    private function record(string $csv, int &$offset): array
    {
        if (preg_match(self::RECORD, $csv, $match, 0, $offset) !== 1) {
            throw new InvalidArgumentException('A estrutura do CSV é inválida. Verifique aspas e separadores no arquivo.');
        }

        $offset += strlen($match[0]);

        return str_getcsv($match[1], ';', '"', '');
    }

    private function validateRow(int $number, array $fields): array
    {
        $row = [
            'number' => $number,
            'date' => null,
            'type' => null,
            'category' => null,
            'amount' => null,
            'errors' => [],
            'warnings' => [],
        ];

        if (count($fields) !== 4) {
            $row['errors'][] = 'O registro deve conter quatro campos.';

            return $row;
        }

        [$date, $type, $category, $amount] = $fields;

        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $parts) === 1
            && $date >= '1000-01-01' && $date <= '9998-12-31'
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $row['date'] = $date;
        } else {
            $row['errors'][] = 'Data inválida. Use AAAA-MM-DD.';
        }

        $row['type'] = match ($type) {
            'Receita' => Transaction::TYPE_INCOME,
            'Despesa' => Transaction::TYPE_EXPENSE,
            default => null,
        };
        if ($row['type'] === null) {
            $row['errors'][] = 'Tipo inválido. Use Receita ou Despesa.';
        }

        // The same exported spelling may represent an escaped value or a literal apostrophe.
        $ambiguousCategory = str_starts_with($category, "'")
            && TransactionCsvFormat::needsSpreadsheetProtection(substr($category, 1));
        if (trim($category) === '' || mb_strlen($category) > ($ambiguousCategory ? 81 : 80)) {
            $row['errors'][] = 'Informe uma categoria de até 80 caracteres.';
        } else {
            $row['category'] = $category;
            if ($ambiguousCategory) {
                $row['warnings'][] = 'Confira o apóstrofo inicial da categoria. O CSV pode usá-lo como proteção de planilha.';
            }
        }

        if (preg_match('/\A(\d{1,10}),(\d{2})\z/', $amount, $parts) === 1
            && (ltrim($parts[1], '0') !== '' || $parts[2] !== '00')) {
            $row['amount'] = (ltrim($parts[1], '0') ?: '0').'.'.$parts[2];
        } else {
            $row['errors'][] = 'Valor inválido. Use um valor positivo com vírgula e duas casas decimais, como 20,05.';
        }

        return $row;
    }

    private function existingMatches(User $user, array $dates, array $keys): array
    {
        if ($dates === []) {
            return [];
        }

        sort($dates, SORT_STRING);
        $first = $dates[0];
        $afterLast = (new DateTimeImmutable(end($dates)))->modify('+1 day')->format('Y-m-d');
        $matches = [];

        $entries = $user->transactions()
            ->where(fn ($query) => $query
                ->where(fn ($dated) => $dated->where('date', '>=', $first)->where('date', '<', $afterLast))
                ->orWhere(fn ($undated) => $undated->whereNull('date')
                    ->where('created_at', '>=', $first)->where('created_at', '<', $afterLast)))
            ->with(['category' => fn ($query) => $query
                ->where(fn ($owners) => $owners->where('user_id', $user->id)->orWhereNull('user_id'))
                ->select('id', 'name')])
            ->select('id', 'date', 'type', 'category_id', 'amount', 'created_at')
            ->lazyById(500);

        foreach ($entries as $entry) {
            $date = $entry->date ?? $entry->created_at;
            if ($entry->category === null || $date === null) {
                continue;
            }

            $key = $this->key($date->toDateString(), $entry->type, $entry->category->name, $entry->amount);
            if (isset($keys[$key])) {
                $matches[$key] = true;
            }
            if (count($matches) === count($keys)) {
                break;
            }
        }

        return $matches;
    }

    private function key(string $date, string $type, string $category, string $amount): string
    {
        return json_encode([$date, $type, $category, $amount], JSON_THROW_ON_ERROR);
    }
}
