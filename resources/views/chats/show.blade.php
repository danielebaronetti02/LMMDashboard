<x-layouts::app :title="'Chat - ' . ($chat->title ?? 'Dettaglio')">
    <div class="min-h-full w-full px-6 py-4">
        <livewire:chat-viewer :chat-id="$chat->id" />
    </div>
</x-layouts::app>
