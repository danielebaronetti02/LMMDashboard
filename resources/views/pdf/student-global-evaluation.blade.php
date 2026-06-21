<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>Valutazione Definitiva - {{ $student->display_name ?? $student->name }}</title>

    <style>
        @page {
            margin: 28px 34px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
            background: #ffffff;
        }

        .header {
            padding-bottom: 14px;
            margin-bottom: 22px;
            border-bottom: 3px solid #2563eb;
        }

        .brand {
            float: left;
        }

        .brand-title {
            font-size: 17px;
            font-weight: bold;
            color: #1e3a8a;
            margin-bottom: 2px;
        }

        .brand-subtitle {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .date-box {
            float: right;
            text-align: right;
            font-size: 10px;
            color: #64748b;
            margin-top: 2px;
        }

        .clear {
            clear: both;
        }

        .student-card {
            background: #f8fafc;
            border: 1px solid #dbeafe;
            border-left: 5px solid #2563eb;
            padding: 14px 16px;
            margin-bottom: 20px;
        }

        .student-name {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 6px 0;
        }

        .student-meta {
            font-size: 10px;
            color: #475569;
            margin-top: 3px;
        }

        .section-title {
            margin-top: 20px;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 12px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .score-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            margin-bottom: 16px;
        }

        .score-table td {
            width: 33.33%;
            padding: 0 5px;
            vertical-align: top;
        }

        .score-card {
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            padding: 12px 10px;
            text-align: center;
            border-radius: 8px;
        }

        .score-label {
            display: block;
            font-size: 9px;
            font-weight: bold;
            color: #1d4ed8;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 6px;
        }

        .score-value {
            display: block;
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
        }

        .score-max {
            font-size: 10px;
            color: #64748b;
            font-weight: normal;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        .summary-table th {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 7px;
            font-size: 9px;
            color: #334155;
            text-align: left;
            text-transform: uppercase;
        }

        .summary-table td {
            border: 1px solid #cbd5e1;
            padding: 8px;
            font-size: 10px;
            vertical-align: top;
        }

        .summary-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .chat-title {
            font-weight: bold;
            color: #0f172a;
        }

        .score-small {
            text-align: center;
            font-weight: bold;
            color: #0f172a;
            white-space: nowrap;
        }

        .feedback-preview {
            font-size: 9px;
            color: #475569;
        }

        .feedback-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #2563eb;
            padding: 13px 14px;
            font-size: 10.5px;
            color: #334155;
            white-space: pre-line;
            line-height: 1.6;
            margin-top: 4px;
        }

        .empty-feedback {
            color: #94a3b8;
            font-style: italic;
        }

        .badge {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 999px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-green {
            background: #dcfce7;
            color: #166534;
        }

        .badge-yellow {
            background: #fef9c3;
            color: #854d0e;
        }

        /* Stili aggiuntivi per le card della commissione */
        .colleague-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #475569;
            padding: 10px 12px;
            margin-bottom: 14px;
            border-radius: 4px;
        }
        .colleague-header {
            font-weight: bold;
            color: #0f172a;
            font-size: 11px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .colleague-scores {
            font-size: 10px;
            color: #334155;
            margin-bottom: 6px;
        }
        .colleague-feedback {
            font-size: 9px;
            color: #475569;
            background: #ffffff;
            padding: 6px;
            border: 1px solid #e2e8f0;
            margin-top: 4px;
        }

        .footer {
            margin-top: 35px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 8.5px;
            color: #94a3b8;
            text-align: center;
        }

        .page-break-avoid {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>

@php
    $teacherId = $globalEval->evaluated_by ?? auth()->id();

    $evaluatedChatsCount = $chats->filter(function ($chat) use ($teacherId) {
        return $chat->evaluations
            ? $chat->evaluations->where('evaluated_by', $teacherId)->first()
            : null;
    })->count();

    $totalChatsCount = $chats->count();

    $globalFeedback = trim((string) ($globalEval->global_combined_feedback ?? ''));
    $globalFeedback = preg_replace('/^[\t ]+/m', '', $globalFeedback);
@endphp

    {{-- HEADER --}}
    <div class="header">
        <div class="brand">
            <div class="brand-title">Scheda di Valutazione</div>
            <div class="brand-subtitle">LearnAI Dashboard</div>
        </div>

        <div class="date-box">
            <strong>Data documento</strong><br>
            {{ $globalEval ? $globalEval->updated_at->format('d/m/Y H:i') : date('d/m/Y H:i') }}
        </div>

        <div class="clear"></div>
    </div>

    {{-- DATI STUDENTE --}}
    <div class="student-card page-break-avoid">
        <h1 class="student-name">
            {{ $student->display_name ?? $student->name }}
        </h1>

        <div class="student-meta">
            <strong>Email:</strong> {{ $student->email ?: 'Non fornita' }}
            &nbsp;&bull;&nbsp;
            <strong>ID Record:</strong> #{{ $student->id }}
        </div>

        <div class="student-meta">
            <strong>Docente :</strong> {{ $teacher->name ?? 'Valutatore' }}
            &nbsp;&bull;&nbsp;
            <strong>Chat valutate:</strong> {{ $evaluatedChatsCount }} / {{ $totalChatsCount }}
        </div>
    </div>

    {{-- MEDIE --}}
    <div class="section-title">1. Media delle valutazioni</div>

    <table class="score-table page-break-avoid">
        <tr>
            <td>
                <div class="score-card">
                    <span class="score-label">Media Soft Skills</span>
                    <span class="score-value">
                        {{ $globalEval->soft_skills_avg ?? '-' }}
                        <span class="score-max">/30</span>
                    </span>
                </div>
            </td>

            <td>
                <div class="score-card">
                    <span class="score-label">Media Hard Skills</span>
                    <span class="score-value">
                        {{ $globalEval->hard_skills_avg ?? '-' }}
                        <span class="score-max">/30</span>
                    </span>
                </div>
            </td>

            <td>
                <div class="score-card">
                    <span class="score-label">Voto Prompt</span>
                    <span class="score-value">
                        {{ $globalEval->prompt_score ?? '-' }}
                        <span class="score-max">/30</span>
                    </span>
                </div>
            </td>
        </tr>
    </table>

    {{-- ================= STAMPA DEL FEEDBACK SUL PROMPT ================= --}}
    @if(!empty($globalEval->prompt_feedback))
        <div class="section-title page-break-avoid">Giudizio sul Prompt di Sistema</div>
        <div class="feedback-box page-break-avoid">
            {{ $globalEval->prompt_feedback }}
        </div>
    @endif

    {{-- RIEPILOGO CHAT --}}
    <div class="section-title">2. Riepilogo sessioni di dialogo</div>

    <table class="summary-table">
        <thead>
            <tr>
                <th style="width: 38%;">Titolo sessione</th>
                <th style="width: 11%; text-align:center;">Soft</th>
                <th style="width: 11%; text-align:center;">Hard</th>
                <th style="width: 12%; text-align:center;">Stato</th>
                <th style="width: 28%;">Feedback</th>
            </tr>
        </thead>

        <tbody>
            @forelse($chats as $c)
                @php
                    $ce = $c->evaluations
                        ? $c->evaluations->where('evaluated_by', $teacherId)->first()
                        : null;

                    $feedback = trim((string) ($ce->teacher_feedback ?? ''));
                @endphp

                <tr>
                    <td>
                        <span class="chat-title">
                            {{ $c->title ?? 'Sessione senza titolo' }}
                        </span>
                    </td>

                    <td class="score-small">
                        {{ $ce->soft_skills_score ?? '-' }}/30
                    </td>

                    <td class="score-small">
                        {{ $ce->hard_skills_score ?? '-' }}/30
                    </td>

                    <td style="text-align:center;">
                        @if($ce)
                            <span class="badge badge-green">Valutata</span>
                        @else
                            <span class="badge badge-yellow">Assente</span>
                        @endif
                    </td>

                    <td>
                        @if($feedback !== '')
                            <span class="feedback-preview">
                                {{ \Illuminate\Support\Str::limit($feedback, 70) }}
                            </span>
                        @else
                            <span class="empty-feedback">Nessuna nota inserita</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center; color:#94a3b8; padding: 16px;">
                        Nessuna sessione di dialogo disponibile.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>


    {{-- ================= SEZIONE ESCLUSIVA COMMISSIONE (SOLO OWNER) ================= --}}
    @if(isset($isOwner) && $isOwner && isset($colleaguesEvaluations) && $colleaguesEvaluations->isNotEmpty())

        <div style="page-break-before: always;"></div>

        <div class="section-title page-break-avoid">3. Valutazioni altri Docenti</div>

        @foreach($colleaguesEvaluations as $colleague)
            <div class="colleague-card page-break-avoid">
                <div class="colleague-header">
                    Docente. {{ $colleague->teacher_name }}
                    <span style="float:right; font-weight:normal; font-size:9px; color: {{ $colleague->has_started ? '#166534' : '#64748b' }};">
                        {{ $colleague->has_started ? 'Compilazione attiva' : 'Non Iniziato' }}
                    </span>
                </div>

                @if($colleague->has_started)
                    <div class="colleague-scores">
                        <strong>Media Soft:</strong> {{ $colleague->soft_avg }}/30 &nbsp;|&nbsp;
                        <strong>Media Hard:</strong> {{ $colleague->hard_avg }}/30 &nbsp;|&nbsp;
                        <strong>Voto Prompt:</strong> {{ $colleague->prompt_score }}/30
                    </div>

                    @if(!empty($colleague->prompt_feedback))
                        <div style="font-size: 9.5px; color:#4338ca; margin-bottom: 4px; font-style:italic;">
                            <strong>Nota al Prompt:</strong> “{{ $colleague->prompt_feedback }}”
                        </div>
                    @endif

                    @if(!empty($colleague->feedback))
                        <div class="colleague-feedback">
                            <strong>Sintesi conversazioni:</strong><br>
                            {!! nl2br(e($colleague->feedback)) !!}
                        </div>
                    @endif
                @else
                    <div style="font-size:9px; color:#94a3b8; font-style:italic;">Nessuna scheda registrata da questo docente.</div>
                @endif
            </div>
        @endforeach
    @endif


    {{-- FOOTER --}}
    <div class="footer">
        Documento d'archivio &bull;
        Hash di Validazione: #LLM-EVAL-{{ $globalEval->id ?? '0' }}-{{ $student->id }}
    </div>

</body>
</html>
