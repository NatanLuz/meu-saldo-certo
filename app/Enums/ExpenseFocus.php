<?php

namespace App\Enums;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;

enum ExpenseFocus: string
{
    case Travel = 'viagens';
    case Fitness = 'academia';

    public function label(): string
    {
        return match ($this) {
            self::Travel => 'Viagens',
            self::Fitness => 'Academia',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Travel => 'Passagens, hospedagem e outros gastos de viagem.',
            self::Fitness => 'Mensalidade, matrícula e outros gastos com treino.',
        };
    }

    public static function fromQuery(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }

    public function filter(Builder $query): Builder
    {
        $names = match ($this) {
            self::Travel => ['viagem', 'viagens'],
            self::Fitness => ['academia'],
        };

        return $query
            ->where('type', Transaction::TYPE_EXPENSE)
            ->whereHas('category', fn (Builder $category) => $category
                ->whereIn($category->getModel()->getConnection()->raw('LOWER(TRIM(name))'), $names));
    }
}
