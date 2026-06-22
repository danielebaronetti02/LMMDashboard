<x-layouts::app :title="'Prompt di ' . ($student->display_name ?: $student->name)">
    <div class="min-h-full w-full px-6 py-4">

        <x-student-tabs :student="$student" :sperimentazione-id="$sperimentazioneId" :active-tab="$activeTab" />

        <div>
            <livewire:student-prompt-evaluator :student-id="$student->id" />
        </div>

    </div>
</x-layouts::app>
