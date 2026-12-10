<?php

namespace App\Http\Requests;

use App\Enums\ExpenseFocus;
use App\Models\Transaction;
use App\Support\TransactionPeriod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Support\MessageBag;

class TransactionPeriodRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        if ($this->periodKey() !== Transaction::PERIOD_CUSTOM) {
            return [];
        }

        $dateRules = ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9998-12-31'];

        return [
            'start_date' => $dateRules,
            'end_date' => $dateRules,
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.*' => 'Informe uma data inicial válida.',
            'end_date.*' => 'Informe uma data final válida.',
        ];
    }

    public function period(Carbon $today): TransactionPeriod
    {
        $key = $this->periodKey();

        if ($key !== Transaction::PERIOD_CUSTOM) {
            return TransactionPeriod::preset($key, $today);
        }

        $dates = $this->validated();

        return TransactionPeriod::custom($dates['start_date'] ?? null, $dates['end_date'] ?? null);
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        $errors = $validator->errors();
        $route = $this->route()->getName();
        $filterRoute = $route === 'transactions.export' ? 'transactions.index' : $route;

        throw new HttpResponseException(response()->view('transactions.invalid-period', [
            'filterRoute' => $filterRoute,
            'filterPeriod' => $this->periodKey(),
            'historyFields' => $this->historyFields($errors),
            'filterErrors' => $errors,
            'startDate' => $errors->has('start_date') ? null : $this->query('start_date'),
            'endDate' => $errors->has('end_date') ? null : $this->query('end_date'),
            'expenseFocus' => $filterRoute === 'transactions.index' ? ExpenseFocus::fromQuery($this->query('focus')) : null,
        ], 422));
    }

    protected function historyFields(MessageBag $errors): array
    {
        return [];
    }

    private function periodKey(): string
    {
        $value = $this->query('period');

        return Transaction::normalizePeriod(is_string($value) ? $value : null);
    }
}
