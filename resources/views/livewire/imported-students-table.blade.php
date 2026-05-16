<?php

use App\Models\ImportedStudent;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public int $uploadedDatabaseId;

    public string $search = '';

    public string $sortField = 'name';

    public string $sortDirection = 'asc';

    public function mount(int $uploadedDatabaseId): void
    {
        $this->uploadedDatabaseId = $uploadedDatabaseId;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function with(): array
    {
        $query = ImportedStudent::query()
            ->where('uploaded_database_id', $this->uploadedDatabaseId)
            ->withCount('chats');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->sortField === 'chats_count') {
            $query->orderBy('chats_count', $this->sortDirection);
        } else {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        return [
            'students' => $query->paginate(10),
        ];
    }
};

?>

<div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">

    {{-- Header tabella + ricerca --}}
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">
                Utenti importati
            </h2>

            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Elenco degli studenti che hanno chattato con i modelli.
            </p>
        </div>

        <div class="w-full md:w-80">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cerca per nome o email..."
                class="w-full rounded-lg border border-neutral-300 px-4 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
            >
        </div>
    </div>

    {{-- Tabella --}}
    <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="min-w-full table-fixed text-left text-sm">

            <thead class="bg-neutral-100 text-xs uppercase text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                <tr>
                    <th class="w-5/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('name')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600"
                        >
                            Nome

                            @if ($sortField === 'name')
                                <span>
                                    {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                                </span>
                            @endif
                        </button>
                    </th>

                    <th class="w-5/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('email')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600"
                        >
                            Email

                            @if ($sortField === 'email')
                                <span>
                                    {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                                </span>
                            @endif
                        </button>
                    </th>

                    <th class="w-2/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('chats_count')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600"
                        >
                            Numero chat

                            @if ($sortField === 'chats_count')
                                <span>
                                    {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                                </span>
                            @endif
                        </button>
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
    @forelse ($students as $student)
        <tr class="transition hover:bg-neutral-50 dark:hover:bg-neutral-800/70">

            {{-- Nome --}}
            <td class="truncate px-4 py-3 font-medium">
                <a
                    href="{{ route('students.chats', $student) }}"
                    class="text-neutral-900 transition hover:text-blue-600 hover:underline dark:text-neutral-100 dark:hover:text-blue-400"
                >
                    {{ filled($student->name)
                        ? $student->name
                        : (filled($student->anonymous_id)
                            ? $student->anonymous_id
                            : (filled($student->email)
                                ? str($student->email)->before('@')
                                : '—')) }}
                </a>
            </td>

            {{-- Email --}}
            <td class="truncate px-4 py-3">
                <a
                    href="{{ route('students.chats', $student) }}"
                    class="text-neutral-700 transition hover:text-blue-600 hover:underline dark:text-neutral-300 dark:hover:text-blue-400"
                >
                    {{ filled($student->email) ? $student->email : '—' }}
                </a>
            </td>

            {{-- Numero chat --}}
            <td class="px-4 py-3">
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                    {{ $student->chats_count }}
                </span>
            </td>

        </tr>
    @empty
        <tr>
            <td colspan="3" class="px-4 py-8 text-center text-neutral-500 dark:text-neutral-400">
                Nessun utente trovato.
            </td>
        </tr>
    @endforelse
</tbody>

        </table>
    </div>

    {{-- Paginazione --}}
    <div class="mt-4">
        {{ $students->links() }}
    </div>
</div>
