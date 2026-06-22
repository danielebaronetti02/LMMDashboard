<x-layouts::app :title="'Dossier di ' . ($student->display_name ?: $student->name)">
    <div class="min-h-full w-full px-6 py-4">

        <x-student-tabs :student="$student" :sperimentazione-id="$sperimentazioneId" :active-tab="$activeTab" />

        <div>
            <livewire:student-dossier-viewer :student-id="$student->id" />
        </div>

    </div>
</x-layouts::app>
