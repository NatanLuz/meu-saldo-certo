<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">Calendário financeiro</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-3 px-4 py-6 sm:px-6 lg:px-8">
        <p role="alert" class="font-medium text-slate-900 dark:text-slate-100">Mês inválido. Escolha um mês entre janeiro de 1000 e dezembro de 9998.</p>
        <a href="{{ route('calendar.index') }}" class="text-sm font-medium text-emerald-800 underline dark:text-emerald-300">Voltar para o mês atual</a>
    </div>
</x-app-layout>
