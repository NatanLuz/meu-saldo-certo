@php
    $highlights = [
        ['Painel financeiro', 'Veja quanto entrou, quanto saiu e o saldo do período.'],
        ['Filtros por período', 'Encontre seus lançamentos pelas datas que você escolher.'],
        ['Viagens e academia', 'Registre e acompanhe esses gastos com atalhos no painel.'],
    ];
@endphp

<ul class="space-y-3">
    @foreach ($highlights as [$title, $description])
        <li @class([
            'flex items-start gap-3 rounded-2xl border px-4 py-3',
            'border-emerald-300/25 bg-emerald-100/10' => $onDark,
            'border-slate-200 bg-white' => ! $onDark,
        ])>
            <svg aria-hidden="true" @class([
                'mt-0.5 h-5 w-5 shrink-0',
                'text-emerald-200' => $onDark,
                'text-emerald-700' => ! $onDark,
            ]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
            </svg>
            <div>
                <p class="text-sm font-semibold">{{ $title }}</p>
                <p @class(['mt-1 text-sm leading-relaxed', 'text-emerald-50' => $onDark, 'text-slate-600' => ! $onDark])>{{ $description }}</p>
            </div>
        </li>
    @endforeach
</ul>
