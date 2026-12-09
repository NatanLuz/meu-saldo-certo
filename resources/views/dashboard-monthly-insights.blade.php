@php
    $formatPercent = static fn (float $value): string => $value > 0 && $value < 0.05
        ? 'menos de 0,1%'
        : number_format($value, 1, ',', '.').'%';
@endphp

<section aria-labelledby="insights-gastos-titulo" class="mt-5 rounded-lg border border-slate-200 p-4 dark:border-slate-700">
    <h3 id="insights-gastos-titulo" class="font-semibold text-slate-900 dark:text-slate-100">O que mudou nos gastos</h3>

    <div class="mt-3 grid gap-4 text-sm text-slate-600 dark:text-slate-300 sm:grid-cols-2">
        <div class="min-w-0">
            <h4 class="font-semibold text-slate-900 dark:text-slate-100">Comparação com o mês anterior</h4>
            <p class="mt-1">
                @if ($insights['changePercent'] === null)
                    @if ($insights['current'] > 0)
                        Você gastou {{ formatCurrency($insights['current'] / 100) }}. Não houve despesas no período anterior para calcular a variação.
                    @else
                        Nenhuma despesa nos dois períodos comparados.
                    @endif
                @elseif ($insights['delta'] === 0)
                    O total de despesas ficou igual ao do período anterior.
                @else
                    Seus gastos {{ $insights['delta'] > 0 ? 'aumentaram' : 'diminuíram' }} {{ $formatPercent($insights['changePercent']) }}: uma diferença de {{ formatCurrency(abs($insights['delta']) / 100) }} nos mesmos dias.
                @endif
            </p>
        </div>

        <div class="min-w-0">
            <h4 class="font-semibold text-slate-900 dark:text-slate-100">Maior categoria de despesa neste mês</h4>
            <p class="mt-1 break-words">
                @if ($insights['topCategory'] !== null)
                    <strong class="text-slate-900 dark:text-slate-100">{{ $insights['topCategory']['label'] }}</strong> somou {{ formatCurrency($insights['topCategory']['amount'] / 100) }}, ou {{ $formatPercent($insights['topCategory']['sharePercent']) }} das despesas deste período.
                @else
                    Nenhuma despesa no período deste mês.
                @endif
            </p>
        </div>
    </div>
</section>
