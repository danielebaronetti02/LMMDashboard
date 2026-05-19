<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Valutazione chat</title>

    <style>
        /* Impostazioni di base in stile Slate */
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 13px;
            color: #334155; /* slate-700 */
            line-height: 1.5;
            background-color: #f8fafc; /* slate-50 */
            margin: 0;
            padding: 20px;
        }

        /* Intestazione principale */
        .header-container {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 3px solid #3b82f6; /* blue-500 */
            margin-bottom: 30px;
        }

        h1 {
            font-size: 26px;
            color: #0f172a; /* slate-900 */
            margin: 0 0 5px 0;
            letter-spacing: -0.5px;
        }

        .subtitle {
            color: #64748b; /* slate-500 */
            font-size: 13px;
        }

        /* Titoli di sezione */
        h2 {
            font-size: 14px;
            color: #0f172a; /* slate-900 */
            margin-top: 30px;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #cbd5e1; /* slate-300 */
            padding-bottom: 6px;
        }

        /* Stile Card (Box) */
        .box {
            background: #ffffff;
            border: 1px solid #e2e8f0; /* slate-200 */
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
        }

        .row {
            margin-bottom: 8px;
        }

        .row:last-child {
            margin-bottom: 0;
        }

        /* Etichette fisse per allineamento stile tabella */
        .label {
            font-weight: bold;
            color: #475569; /* slate-600 */
            display: inline-block;
            width: 140px;
        }

        /* Stile Tabella per i punteggi */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }

        th, td {
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
            text-align: left;
            vertical-align: middle;
        }

        tr:last-child th, tr:last-child td {
            border-bottom: none;
        }

        th {
            background: #f8fafc; /* slate-50 */
            color: #475569;
            font-weight: bold;
            width: 40%;
        }

        td {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
        }

        /* Box speciale per il feedback */
        .feedback {
            white-space: pre-wrap;
            font-style: italic;
            background-color: #f0f9ff; /* sky-50 per richiamare il blu */
            border: none;
            border-left: 4px solid #3b82f6; /* blue-500 */
            border-radius: 0 8px 8px 0;
            color: #1e293b; /* slate-800 */
            padding: 16px 20px;
        }
    </style>
</head>

<body>
    <div class="header-container">
        <h1>Documento di Valutazione</h1>
        <div class="subtitle">Report generato automaticamente dal sistema</div>
    </div>

    <h2>Dati utente</h2>
    <div class="box">
        <div class="row">
            <span class="label">Nome:</span>
            {{ $student->name ?? '—' }}
        </div>
        <div class="row">
            <span class="label">Email:</span>
            {{ $student->email ?? '—' }}
        </div>
        <div class="row">
            <span class="label">ID utente:</span>
            {{ $student->external_user_id ?? '—' }}
        </div>
    </div>

    <h2>Dati chat</h2>
    <div class="box">
        <div class="row">
            <span class="label">Titolo:</span>
            <strong>{{ $chat->title ?? 'Chat senza titolo' }}</strong>
        </div>
        <div class="row">
            <span class="label">Modello:</span>
            {{ $chat->model_name ?? '—' }}
        </div>
        <div class="row">
            <span class="label">Stato valutazione:</span>
            @if ($chat->evaluation_status === 'valutazioni_inserite')
                Valutazioni inserite
            @elseif ($chat->evaluation_status === 'valutazioni_incomplete')
                Valutazioni incomplete
            @else
                Non valutata
            @endif
        </div>
        <div class="row">
            <span class="label">Inizio chat:</span>
            {{ $chat->started_at ? $chat->started_at->format('d/m/Y H:i') : '—' }}
        </div>
        <div class="row">
            <span class="label">Fine chat:</span>
            {{ $chat->ended_at ? $chat->ended_at->format('d/m/Y H:i') : '—' }}
        </div>
    </div>

    <h2>Dati docente valutatore</h2>
    <div class="box">
        <div class="row">
            <span class="label">Nome:</span>
            {{ $teacher->name ?? '—' }}
        </div>
        <div class="row">
            <span class="label">Email:</span>
            {{ $teacher->email ?? '—' }}
        </div>
        <div class="row">
            <span class="label">Data valutazione:</span>
            {{ $evaluation->updated_at ? $evaluation->updated_at->format('d/m/Y H:i') : '—' }}
        </div>
    </div>

    <h2>Valutazione</h2>
    <table>
        <tr>
            <th>Soft skills</th>
            <td>{{ $evaluation->soft_skills_score ?? '—' }} / 30</td>
        </tr>
        <tr>
            <th>Hard skills</th>
            <td>{{ $evaluation->hard_skills_score ?? '—' }} / 30</td>
        </tr>
        <tr>
            <th>Prompt</th>
            <td>{{ $evaluation->prompt_score ?? '—' }} / 30</td>
        </tr>
    </table>

    <h2>Feedback docente</h2>
    <div class="box feedback">
{{ $evaluation->teacher_feedback ?? 'Nessun feedback inserito.' }}
    </div>

</body>
</html>
