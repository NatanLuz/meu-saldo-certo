<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreMonthlyBudgetRequest extends FormRequest
{
    // Keep the next month's exclusive date boundary representable in SQL.
    public const MONTH_PATTERN = '/\A(?!9999)[1-9][0-9]{3}-(?:0[1-9]|1[0-2])\z/';

    protected function prepareForValidation(): void
    {
        $limit = $this->input('limit');

        if (is_string($limit)) {
            $this->merge(['limit' => str_replace(',', '.', trim($limit))]);
        }
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'string', 'regex:'.self::MONTH_PATTERN],
            'category_name' => ['required', 'string', 'max:80'],
            'limit' => ['bail', 'required', 'string', 'regex:/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'month.*' => 'Informe um mês válido.',
            'category_name.*' => 'Informe um nome de categoria com até 80 caracteres.',
            'limit.*' => 'Informe um valor maior que zero com até duas casas decimais, sem separador de milhar.',
        ];
    }

    public function limitInCents(): int
    {
        [$whole, $fraction] = array_pad(explode('.', $this->validated('limit'), 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
