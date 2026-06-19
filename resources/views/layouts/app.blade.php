<!DOCTYPE html>

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

    <head>

        {{-- Include il file con i tag meta, script di inizializzazione tema e link CSS/JS --}}

        @include('partials.head')

    </head>



    {{--

        Classi bg-slate-100/dark:bg-slate-900 per uniformare lo sfondo.

        h-full assicura che il contenitore occupi tutta l'altezza.

    --}}

    <body class="min-h-screen bg-slate-100 dark:bg-slate-900 text-slate-900 dark:text-slate-100">



        {{--

            MAIN: Il contenuto principale della pagina (la Dashboard, Chat, ecc.)

            viene iniettato qui dentro grazie alla direttiva {{ $slot }}.

        --}}

        <main class="min-h-screen">

            {{ $slot }}

        </main>



        {{-- WIZARD INTRODUTTIVO (Caricato globalmente) --}}

        @livewire('tutorial-wizard')



        {{-- Direttiva necessaria per il funzionamento dei componenti Flux UI --}}

        @fluxScripts



        {{--

            GESTIONE TEMA (JavaScript)

            Questo script gestisce l'aggiornamento dell'interfaccia dopo il caricamento

            e la persistenza della preferenza dell'utente (scuro/chiaro).

        --}}

        <script>

            // Funzione che aggiorna l'icona e il testo del bottone in base al tema attivo

            window.updateThemeButton = function () {

                const icon = document.getElementById('theme-icon');

                const label = document.getElementById('theme-label');



                // Esce se l'elemento non esiste nella pagina corrente (es. se non c'è lo switch)

                if (!icon || !label) return;



                // Controlla se la classe 'dark' è applicata al tag <html>

                if (document.documentElement.classList.contains('dark')) {

                    icon.textContent = '☀️';

                    label.textContent = 'Modalità Giorno';

                } else {

                    icon.textContent = '🌙';

                    label.textContent = 'Modalità Notte';

                }

            };



            // Funzione chiamata dal click sul bottone per invertire il tema

            window.toggleTheme = function () {

                // Inverte la classe 'dark' sull'elemento radice (html)

                const isDark = document.documentElement.classList.toggle('dark');



                // Salva la scelta nel browser per le pagine successive

                localStorage.setItem('theme', isDark ? 'dark' : 'light');



                // Aggiorna l'interfaccia del bottone

                window.updateThemeButton();

            };



            // Esegui quando il DOM è pronto per la prima volta

            document.addEventListener('DOMContentLoaded', function () {

                window.updateThemeButton();

            });



            // Esegui quando Livewire naviga tra le pagine (sp-spa mode)

            // Fondamentale perché Livewire non ricarica l'intera pagina

            document.addEventListener('livewire:navigated', function () {

                window.updateThemeButton();

            });

        </script>

    </body>

</html>


