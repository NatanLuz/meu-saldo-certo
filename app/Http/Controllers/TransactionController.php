<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseFocus;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\TransactionPeriodRequest;
use App\Models\Transaction;
use App\Support\FinancialCalendar;
use App\Support\TransactionCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionCategories $categories) {}

    public function index(TransactionPeriodRequest $request): View
    {
        $this->authorize('viewAny', Transaction::class);

        $user = $request->user();
        $today = FinancialCalendar::today();
        $period = $request->period($today);
        $focus = ExpenseFocus::fromQuery($request->query('focus'));
        $expensePreset = ExpenseFocus::fromQuery($request->query('new_expense'));
        $baseQuery = $period->apply($user->transactions()->getQuery());

        if ($focus) {
            $focus->filter($baseQuery);
        }

        $transactions = (clone $baseQuery)
            ->with('category')
            ->latest('date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'categorySuggestions' => $this->categories->suggestions($user),
            'today' => $today->toDateString(),
            'expenseFocus' => $focus,
            'expensePreset' => $expensePreset,
            'selectedPeriod' => $period->key,
            'customStartDate' => $period->key === Transaction::PERIOD_CUSTOM ? $period->start?->toDateString() : null,
            'customEndDate' => $period->key === Transaction::PERIOD_CUSTOM ? $period->end?->toDateString() : null,
            'periodOptions' => Transaction::periodOptions(),
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $this->authorize('create', Transaction::class);

        $data = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($data, $user): void {
            $category = $this->categories->reuseOrCreate($user, $data['type'], $data['category_name']);

            $user->transactions()->create([
                'type' => $data['type'],
                'amount' => $data['amount'],
                'date' => $data['date'],
                'category_id' => $category->id,
            ]);
        });

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transação criada com sucesso.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('transactions.edit', [
            'transaction' => $transaction,
            'categorySuggestions' => $this->categories->suggestions($request->user()),
            'today' => FinancialCalendar::today()->toDateString(),
        ]);
    }

    public function update(StoreTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $data = $request->validated();
        DB::transaction(function () use ($data, $request, $transaction): void {
            $category = $this->categories->reuseOrCreate(
                $request->user(),
                $data['type'],
                $data['category_name'],
                $transaction->category_id,
            );

            $transaction->update([
                'type' => $data['type'],
                'amount' => $data['amount'],
                'date' => $data['date'],
                'category_id' => $category->id,
            ]);
        });

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transação atualizada com sucesso.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transação excluída com sucesso.');
    }
}
