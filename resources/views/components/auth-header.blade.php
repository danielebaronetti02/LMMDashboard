@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center space-y-1">
    {{--
        Aggiungiamo le classi di colore esplicite per assicurarci
        che usino la scala 'slate' del tuo tema.
    --}}
    <flux:heading size="xl" class="text-slate-900 dark:text-slate-100 font-bold">
        {{ $title }}
    </flux:heading>

    <flux:subheading class="text-slate-500 dark:text-slate-400">
        {{ $description }}
    </flux:subheading>
</div>
