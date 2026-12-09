<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMonthlyBudgetRequest;
use App\Models\Category;
use App\Models\MonthlyBudget;
use App\Models\Transaction;
use App\Models\User;
use App\Support\FinancialCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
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

        $spending = $budgets->isEmpty() ? [] : $this->spendingByCategory($user, $start);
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

    /** @return array<string, int> */
    private function spendingByCategory(User $user, CarbonImmutable $start): array
    {
        $rows = $user->transactions()->toBase()
            ->join('categories', function (JoinClause $join) use ($user): void {
                $join->on('transactions.category_id', '=', 'categories.id')
                    ->where(fn ($owners) => $owners->where('categories.user_id', $user->id)
                        ->orWhereNull('categories.user_id'));
            })
            ->where('transactions.type', Transaction::TYPE_EXPENSE)
            ->where('transactions.date', '>=', $start->toDateString())
            ->where('transactions.date', '<', $start->addMonth()->toDateString())
            ->selectRaw('categories.name, SUM(ROUND(transactions.amount * 100)) AS cents')
            ->groupBy('transactions.category_id', 'categories.name')->get();

        $spent = [];

        foreach ($rows as $row) {
            // Separate historical category IDs can refer to the same expense name.
            $key = MonthlyBudget::categoryKey($row->name);
            $spent[$key] = ($spent[$key] ?? 0) + (int) $row->cents;
        }

        return $spent;
    }
}
