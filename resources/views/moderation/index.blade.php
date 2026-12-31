<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="same-origin">
    <title>Modération</title>
    <style>
        body { margin: 0 auto; max-width: 1100px; padding: 24px; font: 16px/1.45 system-ui, sans-serif; color: #2c2c2c; background: #e3e8d9; }
        h2 { margin: 36px 0 12px; }
        .cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
        .card { display: flex; flex-direction: column; gap: 8px; padding: 14px; background: #fff; border: 3px solid #2c2c2c; border-radius: 20px; overflow-wrap: anywhere; }
        .card p { margin: 0; }
        img { width: 100%; max-height: 360px; object-fit: contain; background: #f4f4f1; border-radius: 12px; }
        form { display: flex; gap: 8px; margin: 0; }
        button, select { min-height: 44px; padding: 0 14px; font: inherit; font-weight: 700; color: #2c2c2c; background: #fff; border: 3px solid #2c2c2c; border-radius: 999px; }
        select { flex: 1; min-width: 0; }
        button { cursor: pointer; }
        .yes { flex: 1; background: #6ee7b7; }
        .no { background: #fca5a5; }
    </style>
</head>
@php
    $labels = [
        'its_me' => 'La personne photographiée refuse', 'fake' => 'Fausse signature', 'insult' => 'Insulte ou humiliation',
        'sexual' => 'Contenu sexuel', 'danger' => 'Danger ou lieu privé', 'impersonation' => 'Usurpation d’identité',
        'other' => 'Autre raison', 'appeal' => 'Contestation d’une décision',
    ];
    $cells = [
        'singer' => 'Un chanteur ou une chanteuse', 'cyclist' => 'Un ou une cycliste', 'actor' => 'Un acteur ou une actrice',
        'local' => 'Une star du coin', 'any' => 'La star de ton choix', 'duo' => 'Deux stars sur la photo',
        'comedian' => 'Un ou une humoriste', 'footballer' => 'Un footballeur ou une footballeuse', 'creator' => 'Un vidéaste ou une vidéaste',
    ];
@endphp
<body>
    <h1>Modération</h1>
    <p>Chaque décision est expliquée au fan dans l’app. Le fan peut la contester.</p>

    <h2>Signalements ({{ $reports->count() }})</h2>
    <div class="cards">
        @forelse ($reports as $report)
            <div class="card">
                <p><strong>{{ $labels[$report->reason->value] }}</strong></p>
                <p>{{ $report->created_at?->timezone('Europe/Brussels')->format('d/m/Y H:i') }}, par {{ $report->reporter?->username ?? 'un compte supprimé' }}</p>
                @if ($report->details)<p>« {{ $report->details }} »</p>@endif
                @if ($report->post)
                    @include('moderation.post', ['post' => $report->post])
                @endif
                @if ($report->group)
                    <p>Groupe : <strong>{{ $report->group->name }}</strong></p>
                    <form method="post" action="{{ $decide }}">
                        <input type="hidden" name="id" value="{{ $report->group->id }}">
                        @include('moderation.reasons')
                        <button class="no" name="decision" value="close_group">Fermer</button>
                    </form>
                @endif
                @if ($report->profile)
                    <p>Fan concerné : <strong>{{ $report->profile->username }}</strong></p>
                    @include('moderation.' . ($report->profile->suspended_at ? 'reinstate' : 'suspend'), ['fan' => $report->profile])
                @endif
                {{-- A reported picture is kept or removed: it cannot stay in between --}}
                @if (! $report->post || $report->reason->value === 'appeal')
                    <form method="post" action="{{ $decide }}">
                        <input type="hidden" name="id" value="{{ $report->id }}">
                        <button name="decision" value="dismiss">Classer sans suite</button>
                    </form>
                @endif
            </div>
        @empty
            <p>Aucun signalement.</p>
        @endforelse
    </div>

    <h2>Images à vérifier ({{ $pending->count() }})</h2>
    <div class="cards">
        @forelse ($pending as $post)
            <div class="card">@include('moderation.post', ['post' => $post])</div>
        @empty
            <p>Rien à vérifier.</p>
        @endforelse
    </div>

    <h2>Défis avec cadeau à vérifier ({{ $wins->count() }})</h2>
    <div class="cards">
        @forelse ($wins as $entry)
            <div class="card">
                <p><strong>{{ $entry->profile->username }}</strong>, {{ $entry->challenge->group->name }}</p>
                @if ($entry->refused_at)<p>Déjà refusé le {{ $entry->refused_at->timezone('Europe/Brussels')->format('d/m/Y') }}.</p>@endif
                @foreach ($entry->cells as $cell)
                    <p>{{ $cells[$entry->challenge->cells[$cell->position]] ?? $entry->challenge->cells[$cell->position] }} : <strong>{{ $cell->post->star_name }}</strong></p>
                    <img src="{{ $image($cell->post) }}" alt="" loading="lazy">
                @endforeach
                <form method="post" action="{{ $decide }}">
                    <input type="hidden" name="id" value="{{ $entry->id }}">
                    <button class="yes" name="decision" value="confirm_win">Gagné</button>
                    <button class="no" name="decision" value="refuse_win">Refuser</button>
                </form>
            </div>
        @empty
            <p>Aucun.</p>
        @endforelse
    </div>

    <h2>Fans suspendus ({{ $suspended->count() }})</h2>
    <div class="cards">
        @forelse ($suspended as $fan)
            <div class="card">
                <p><strong>{{ $fan->username }}</strong></p>
                @include('moderation.reinstate', ['fan' => $fan])
            </div>
        @empty
            <p>Aucun.</p>
        @endforelse
    </div>
</body>
</html>
