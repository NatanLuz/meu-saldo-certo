<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonthlyBudgetController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionCalendarController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionExportController;
use App\Http\Controllers\TransactionImportPreviewController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/healthz', function () {
    try {
        DB::select('SELECT 1');
    } catch (PDOException $exception) {
        return response()->json(['status' => 'unavailable'], 503);
    }

    return response()->json(['status' => 'ok']);
})->withoutMiddleware('web');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reports/monthly', MonthlyReportController::class)->name('reports.monthly');

    Route::get('/calendar', TransactionCalendarController::class)->name('calendar.index');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export.csv', TransactionExportController::class)->name('transactions.export');
    Route::get('/transactions/import', [TransactionImportPreviewController::class, 'show'])->name('transactions.import');
    Route::post('/transactions/import/preview', [TransactionImportPreviewController::class, 'preview'])->name('transactions.import.preview');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::patch('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('/budgets', [MonthlyBudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [MonthlyBudgetController::class, 'store'])->name('budgets.store');
    Route::delete('/budgets/{budget}', [MonthlyBudgetController::class, 'destroy'])->whereNumber('budget')->name('budgets.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
