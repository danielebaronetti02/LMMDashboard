@props(['title' => null])

<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ? $title . ' - ' : '' }}{{ config('app.name', 'Laravel') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Script di inizializzazione tema (fondamentale per evitare il flash bianco) --}}
    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();

        // Funzione per lo switch
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        }
    </script>
</head>
<body class="h-full bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 flex items-center justify-center p-4">
    @fluxScripts
    {{-- Bottone Switch Tema nel Login --}}
    <button
        onclick="toggleTheme()"
        class="fixed top-4 right-4 z-50 p-2 rounded-full border border-slate-200 bg-white/80 dark:border-slate-700 dark:bg-slate-800/80 shadow-sm backdrop-blur hover:scale-105 transition"
    >
        <span class="dark:hidden">🌙</span>
        <span class="hidden dark:inline">☀️</span>
    </button>

    <div class="w-full max-w-md">
        {{ $slot }}
    </div>

</body>
</html>
