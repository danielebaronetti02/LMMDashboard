# 🚀 HOWTO – Configurazione e avvio del progetto Laravel in locale

Questo documento descrive i passaggi necessari per scaricare, configurare e avviare correttamente la piattaforma Laravel (con supporto per l'importazione dei dati OpenWebUI) in ambiente locale su Windows.

La procedura comprende:
* Installazione di PHP, Composer e Node.js.
* Configurazione delle estensioni PHP necessarie.
* Installazione delle dipendenze del progetto.
* Configurazione dell'ambiente (`.env`) e del database.
* Esecuzione delle migrazioni e dei seeder.
* Avvio del server di sviluppo.

## ✅ Prerequisiti e versioni consigliate

Prima di procedere con l’installazione e l’avvio del progetto, assicurarsi che sul computer siano presenti i seguenti strumenti.

| Strumento         |      Versione consigliata/testata | Utilizzo                               |
| ----------------- | --------------------------------: | -------------------------------------- |
| PHP               |                             8.5.0 | Esecuzione del backend Laravel         |
| Composer          |                2.8.12 o superiore | Gestione delle dipendenze PHP          |
| Laravel Installer |                5.28.1 o superiore | Utilizzo dei comandi globali Laravel   |
| Node.js           |                          24.x LTS | Compilazione del frontend tramite Vite |
| npm               |               11.12.1 o superiore | Gestione delle dipendenze JavaScript   |
| MySQL             | 8.x o superiore | Database principale dell’applicazione                    |

Le versioni utilizzate e testate durante la configurazione dell’ambiente locale sono:

```bash
php -v
# PHP 8.5.0

composer -V
# Composer version 2.8.12

laravel -V
# Laravel Installer 5.28.1

node -v
# v24.15.0

npm -v
# 11.12.1
```

## 1. Installare PHP e Composer

Aprire **PowerShell come amministratore** ed eseguire il seguente script ufficiale per installare istantaneamente PHP 8.5 e Composer su Windows:

```powershell
# Run as administrator...
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Al termine dell’installazione, verificare che entrambi siano stati installati correttamente digitando nel terminale:

```bash
php -v
composer -V
```

## 2. Installare Node.js

Per poter compilare il frontend (Tailwind CSS, Alpine.js) tramite Vite, è necessario Node.js. Verificare la presenza di Node.js e npm con:

```bash
node -v
npm -v
```

Se i comandi non vengono riconosciuti, scaricare e installare la versione LTS dal sito ufficiale di Node.js.

## 3. Configurare il file `php.ini` (Importante per SQLite)

Per permettere alla piattaforma di leggere i file webui.db pesanti senza andare in crash, è necessario sbloccare i limiti di memoria di PHP e attivare le estensioni SQLite.

1. Trova il percorso del file php.ini digitando nel terminale:
```bash
php --ini
```
2. Aprilo con un editor di testo e imposta i limiti di memoria e upload:
```ini
upload_max_filesize = 50M
post_max_size = 50M 
```

3. Rimuovi il punto e virgola (;) all'inizio di queste righe per attivare i moduli:
```ini
extension=pdo_mysql
extension=pdo_sqlite
extension=sqlite3
extension=fileinfo
extension=zip
extension=openssl
extension=gd 
```

## 4. Installare il Laravel Installer (Opzionale ma consigliato)

Per avere i comandi globali di Laravel a disposizione nel terminale, eseguire:

```bash
composer global require laravel/installer
```

## 5. Scaricare il Progetto

Scaricare o clonare il progetto da GitHub nella cartella desiderata ed entrarvi tramite terminale:

```bash
cd percorso\del\progetto
```

## 6. Installare le Dipendenze

Dentro la cartella principale del progetto, eseguire l'installazione dei pacchetti Backend (PHP) e Frontend (JavaScript):

```bash
composer install
npm install
npm run build
```

## 7. Configurare il file `.env`

Laravel utilizza il file `.env` per le variabili di ambiente locali. Duplicare il file di esempio per creare il proprio:

```bash
copy .env.example .env
```

Successivamente, generare la chiave di crittografia dell’applicazione:

```bash
php artisan key:generate
```

## 8. Configurare il Database Locale

Aprire il file `.env` appena creato con un editor di testo e inserire i parametri del proprio database MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nome_database
DB_USERNAME=root
DB_PASSWORD=
```

## 9. Creare (e importare) il Database

1. Aprire phpMyAdmin, MySQL Workbench o un altro client.
2. Creare un nuovo database vuoto con lo stesso nome indicato nel `.env` (es. `nome_database`).
3. **(Opzionale)** Se si desidera partire da un backup esistente, aprire la cartella del progetto, individuare il file `.sql` (es. in `database_backup.mysql`) e importarlo tramite il proprio client.

## 10. Eseguire Migrazioni e Seeder

Per generare la struttura aggiornata delle tabelle e popolare il database con l'Amministratore di sistema, eseguire:

```bash
php artisan migrate:fresh --seed
```

> **Nota:** Se si è importato un database `.sql` al punto precedente e si vogliono mantenere i dati, usare solo `php artisan db:seed --class=AdminUserSeeder`.

## 11. Avviare il Progetto

Una volta completata la configurazione, avviare contemporaneamente il server PHP e il server Vite (Frontend) con un singolo comando:

```bash
composer run dev
```

## 12. Aprire il Progetto e Fare Login (Credenziali Admin)

Aprire il browser e visitare l'indirizzo mostrato nel terminale (solitamente `http://127.0.0.1:8000` o `http://localhost:8000`).

Per accedere immediatamente con i massimi privilegi, utilizzare le credenziali generate dal Seeder:

* **Email:** `admin@uniba.it`
* **Password:** `PasswordSicura2026!`

Se il login va a buon fine, l’ambiente locale è configurato e operativo al 100%.

---

## 📋 Comandi Rapidi (Riassunto)

Se devi reinstallare velocemente il progetto su una macchina già predisposta, usa questa sequenza:

```bash
cd percorso\del\progetto
composer install
npm install
copy .env.example .env
php artisan key:generate

# Modifica il .env con i dati del DB, poi:
php artisan migrate:fresh --seed
composer run dev
```

---

## 🛠️ Problemi Comuni e Soluzioni

**Errore: `vendor/autoload.php` mancante**
* **Causa:** Le dipendenze PHP non sono state scaricate.
* **Soluzione:** Eseguire `composer install`

**Errore: `vite` non riconosciuto o pagina senza stile CSS**
* **Causa:** Dipendenze JS mancanti o mancata compilazione.
* **Soluzione:** Eseguire `npm install` seguito da `npm run build` o mantenere aperto `composer run dev`.

**Errore: Accesso negato al database MySQL o "Connection Refused"**
* **Causa:** Credenziali errate o server MySQL spento.
* **Soluzione:** 1. Controllare `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` nel `.env`.
  2. Assicurarsi che il server (es. XAMPP/Laragon) sia acceso.
  3. Per far ricaricare le configurazioni a Laravel, eseguire: `php artisan config:clear`

**Errore: Driver SQLite non trovato (This database driver does not support...)**
* **Causa:** Estensioni per la lettura del file `.db` non attive.
* **Soluzione:** Controllare il passaggio 3 (modifica del `php.ini`) e riavviare il terminale/server.

**Acquisizione del file webui.db bloccata o in crash (500 Internal Server Error)**
* **Causa:** Il file supera i 2 Megabyte (limite standard di upload di PHP).
* **Soluzione:** Aumentare i parametri upload_max_filesize e post_max_size nel file php.ini (Vedi Passaggio 3) e riavviare obbligatoriamente i servizi PHP o Laravel Herd.
