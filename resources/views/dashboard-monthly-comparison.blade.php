@php
    $comparisonFilters = array_filter([
        'period' => $selectedPeriod,
        'start_date' => $customStartDate,
        'end_date' => $customEndDate,
    ]);
@endphp

<section id="comparativo-mensal" aria-labelledby="comparativo-mensal-titulo" class="scroll-mt-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="comparativo-mensal-titulo" class="text-lg font-semibold text-slate-900 dark:text-slate-100">Comparativo mensal</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Compare os mesmos dias deste mês e do anterior, independentemente do filtro do painel.</p>
        </div>
        <a href="{{ route('dashboard', $monthlyComparison ? $comparisonFilters : $comparisonFilters + ['comparison' => 'monthly']) }}#comparativo-mensal"
            class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-600 dark:text-emerald-300 dark:hover:bg-slate-800">
            {{ $monthlyComparison ? 'Ocultar comparação' : 'Ver comparação mensal' }}
        </a>
    </div>

    @if ($monthlyComparison)
        <a href="{{ route('reports.monthly', $comparisonFilters) }}"
            class="mt-4 inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-600 dark:text-emerald-300 dark:hover:bg-slate-800">
            Abrir relatório para imprimir
        </a>
        <p class="mt-4 text-sm font-medium text-slate-700 dark:text-slate-200">
            @if ($monthlyComparison['days'] === 1)
                Dia 1 de cada mês.
            @else
                De 1 até o dia {{ $monthlyComparison['days'] }} de cada mês.
            @endif
        </p>

        @if (! $monthlyComparison['hasEntries'])
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Nenhum lançamento nos dois períodos comparados.</p>
        @else
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach (['current' => 'Este mês', 'previous' => 'Mês anterior'] as $key => $title)
                    @php($dates = $monthlyComparison[$key.'Dates'])
                    <div class="min-w-0 rounded-lg border border-slate-200 p-4 dark:border-slate-700">
                        <h3 class="font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $dates[0] }} a {{ $dates[1] }}</p>
                        <dl class="mt-4 space-y-2 text-sm">
                            @foreach (['income' => 'Receitas', 'expense' => 'Despesas', 'balance' => 'Saldo do período'] as $metric => $label)
                                <div class="flex flex-wrap justify-between gap-x-3 gap-y-1">
                                    <dt class="text-slate-600 dark:text-slate-300">{{ $label }}</dt>
                                    <dd class="font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ formatCurrency($monthlyComparison[$key][$metric] / 100) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>

            <p class="mt-4 text-sm font-medium text-slate-700 dark:text-slate-200">
                @if ($monthlyComparison['balanceDelta'] !== 0)
                    O saldo do período ficou {{ formatCurrency(abs($monthlyComparison['balanceDelta']) / 100) }}
                    {{ $monthlyComparison['balanceDelta'] > 0 ? 'maior' : 'menor' }} que no mês anterior.
                @else
                    O saldo do período ficou igual ao do mês anterior.
                @endif
            </p>

            @include('dashboard-monthly-insights', ['insights' => $monthlySpendingInsights])

            <h3 class="mt-5 font-semibold text-slate-900 dark:text-slate-100">Onde o gasto mais aumentou</h3>
            @if ($monthlyComparison['increases'])
                <ul class="mt-2 divide-y divide-slate-200 dark:divide-slate-700">
                    @foreach ($monthlyComparison['increases'] as $category)
                        <li class="flex flex-wrap justify-between gap-x-3 gap-y-1 py-2 text-sm">
                            <span class="min-w-0 break-words text-slate-700 dark:text-slate-200">{{ $category['label'] }}</span>
                            <span class="font-semibold tabular-nums text-red-800 dark:text-red-300">+{{ formatCurrency($category['delta'] / 100) }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Nenhuma categoria teve aumento de gastos nesses períodos.</p>
            @endif
        @endif
    @endif
</section>
