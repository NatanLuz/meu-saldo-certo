<x-app-layout>
    <div class="py-6 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-7 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-200/90 bg-white p-4 shadow-[0_12px_28px_rgba(15,23,42,0.08)] dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <form method="GET" action="{{ route('transactions.index') }}" id="period-filter-form" class="space-y-4">
                    @if ($expenseFocus)
                        <input type="hidden" name="focus" value="{{ $expenseFocus->value }}">
                    @endif
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <div class="space-y-1">
                            <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-slate-400">Buscar lançamentos</p>
                            <h3 class="text-sm font-semibold text-gray-800 dark:text-slate-100">Combine período, categoria e valor</h3>
                        </div>

                        <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-end lg:w-auto lg:justify-end">
                            <div class="w-full sm:w-60">
                                <label for="period" class="block text-xs uppercase tracking-wide text-gray-500 dark:text-slate-400">Período</label>
                                <select id="period" name="period" class="mt-2 h-10 w-full rounded-xl border border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:border-green-500 dark:focus:ring-green-900/50" onchange="window.toggleCustomPeriodFields(this.value)">
                                    @foreach ($periodOptions as $periodValue => $periodLabel)
                                        <option value="{{ $periodValue }}" @selected($selectedPeriod === $periodValue)>{{ $periodLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="history-category" value="Nome da categoria" />
                            <x-text-input id="history-category" name="category" :value="$categorySearch" maxlength="80"
                                placeholder="Ex.: Educação" class="mt-1 block min-w-0 w-full" />
                        </div>
                        <div>
                            <x-input-label for="history-amount" value="Valor exato (R$)" />
                            <x-text-input id="history-amount" name="amount" :value="$amountSearch" inputmode="decimal" maxlength="13"
                                placeholder="Ex.: 80,20" class="mt-1 block min-w-0 w-full" />
                        </div>
                    </div>

                    <div id="custom-period-fields" class="{{ $selectedPeriod === 'custom' ? 'grid' : 'hidden' }} grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="start_date" class="block text-xs uppercase tracking-wide text-gray-500 dark:text-slate-400">Data Inicial</label>
                            <input id="start_date" name="start_date" type="date" value="{{ $customStartDate }}" class="mt-2 h-10 w-full rounded-xl border border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:border-green-500 dark:focus:ring-green-900/50">
                        </div>

                        <div>
                            <label for="end_date" class="block text-xs uppercase tracking-wide text-gray-500 dark:text-slate-400">Data Final</label>
                            <input id="end_date" name="end_date" type="date" value="{{ $customEndDate }}" class="mt-2 h-10 w-full rounded-xl border border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:border-green-500 dark:focus:ring-green-900/50">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <button type="submit" class="h-10 rounded-xl border border-green-700 bg-green-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-200">Aplicar</button>
                        @if ($categorySearch !== null || $amountSearch !== null)
                            <a href="{{ route('transactions.index', array_filter([
                                'period' => $selectedPeriod,
                                'start_date' => $customStartDate,
                                'end_date' => $customEndDate,
                                'focus' => $expenseFocus?->value,
                            ])) }}" class="inline-block text-sm font-semibold text-emerald-800 underline dark:text-emerald-300">Limpar busca</a>
                        @endif
                    </div>
                </form>
            </div>

            @if (session('status'))
                <div class="rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 shadow-sm dark:border-green-800 dark:bg-green-950/50 dark:text-green-300">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-sm dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200/90 bg-white p-4 shadow-[0_12px_28px_rgba(15,23,42,0.08)] dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <h3 id="nova-transacao" class="mb-5 text-lg font-semibold text-gray-800 dark:text-slate-100">{{ $expensePreset ? 'Registrar despesa: '.$expensePreset->label() : 'Nova Transação' }}</h3>

                <form method="POST" data-category-form action="{{ route('transactions.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5 xl:items-end xl:gap-6">
                    @csrf

                    <div class="w-full">
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-slate-300">Tipo</label>
                        <select id="type" name="type" @class([
                            'mt-2 h-10 block w-full rounded-xl border bg-white px-3 text-sm text-gray-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-green-100 dark:bg-slate-950 dark:text-slate-100',
                            'border-gray-300 focus:border-green-500 focus:ring-green-100 dark:border-slate-700 dark:focus:border-green-500 dark:focus:ring-green-900/50' => ! $errors->has('type'),
                            'border-red-300 ring-2 ring-red-100 focus:border-red-400 focus:ring-red-100 dark:border-red-800 dark:ring-red-950 dark:focus:border-red-600 dark:focus:ring-red-950' => $errors->has('type'),
                        ]) required aria-invalid="@error('type') true @else false @enderror" aria-describedby="type-error">
                            <option value="income" @selected(old('type') === 'income')>Receita</option>
                            <option value="expense" @selected(old('type', $expensePreset ? 'expense' : null) === 'expense')>Despesa</option>
                        </select>
                        @error('type')
                            <p id="type-error" class="mt-1 text-sm font-medium text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="w-full">
                        <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-slate-300">Valor</label>
                        <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" @class([
                            'mt-2 h-10 block w-full rounded-xl border bg-white px-3 text-sm text-gray-900 shadow-sm focus:outline-none focus:ring-2 placeholder:text-gray-400 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500',
                            'border-gray-300 focus:border-green-500 focus:ring-green-100 dark:border-slate-700 dark:focus:border-green-500 dark:focus:ring-green-900/50' => ! $errors->has('amount'),
                            'border-red-300 ring-2 ring-red-100 focus:border-red-400 focus:ring-red-100 dark:border-red-800 dark:ring-red-950 dark:focus:border-red-600 dark:focus:ring-red-950' => $errors->has('amount'),
                        ]) placeholder="Ex: Digite o valor da transação" required aria-invalid="@error('amount') true @else false @enderror" aria-describedby="amount-error">
                        @error('amount')
                            <p id="amount-error" class="mt-1 text-sm font-medium text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="w-full">
                        <label for="date" class="block text-sm font-medium text-gray-700 dark:text-slate-300">Data</label>
                        <input id="date" name="date" type="date" value="{{ old('date', $newTransactionDate) }}" @class([
                            'mt-2 h-10 block w-full rounded-xl border bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 text-gray-900 dark:bg-slate-950 dark:text-slate-100',
                            'border-gray-300 focus:border-green-500 focus:ring-green-100 dark:border-slate-700 dark:focus:border-green-500 dark:focus:ring-green-900/50' => ! $errors->has('date'),
                            'border-red-300 ring-2 ring-red-100 focus:border-red-400 focus:ring-red-100 dark:border-red-800 dark:ring-red-950 dark:focus:border-red-600 dark:focus:ring-red-950' => $errors->has('date'),
                        ]) required aria-invalid="@error('date') true @else false @enderror" aria-describedby="date-error">
                        @error('date')
                            <p id="date-error" class="mt-1 text-sm font-medium text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="w-full">
                        <label for="category_name" class="block text-sm font-medium text-gray-700 dark:text-slate-300">Categoria</label>
                        <input id="category_name" name="category_name" type="text" list="category-options-{{ old('type', $expensePreset ? 'expense' : 'income') === 'expense' ? 'expense' : 'income' }}" maxlength="80" value="{{ old('category_name', $expensePreset?->label()) }}" placeholder="Ex: Academia, Lazer, Streaming" @class([
                            'mt-2 h-10 block w-full rounded-xl border bg-white px-3 text-sm text-gray-900 shadow-sm focus:outline-none focus:ring-2 placeholder:text-gray-400 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500',
                            'border-gray-300 focus:border-green-500 focus:ring-green-100 dark:border-slate-700 dark:focus:border-green-500 dark:focus:ring-green-900/50' => ! $errors->has('category_name'),
                            'border-red-300 ring-2 ring-red-100 focus:border-red-400 focus:ring-red-100 dark:border-red-800 dark:ring-red-950 dark:focus:border-red-600 dark:focus:ring-red-950' => $errors->has('category_name'),
                        ]) required aria-invalid="@error('category_name') true @else false @enderror" aria-describedby="category-name-error">
                        <x-category-options :suggestions="$categorySuggestions" />
                        @error('category_name')
                            <p id="category-name-error" class="mt-1 text-sm font-medium text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="w-full sm:col-span-2 xl:col-span-1">
                        <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-xl border border-green-700 bg-green-600 px-4 text-sm font-semibold uppercase tracking-wide text-white shadow-sm transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-200 focus:ring-offset-2 xl:w-auto">
                            Nova Transação
                        </button>
                    </div>
                </form>
            </div>


            <div class="overflow-hidden rounded-xl border border-gray-200/90 bg-white p-4 shadow-[0_12px_28px_rgba(15,23,42,0.08)] dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-slate-100">{{ $expenseFocus ? 'Despesas: '.$expenseFocus->label() : 'Suas Transações' }}</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('transactions.export', array_filter([
                            'period' => $selectedPeriod,
                            'start_date' => $customStartDate,
                            'end_date' => $customEndDate,
                            'focus' => $expenseFocus?->value,
                            'category' => $categorySearch,
                            'amount' => $amountSearch,
                        ], fn ($value) => $value !== null)) }}" class="inline-flex min-h-10 items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-700 dark:text-emerald-300 dark:hover:bg-slate-800">Exportar CSV</a>
                        <a href="{{ route('transactions.import') }}" class="inline-flex min-h-10 items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-700 dark:text-emerald-300 dark:hover:bg-slate-800">Prévia de importação CSV</a>
                    </div>
                </div>
                @if ($expenseFocus)
                    <a href="{{ route('transactions.index', array_filter(['period' => $selectedPeriod, 'start_date' => $customStartDate, 'end_date' => $customEndDate, 'category' => $categorySearch, 'amount' => $amountSearch], fn ($value) => $value !== null)) }}" class="mb-4 inline-block text-sm font-semibold text-emerald-700 underline dark:text-emerald-300">Limpar atalho de categoria</a>
                @endif

                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-slate-700">
                    <table class="min-w-[640px] divide-y divide-gray-200 text-sm sm:min-w-full">
                        <thead class="bg-gray-50 dark:bg-slate-950">
                            <tr>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-slate-400 sm:px-4">Data</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-slate-400 sm:px-4">Tipo</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-slate-400 sm:px-4">Categoria</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-slate-400 sm:px-4">Valor</th>
                                <th class="px-3 py-3 sm:px-4"></th>
                            </tr>
                        </thead>
                        <tbody id="transactions-table-body" class="divide-y divide-gray-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                            @forelse ($transactions as $transaction)
                                <tr class="transition-colors odd:bg-white even:bg-gray-50 hover:bg-gray-100 dark:odd:bg-slate-900 dark:even:bg-slate-900/60 dark:hover:bg-slate-800">
                                    <td class="whitespace-nowrap px-3 py-3 text-sm text-gray-700 dark:text-slate-300 sm:px-4">{{ optional($transaction->date)->format('d/m/Y') ?? $transaction->created_at->format('d/m/Y') }}</td>
                                    <td class="px-3 py-3 text-sm sm:px-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $transaction->type === 'income' ? 'bg-green-100 text-green-700 dark:bg-green-950/70 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-950/70 dark:text-red-300' }}">
                                            {{ $transaction->type === 'income' ? 'Receita' : 'Despesa' }}
                                        </span>
                                    </td>
                                    <td class="max-w-40 break-words px-3 py-3 text-sm text-gray-800 dark:text-slate-200 sm:max-w-56 sm:px-4">{{ $transaction->category->name }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right text-sm font-semibold sm:px-4 {{ $transaction->type === 'income' ? 'text-green-700' : 'text-red-700' }}">
                                        {{ formatCurrency($transaction->amount) }}
                                    </td>
                                    <td class="px-3 py-3 text-right sm:px-4">
                                        <div class="inline-flex flex-col items-stretch gap-2 sm:flex-row sm:items-center">
                                            <a href="{{ route('transactions.edit', $transaction) }}" class="inline-flex items-center rounded-md border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800 dark:focus:ring-slate-700">
                                                Editar
                                            </a>

                                            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-md border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200 dark:border-red-900 dark:bg-slate-950 dark:text-red-400 dark:hover:bg-red-950/50 dark:focus:ring-red-900" onclick="return confirm('Tem certeza que deseja excluir esta transação?')">
                                                    Excluir
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr id="transactions-empty-row">
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-slate-400">{{ $selectedPeriod === 'all' && ! $expenseFocus ? 'Nenhuma transação cadastrada ainda.' : 'Nenhuma transação encontrada para os filtros selecionados.' }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        window.toggleCustomPeriodFields = function (periodValue) {
            const customFields = document.getElementById('custom-period-fields');

            if (!customFields) {
                return;
            }

            if (periodValue === 'custom') {
                customFields.classList.remove('hidden');
                return;
            }

            customFields.classList.add('hidden');
            document.getElementById('period-filter-form')?.submit();
        };

    </script>
</x-app-layout>
