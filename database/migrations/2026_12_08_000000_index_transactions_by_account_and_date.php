<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'transactions_user_date_id_index';

    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->index(['user_id', 'date', 'id'], self::INDEX);
        });
    }

    public function down(): void
    {
        // InnoDB may replace its implicit foreign-key index with the new one.
        // Restore an independent index before dropping it if no other index covers user_id.
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $hasUserIndex = collect(Schema::getIndexes('transactions'))->contains(
                fn (array $index): bool => $index['name'] !== self::INDEX && ($index['columns'][0] ?? null) === 'user_id',
            );

            if (! $hasUserIndex) {
                Schema::table('transactions', function (Blueprint $table): void {
                    $table->index('user_id');
                });
            }
        }

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
        });
    }
};
