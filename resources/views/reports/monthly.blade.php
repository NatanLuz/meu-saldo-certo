<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Relatório mensal | Meu Saldo Certo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 15mm; }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-900 print:bg-white print:text-black">
    <main class="mx-auto max-w-3xl px-4 py-6 sm:px-8 print:max-w-none print:p-0">
        <div class="mb-4 space-y-2 print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a class="py-2 text-sm font-semibold text-emerald-800 underline" href="{{ $dashboardUrl }}">Voltar ao comparativo</a>
                <button hidden type="button" data-print-report class="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">
                    Imprimir / salvar PDF
                </button>
            </div>
            <p class="text-sm text-slate-600">Na janela de impressão do navegador, escolha “Salvar como PDF” para baixar uma cópia.</p>
        </div>

        <article class="space-y-6 rounded-xl border border-slate-200 bg-white p-4 sm:p-8 print:border-0 print:p-0">
            <header class="space-y-2 print:break-inside-avoid">
                <p class="text-sm font-semibold text-emerald-800 print:text-black">Meu Saldo Certo</p>
                <h1 class="text-2xl font-bold">Relatório mensal comparativo</h1>
                <p class="text-sm">O relatório compara os mesmos dias deste mês e do anterior. Não é um fechamento do mês inteiro.</p>
            </header>

            @if (! $report['hasEntries'])
                <p>Nenhum lançamento nos dois períodos comparados.</p>
            @endif

            <section aria-labelledby="resumo-periodos">
                <h2 id="resumo-periodos" class="mb-2 text-lg font-semibold">Resumo dos períodos</h2>
                <div class="grid gap-3 sm:grid-cols-2 print:grid-cols-2">
                    @foreach (['current' => 'Este mês', 'previous' => 'Mês anterior'] as $key => $heading)
                        @php($dates = $report[$key.'Dates'])
                        <div class="rounded-lg border border-slate-300 p-3 print:break-inside-avoid">
                            <h3 class="font-semibold">{{ $heading }}</h3>
                            <p class="text-sm">{{ $dates[0] }} a {{ $dates[1] }}</p>
                            <dl class="mt-2 space-y-1 text-sm">
                                @foreach (['income' => 'Receitas', 'expense' => 'Despesas', 'balance' => 'Saldo do período'] as $metric => $label)
                                    <div class="flex flex-wrap justify-between gap-x-2">
                                        <dt>{{ $label }}</dt>
                                        <dd class="font-semibold tabular-nums">{{ formatCurrency($report[$key][$metric] / 100) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                </div>

                @if ($report['hasEntries'])
                    <p class="mt-3 text-sm print:break-inside-avoid">
                        @if ($report['balanceDelta'] !== 0)
                            O saldo do período ficou {{ formatCurrency(abs($report['balanceDelta']) / 100) }}
                            {{ $report['balanceDelta'] > 0 ? 'maior' : 'menor' }} que no mês anterior.
                        @else
                            O saldo do período ficou igual ao do mês anterior.
                        @endif
                    </p>
                @endif
            </section>

            @if ($report['hasEntries'])
                <section aria-labelledby="categorias-relatorio" class="print:break-inside-avoid">
                    <h2 id="categorias-relatorio" class="mb-2 text-lg font-semibold">Categorias com mais gastos neste período</h2>
                    @if ($report['topExpenses'])
                        <table class="w-full table-fixed text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-300">
                                    <th scope="col" class="py-2 pr-1">Categoria</th>
                                    <th scope="col" class="w-[30%] py-2 text-right">Este mês</th>
                                    <th scope="col" class="w-[30%] py-2 pl-1 text-right">Mês anterior</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['topExpenses'] as $category)
                                    <tr class="border-b border-slate-200">
                                        <th scope="row" class="break-words py-2 pr-1 font-medium">{{ $category['label'] }}</th>
                                        <td class="break-words py-2 text-right tabular-nums">{{ formatCurrency($category['current'] / 100) }}</td>
                                        <td class="break-words py-2 pl-1 text-right tabular-nums">{{ formatCurrency($category['previous'] / 100) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-sm">Nenhuma despesa no período deste mês.</p>
                    @endif
                </section>
            @endif
        </article>
    </main>
</body>
</html>
