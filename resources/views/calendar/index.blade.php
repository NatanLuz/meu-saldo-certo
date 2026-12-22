<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">Calendário financeiro</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Veja em quais dias houve movimentação e confira o que entrou e saiu.</p>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900 sm:p-5" aria-labelledby="calendar-month">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-2">
                    <h2 id="calendar-month" class="text-lg font-semibold capitalize text-slate-900 dark:text-slate-100">{{ $monthLabel }}</h2>
                    <nav class="flex flex-wrap gap-x-4 gap-y-1 text-sm font-medium text-emerald-800 dark:text-emerald-300" aria-label="Navegar pelos meses">
                        @if ($previousMonth)
                            <a class="inline-flex min-h-10 items-center underline" href="{{ route('calendar.index', ['month' => $previousMonth]) }}">Mês anterior</a>
                        @endif
                        @if ($month !== $currentMonth)
                            <a class="inline-flex min-h-10 items-center underline" href="{{ route('calendar.index') }}">Mês atual</a>
                        @endif
                        @if ($nextMonth)
                            <a class="inline-flex min-h-10 items-center underline" href="{{ route('calendar.index', ['month' => $nextMonth]) }}">Próximo mês</a>
                        @endif
                    </nav>
                </div>
                <form method="GET" action="{{ route('calendar.index') }}">
                    <x-input-label for="calendar-month-picker" value="Ir para um mês" />
                    <div class="mt-1 flex flex-wrap gap-2">
                        <x-text-input id="calendar-month-picker" type="month" name="month" :value="$month" min="1000-01" max="9998-12" class="min-w-0" required />
                        <x-secondary-button type="submit">Ver mês</x-secondary-button>
                    </div>
                </form>
            </div>

            <dl class="grid gap-2 sm:grid-cols-3" aria-label="Resumo do mês">
                @foreach (['Receitas' => $totals['income'], 'Despesas' => $totals['expense'], 'Resultado do mês' => $totals['income'] - $totals['expense']] as $label => $cents)
                    <div class="rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800">
                        <dt class="text-xs font-medium text-slate-600 dark:text-slate-300">{{ $label }}</dt>
                        <dd class="font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ formatCurrency($cents / 100) }}</dd>
                    </div>
                @endforeach
            </dl>

            <a href="{{ route('dashboard', $dashboardRange).'#financeChart' }}" class="inline-flex min-h-10 items-center text-sm font-medium text-emerald-800 underline dark:text-emerald-300">
                Ver gráfico deste mês
            </a>

            <p class="text-sm text-slate-600 dark:text-slate-300">Os dias com lançamentos têm um link para o resumo abaixo.</p>
            <table class="w-full table-fixed border-collapse text-center text-xs text-slate-700 dark:text-slate-200 sm:text-sm" aria-labelledby="calendar-month">
                <thead>
                    <tr>
                        @foreach (['Seg' => 'Segunda-feira', 'Ter' => 'Terça-feira', 'Qua' => 'Quarta-feira', 'Qui' => 'Quinta-feira', 'Sex' => 'Sexta-feira', 'Sáb' => 'Sábado', 'Dom' => 'Domingo'] as $short => $label)
                            <th scope="col" class="py-2 font-medium" aria-label="{{ $label }}">{{ $short }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($weeks as $week)
                        <tr>
                            @foreach ($week as $date)
                                <td class="border border-slate-200 dark:border-slate-700">
                                    @if ($date !== null)
                                        @php
                                            $number = (int) substr($date, -2);
                                            $activity = $days[$date] ?? null;
                                        @endphp
                                        @if ($activity)
                                            <a href="#dia-{{ $date }}" class="flex min-h-11 flex-col items-center justify-center bg-emerald-50 font-semibold text-emerald-900 hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-100 dark:hover:bg-emerald-900"
                                               aria-label="Dia {{ $number }}: {{ $activity['count'] }} {{ $activity['count'] === 1 ? 'lançamento' : 'lançamentos' }}">
                                                <time datetime="{{ $date }}" aria-current="{{ $date === $today ? 'date' : 'false' }}" class="underline">{{ $number }}</time>
                                                <span aria-hidden="true" class="hidden text-xs font-normal lg:inline">{{ $activity['count'] }} {{ $activity['count'] === 1 ? 'lançamento' : 'lançamentos' }}</span>
                                            </a>
                                        @else
                                            <time datetime="{{ $date }}" aria-current="{{ $date === $today ? 'date' : 'false' }}" class="flex min-h-11 items-center justify-center {{ $date === $today ? 'font-bold ring-1 ring-inset ring-emerald-500' : '' }}">{{ $number }}</time>
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="space-y-3" aria-labelledby="calendar-days">
            <h2 id="calendar-days" class="text-lg font-semibold text-slate-900 dark:text-slate-100">Movimentações por dia</h2>
            @forelse ($days as $date => $activity)
                @php($dayLabel = substr($date, 8, 2).'/'.substr($date, 5, 2).'/'.substr($date, 0, 4))
                <article id="dia-{{ $date }}" tabindex="-1" class="flex scroll-mt-4 flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 target:border-emerald-500 dark:border-slate-700 dark:bg-slate-900">
                    <div>
                        <h3 class="font-semibold text-slate-900 dark:text-slate-100"><time datetime="{{ $date }}">{{ $dayLabel }}</time></h3>
                        <dl class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm tabular-nums text-slate-700 dark:text-slate-200">
                            <div><dt class="inline">Receitas:</dt> <dd class="inline">{{ formatCurrency($activity['income'] / 100) }}</dd></div>
                            <div><dt class="inline">Despesas:</dt> <dd class="inline">{{ formatCurrency($activity['expense'] / 100) }}</dd></div>
                        </dl>
                    </div>
                    <a href="{{ route('transactions.index', ['period' => 'custom', 'start_date' => $date, 'end_date' => $date]) }}" class="inline-flex min-h-10 items-center text-sm font-medium text-emerald-800 underline dark:text-emerald-300">
                        Ver lançamentos<span class="sr-only"> de {{ $dayLabel }}</span>
                    </a>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Nenhum lançamento neste mês.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
