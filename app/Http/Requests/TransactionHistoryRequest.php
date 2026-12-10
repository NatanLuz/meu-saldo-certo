<?php

namespace App\Http\Requests;

use Illuminate\Support\MessageBag;

final class TransactionHistoryRequest extends TransactionPeriodRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'category' => ['nullable', 'string', 'max:80'],
            'amount' => ['bail', 'nullable', 'string', 'regex:/\A[0-9]{1,10}(?:[.,][0-9]{1,2})?\z/'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'category.*' => 'Informe um nome de categoria com até 80 caracteres.',
            'amount.*' => 'Informe um valor com até duas casas decimais, sem separador de milhar.',
        ];
    }

    public function categorySearch(): ?string
    {
        return $this->validated('category');
    }

    public function amountSearch(): ?string
    {
        $amount = $this->validated('amount');

        return $amount === null ? null : str_replace(',', '.', $amount);
    }

    protected function historyFields(MessageBag $errors): array
    {
        return [
            'category' => ['Nome da categoria', $errors->has('category') ? null : $this->query('category')],
            'amount' => ['Valor exato (R$)', $errors->has('amount') ? null : $this->query('amount')],
        ];
    }
}
