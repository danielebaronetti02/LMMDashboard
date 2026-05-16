<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>

    <body class="min-h-screen bg-white dark:bg-zinc-950">
        <main class="min-h-screen">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
