<x-app-layout>
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6">
        <section aria-labelledby="invalid-period-title" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 id="invalid-period-title" class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $filterErrors->hasAny(['category', 'amount']) ? 'Corrija os campos da busca' : 'Corrija as datas do filtro' }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">O filtro não foi aplicado. Corrija os campos indicados para ver os resultados.</p>

            <form method="GET" action="{{ route($filterRoute) }}" class="mt-6 space-y-5">
                <input type="hidden" name="period" value="{{ $filterPeriod }}">
                @if ($expenseFocus)
                    <input type="hidden" name="focus" value="{{ $expenseFocus->value }}">
                @endif

                @if ($historyFields)
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($historyFields as $field => [$label, $value])
                            <div>
                                <x-input-label :for="$field" :value="$label" />
                                <x-text-input type="text" :id="$field" :name="$field" :value="$value"
                                    :inputmode="$field === 'amount' ? 'decimal' : 'text'"
                                    class="mt-1 block w-full"
                                    :aria-invalid="$filterErrors->has($field) ? 'true' : 'false'"
                                    :aria-describedby="$filterErrors->has($field) ? $field.'-error' : null" />
                                @if ($filterErrors->has($field))
                                    <p id="{{ $field }}-error" class="mt-2 text-sm font-medium text-red-700 dark:text-red-400">{{ $filterErrors->first($field) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($filterPeriod === 'custom')
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['start_date' => ['Data inicial', $startDate], 'end_date' => ['Data final', $endDate]] as $field => [$label, $value])
                            <div>
                                <x-input-label :for="$field" :value="$label" />
                                <x-text-input type="date" :id="$field" :name="$field" :value="$value" min="1000-01-01" max="9998-12-31"
                                    class="mt-1 block w-full"
                                    aria-invalid="{{ $filterErrors->has($field) ? 'true' : 'false' }}"
                                    :aria-describedby="$filterErrors->has($field) ? $field.'-error' : null" />
                                @if ($filterErrors->has($field))
                                    <p id="{{ $field }}-error" class="mt-2 text-sm font-medium text-red-700 dark:text-red-400">{{ $filterErrors->first($field) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-4">
                    <x-primary-button>Aplicar filtro</x-primary-button>
                    <a href="{{ route($filterRoute, $expenseFocus ? ['focus' => $expenseFocus->value] : []) }}" class="text-sm font-medium text-slate-700 underline dark:text-slate-300">Voltar sem filtro de período</a>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
