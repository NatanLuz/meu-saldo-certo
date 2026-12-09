<section aria-labelledby="budget-alerts-title" class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="budget-alerts-title" class="font-semibold text-slate-900 dark:text-slate-100">Avisos de orçamento</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Mostra limites deste mês com 80% de uso ou mais, mesmo se o filtro do painel estiver em outro período.</p>
        </div>
        <a href="{{ route('budgets.index', ['month' => $budgetMonth]) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-slate-600 dark:text-emerald-300 dark:hover:bg-slate-800">
            Ver orçamentos deste mês
        </a>
    </div>
    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach (array_slice($budgetAlerts, 0, 4) as $alert)
            <li class="min-w-0 rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700">
                <p class="break-words font-semibold text-slate-900 dark:text-slate-100">{{ $alert['category'] }}</p>
                <p class="mt-1 tabular-nums text-slate-700 dark:text-slate-200">{{ formatCurrency($alert['spent'] / 100) }} de {{ formatCurrency($alert['limit'] / 100) }}</p>
                @if ($alert['status'] === 'over')
                    <p class="mt-1 font-semibold text-red-800 dark:text-red-300">Acima do limite em {{ formatCurrency(($alert['spent'] - $alert['limit']) / 100) }}.</p>
                @elseif ($alert['status'] === 'reached')
                    <p class="mt-1 font-semibold text-amber-900 dark:text-amber-200">Limite atingido.</p>
                @else
                    <p class="mt-1 font-semibold text-amber-900 dark:text-amber-200">Próximo do limite. Restam {{ formatCurrency(($alert['limit'] - $alert['spent']) / 100) }}.</p>
                @endif
            </li>
        @endforeach
    </ul>
    @if (count($budgetAlerts) > 4)
        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Mostrando os 4 limites mais usados de {{ count($budgetAlerts) }} com aviso.</p>
    @endif
</section>
