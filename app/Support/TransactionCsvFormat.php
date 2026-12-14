<?php

namespace App\Support;

final class TransactionCsvFormat
{
    public const HEADER = ['Data', 'Tipo', 'Categoria', 'Valor (BRL)'];

    public static function needsSpreadsheetProtection(string $value): bool
    {
        return preg_match('/^[\s\p{Z}\x{FEFF}]*[=+\-@＝＋－＠]|^[\t\r\n]/u', $value) === 1;
    }
}
