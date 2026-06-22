@props(['student', 'sperimentazioneId', 'activeTab'])

<div class="mb-8 space-y-4">
    {{-- INTESTAZIONE FISSA --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                {{ $student->display_name ?: $student->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $student->email ?: 'Email non fornita' }} &bull; Record ID: #{{ $student->id }}
            </p>
        </div>

        <a href="{{ route('sperimentazioni.show', $sperimentazioneId) }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
            ← Torna alla lista studenti
        </a>
    </div>

    {{-- LA BARRA DELLE 3 PILLOLE --}}
    <div class="flex gap-2 border-b border-slate-200 pb-4 dark:border-slate-700">
        <a href="{{ route('students.chats', $student) }}"
           class="rounded-xl px-5 py-2.5 text-xs font-black uppercase tracking-wider transition {{ $activeTab === 'chats' ? 'bg-blue-600 text-white shadow-md dark:bg-blue-500' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700' }}">
            💬 Conversazioni ({{ $student->chats->count() }})
        </a>

        <a href="{{ route('students.prompt', $student) }}"
           class="rounded-xl px-5 py-2.5 text-xs font-black uppercase tracking-wider transition {{ $activeTab === 'prompt' ? 'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700' }}">
            ⚡ Prompt dello studente
        </a>

        <a href="{{ route('students.dossier', $student) }}"
           class="rounded-xl px-5 py-2.5 text-xs font-black uppercase tracking-wider transition {{ $activeTab === 'dossier' ? 'bg-emerald-600 text-white shadow-md dark:bg-emerald-500' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700' }}">
            📊 Valutazioni generali
        </a>
    </div>
</div>
