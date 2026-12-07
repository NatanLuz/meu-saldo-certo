<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseFocus;
use App\Http\Requests\StoreTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\TransactionPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Transaction::class);

        $user = $request->user();
        // O periodo e normalizado no model para impedir filtros invalidos na URL
        // e manter o mesmo comportamento independentemente do estado do frontend.
        $period = TransactionPeriod::fromRequest($request);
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
            $category = Category::query()->create([
                'user_id' => $user->id,
                'name' => $data['category_name'],
                'type' => $data['type'],
            ]);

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
        ]);
    }

    public function update(StoreTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $data = $request->validated();
        DB::transaction(function () use ($data, $request, $transaction): void {
            $category = Category::query()->create([
                'user_id' => $request->user()->id,
                'name' => $data['category_name'],
                'type' => $data['type'],
            ]);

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
