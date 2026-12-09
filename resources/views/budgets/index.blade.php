<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">Orçamentos por categoria</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Defina quanto quer gastar e acompanhe os lançamentos do mês.</p>
    </x-slot>

    <div class="mx-auto grid max-w-7xl min-w-0 gap-5 px-4 py-6 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:px-8">
        <div class="min-w-0 space-y-5">
            @if (session('status'))
                <p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-100">{{ session('status') }}</p>
            @endif

            <form method="GET" action="{{ route('budgets.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                <x-input-label for="budget-month" value="Mês do orçamento" />
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <x-text-input id="budget-month" name="month" type="month" :value="$month" min="1000-01" max="9998-12" required class="min-w-0 flex-1" />
                    <x-secondary-button type="submit">Ver mês</x-secondary-button>
                </div>
            </form>

            <form id="budget-editor" method="POST" action="{{ route('budgets.store') }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">

                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-slate-100">{{ $editing ? 'Editar limite' : 'Definir limite' }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Use o mesmo nome da categoria dos seus lançamentos. Salvar novamente atualiza o limite deste mês.</p>
                    <x-input-error :messages="$errors->get('month')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="budget-category" value="Categoria da despesa" />
                    <x-text-input id="budget-category" name="category_name" type="text" :value="$editing?->category_name ?? (is_string(old('category_name')) ? old('category_name') : '')" :readonly="$editing !== null"
                        list="budget-category-options" placeholder="Ex.: Academia" required maxlength="80" class="mt-2 block w-full"
                        aria-describedby="budget-category-error" :aria-invalid="$errors->has('category_name') ? 'true' : 'false'" />
                    <datalist id="budget-category-options">
                        @foreach ($categoryOptions as $category)
                            <option value="{{ $category }}"></option>
                        @endforeach
                    </datalist>
                    <x-input-error id="budget-category-error" :messages="$errors->get('category_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="budget-limit" value="Limite em reais" />
                    <x-text-input id="budget-limit" name="limit" type="text" inputmode="decimal" :value="is_string(old('limit')) ? old('limit') : ($editing ? number_format($editing->limit_cents / 100, 2, ',', '') : '')"
                        placeholder="Ex.: 250,00" required maxlength="13" class="mt-2 block w-full"
                        aria-describedby="budget-limit-error" :aria-invalid="$errors->has('limit') ? 'true' : 'false'" />
                    <x-input-error id="budget-limit-error" :messages="$errors->get('limit')" class="mt-2" />
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-primary-button>Salvar limite</x-primary-button>
                    @if ($editing)
                        <a href="{{ route('budgets.index', ['month' => $month]) }}" class="text-sm font-medium text-slate-700 underline dark:text-slate-300">Cancelar edição</a>
                    @endif
                </div>
            </form>
        </div>

        <section class="min-w-0 space-y-4" aria-labelledby="budget-month-title">
            <h2 id="budget-month-title" class="text-lg font-semibold capitalize text-slate-900 dark:text-slate-100">{{ $monthLabel }}</h2>
            @forelse ($budgets as $budget)
                @php
                    $spent = $spending[$budget->category_key] ?? 0;
                    $limit = $budget->limit_cents;
                    $difference = $limit - $spent;
                @endphp
                <article aria-labelledby="budget-name-{{ $budget->id }}" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h3 id="budget-name-{{ $budget->id }}" class="min-w-0 break-words font-semibold text-slate-900 dark:text-slate-100">{{ $budget->category_name }}</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('budgets.index', ['month' => $month, 'edit' => $budget->id]) }}#budget-editor" aria-label="Editar limite de {{ $budget->category_name }}" class="rounded px-2 py-1 text-sm font-semibold text-emerald-800 underline focus-visible:outline dark:text-emerald-300">Editar limite</a>
                            <form method="POST" action="{{ route('budgets.destroy', $budget) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Remover limite de {{ $budget->category_name }}" class="rounded px-2 py-1 text-sm font-semibold text-slate-600 underline focus-visible:outline dark:text-slate-300">Remover limite</button>
                            </form>
                        </div>
                    </div>
                    <p class="text-sm font-medium tabular-nums text-slate-700 dark:text-slate-200">{{ formatCurrency($spent / 100) }} de {{ formatCurrency($limit / 100) }}</p>
                    <progress class="block h-3 w-full accent-emerald-700" max="{{ $limit }}" value="{{ min($spent, $limit) }}" aria-label="Limite usado em {{ $budget->category_name }}"></progress>
                    @if ($difference < 0)
                        <p class="text-sm font-semibold text-red-800 dark:text-red-300">Acima do limite em {{ formatCurrency(abs($difference) / 100) }}.</p>
                    @elseif ($difference === 0)
                        <p class="text-sm font-medium text-slate-700 dark:text-slate-200">Limite atingido.</p>
                    @else
                        <p class="text-sm text-slate-600 dark:text-slate-300">Restam {{ formatCurrency($difference / 100) }} no limite.</p>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-600 dark:border-slate-700 dark:text-slate-300">Nenhum limite para este mês. Defina o primeiro para acompanhar suas despesas.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
