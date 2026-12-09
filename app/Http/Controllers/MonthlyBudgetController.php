<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMonthlyBudgetRequest;
use App\Models\Category;
use App\Models\MonthlyBudget;
use App\Models\Transaction;
use App\Support\FinancialCalendar;
use App\Support\MonthlyBudgetUsage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MonthlyBudgetController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->query('month', FinancialCalendar::today()->format('Y-m'));
        abort_unless(is_string($month) && preg_match(StoreMonthlyBudgetRequest::MONTH_PATTERN, $month), 422, 'Informe um mês válido.');

        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $budgets = $user->monthlyBudgets()->where('month_start', $start->toDateString())
            ->orderBy('category_name')->orderBy('id')->get();
        $edit = $request->query('edit');
        $editing = null;
        if ($edit !== null) {
            abort_unless(is_string($edit) && ctype_digit($edit), 404);
            $editing = $budgets->firstWhere('id', (int) $edit);
            abort_if($editing === null, 404);
        }

        $spending = $budgets->isEmpty() ? [] : MonthlyBudgetUsage::spendingByCategory($user, $start);
        $categoryOptions = Category::where('type', Transaction::TYPE_EXPENSE)
            ->where(fn ($owners) => $owners->where('user_id', $user->id)->orWhereNull('user_id'))
            ->select('name')->distinct()->orderBy('name')->limit(50)->pluck('name');

        return view('budgets.index', [
            'month' => $month,
            'monthLabel' => $start->locale('pt_BR')->translatedFormat('F \d\e Y'),
            'budgets' => $budgets,
            'editing' => $editing,
            'spending' => $spending,
            'categoryOptions' => $categoryOptions,
        ]);
    }

    public function store(StoreMonthlyBudgetRequest $request): RedirectResponse
    {
        $user = $request->user();
        $month = $request->validated('month');
        $category = $request->validated('category_name');

        MonthlyBudget::upsert([[
            'user_id' => $user->id,
            'month_start' => $month.'-01',
            'category_key' => MonthlyBudget::categoryKey($category),
            'category_name' => $category,
            'limit_cents' => $request->limitInCents(),
        ]], ['user_id', 'month_start', 'category_key'], ['category_name', 'limit_cents']);

        return redirect()->route('budgets.index', ['month' => $month])
            ->with('status', 'Limite salvo.');
    }

    public function destroy(Request $request, int $budget): RedirectResponse
    {
        $limit = $request->user()->monthlyBudgets()->findOrFail($budget);
        $month = $limit->month_start->format('Y-m');
        $limit->delete();

        return redirect()->route('budgets.index', ['month' => $month])
            ->with('status', 'Limite removido. Os lançamentos não foram alterados.');
    }
}
