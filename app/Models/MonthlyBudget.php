<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MonthlyBudget extends Model
{
    protected $fillable = [
        'month_start',
        'category_key',
        'category_name',
        'limit_cents',
    ];

    protected function casts(): array
    {
        return [
            'month_start' => 'immutable_date',
            'limit_cents' => 'integer',
        ];
    }

    public static function categoryKey(string $name): string
    {
        return hash('sha256', mb_convert_case(trim($name), MB_CASE_FOLD, 'UTF-8'));
    }
}
