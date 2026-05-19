<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

{{--
    TITOLO DINAMICO DELLA PAGINA
    Se alla vista viene passata una variabile $title (es. "Dashboard"),
    mostrerà "Dashboard - NomeApp". Altrimenti mostrerà solo "NomeApp".
--}}
<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

{{--
    SISTEMA ANTI-FOUC (Flash Of Unstyled Content) per la Dark Mode
    Questo script deve stare qui nell'<head> per agire PRIMA che la pagina venga disegnata.
    Se fosse in fondo al body, l'utente vedrebbe un "lampo bianco" fastidioso al caricamento.
--}}
<script>
    (function () {
        // 1. Cerca nel browser se l'utente ha salvato una preferenza cliccando il nostro bottone
        const savedTheme = localStorage.getItem('theme');

        if (savedTheme === 'dark') {
            // Applica il tema scuro forzato dall'utente
            document.documentElement.classList.add('dark');
        } else if (savedTheme === 'light') {
            // Rimuove il tema scuro, forzando quello chiaro
            document.documentElement.classList.remove('dark');
        }
        // 2. Fallback: Se non c'è una preferenza salvata, legge le impostazioni di sistema del PC/Smartphone
        else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();
</script>

{{-- Favicon universali per coprire vecchi browser, browser moderni (SVG) e dispositivi Apple --}}
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

{{-- Direttiva che carica i font configurati nel progetto --}}
@fonts

{{-- Vite: Compila e inietta i file CSS (Tailwind) e JavaScript di base --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])
