<x-app-layout>
    <div class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 sm:py-10">
        <section class="rounded-xl border border-gray-200 bg-white p-4 text-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 sm:p-6">
            <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-emerald-800 underline dark:text-emerald-300">Voltar aos lançamentos</a>
            <h1 class="mt-3 text-2xl font-semibold">Prévia de importação CSV</h1>
            <p id="csv-help" class="mt-2 max-w-prose text-sm text-slate-600 dark:text-slate-300">
                Envie um CSV exportado pelo Meu Saldo Certo (até 256 KB e 1.000 registros).
                Esta etapa mostra o que foi reconhecido, sem salvar lançamentos ou categorias.
            </p>

            <form method="POST" action="{{ route('transactions.import.preview') }}" enctype="multipart/form-data" class="mt-5 flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-0 max-w-full">
                    <label for="csv" class="block text-sm font-semibold">Arquivo CSV</label>
                    <input id="csv" name="csv" type="file" accept=".csv,text/csv" required
                        aria-describedby="csv-help{{ $error ? ' csv-error' : '' }}" @if ($error) aria-invalid="true" @endif
                        class="mt-1 block max-w-full rounded-lg border border-slate-400 p-2 text-sm dark:border-slate-600">
                </div>
                <button type="submit" class="min-h-10 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    Gerar prévia
                </button>
            </form>
            @if ($error)
                <p id="csv-error" role="alert" class="mt-3 text-sm font-semibold text-red-800 dark:text-red-300">{{ $error }}</p>
            @endif
        </section>

        @if ($rows !== null)
            <section aria-labelledby="preview-title" class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 text-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 sm:p-6">
                <h2 id="preview-title" class="text-lg font-semibold">Resultado da prévia</h2>
                @if ($rows === [])
                    <p class="mt-2 text-sm">O CSV contém apenas o cabeçalho. Não há lançamentos para conferir.</p>
                @else
                    <p class="mt-2 text-sm">{{ count($rows) - $invalidCount - $warningCount }} sem avisos · {{ $warningCount }} para revisar · {{ $invalidCount }} com erro</p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Registros iguais podem ser legítimos. Nenhum registro foi descartado como duplicata e nada foi salvo.</p>
                    <div role="region" aria-label="Registros do CSV" tabindex="0" class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-slate-700">
                        <table class="min-w-[580px] w-full text-left text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-950">
                                <tr>
                                    <th scope="col" class="p-2">Registro</th>
                                    <th scope="col" class="p-2">Data</th>
                                    <th scope="col" class="p-2">Tipo</th>
                                    <th scope="col" class="p-2">Categoria</th>
                                    <th scope="col" class="p-2">Valor</th>
                                    <th scope="col" class="p-2">Situação</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-slate-700">
                                @foreach ($rows as $row)
                                    <tr class="align-top">
                                        <th scope="row" class="p-2 font-normal">{{ $row['number'] }}</th>
                                        <td class="whitespace-nowrap p-2">{{ $row['date'] ? implode('/', array_reverse(explode('-', $row['date']))) : '—' }}</td>
                                        <td class="p-2">{{ match ($row['type']) { 'income' => 'Receita', 'expense' => 'Despesa', default => '—' } }}</td>
                                        <td class="max-w-48 break-words p-2">{{ $row['category'] ?? '—' }}</td>
                                        <td class="whitespace-nowrap p-2">
                                            @if ($row['amount'] !== null)
                                                @php([$integer, $cents] = explode('.', $row['amount']))
                                                R$ {{ strrev(implode('.', str_split(strrev($integer), 3))) }},{{ $cents }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="p-2">
                                            @if ($row['errors'] !== [])
                                                <ul class="text-red-800 dark:text-red-300">
                                                    @foreach ($row['errors'] as $message)
                                                        <li>{{ $message }}</li>
                                                    @endforeach
                                                </ul>
                                            @elseif ($row['warnings'] === [])
                                                Sem avisos
                                            @endif
                                            @if ($row['warnings'] !== [])
                                                <ul class="text-amber-900 dark:text-amber-300">
                                                    @foreach ($row['warnings'] as $message)
                                                        <li>{{ $message }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
