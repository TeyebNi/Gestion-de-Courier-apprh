{{-- Contenu commun au rapport à l'écran et au PDF (styles en ligne, lus par mPDF). --}}
@php
    $th = 'border:1px solid #999; padding:6px; background:#eef2f7; text-align:' . (app()->getLocale() === 'ar' ? 'right' : 'left') . ';';
    $td = 'border:1px solid #999; padding:6px;';
    $tdNum = 'border:1px solid #999; padding:6px; text-align:center;';
    $etapes = ['accueil' => __("À l'Accueil"), 'fatou' => __('Au Cabinet de Maire'), 'service' => __('Chez un destinataire')];
@endphp

<table style="width:100%; border-collapse:collapse; margin-bottom:16px;">
    <tr>
        <th style="{{ $th }}">{{ __('Courriers reçus') }}</th>
        <th style="{{ $th }}">{{ __('dont internes / externes') }}</th>
        <th style="{{ $th }}">{{ __('Courriers départ envoyés') }}</th>
        <th style="{{ $th }}">{{ __('Courriers clôturés') }}</th>
        <th style="{{ $th }}">{{ __('Délai moyen de traitement') }}</th>
    </tr>
    <tr>
        <td style="{{ $tdNum }} font-size:16px;"><strong>{{ $recus }}</strong></td>
        <td style="{{ $tdNum }}">{{ $recusInternes }} / {{ $recusExternes }}</td>
        <td style="{{ $tdNum }} font-size:16px;"><strong>{{ $departs }}</strong></td>
        <td style="{{ $tdNum }} font-size:16px;"><strong>{{ $clotures }}</strong></td>
        <td style="{{ $tdNum }}">{{ $delaiMoyen !== null ? $delaiMoyen . ' ' . __('jour(s)') : '—' }}</td>
    </tr>
</table>

<table style="width:100%; border-collapse:collapse; margin-bottom:16px;">
    <tr>
        <td style="vertical-align:top; width:50%; padding-right:8px;">
            <h4 style="margin:0 0 6px;">{{ __('Clôtures du mois par résolution') }}</h4>
            <table style="width:100%; border-collapse:collapse;">
                <tr><th style="{{ $th }}">{{ __('Résolution') }}</th><th style="{{ $th }} text-align:center;">{{ __('Nombre') }}</th></tr>
                @forelse($resolutions as $label => $nb)
                <tr><td style="{{ $td }}">{{ __($label) }}</td><td style="{{ $tdNum }}">{{ $nb }}</td></tr>
                @empty
                <tr><td colspan="2" style="{{ $td }} color:#777;">{{ __('Aucune clôture ce mois-ci.') }}</td></tr>
                @endforelse
            </table>
        </td>
        <td style="vertical-align:top; width:50%; padding-left:8px;">
            <h4 style="margin:0 0 6px;">{{ __('Situation actuelle') }}</h4>
            <table style="width:100%; border-collapse:collapse;">
                <tr><th style="{{ $th }}">{{ __('Étape') }}</th><th style="{{ $th }} text-align:center;">{{ __('En cours') }}</th></tr>
                @foreach($etapes as $key => $label)
                <tr><td style="{{ $td }}">{{ $label }}</td><td style="{{ $tdNum }}">{{ $parEtape[$key] ?? 0 }}</td></tr>
                @endforeach
                <tr><td style="{{ $td }}"><strong>{{ __('Total en cours') }}</strong></td><td style="{{ $tdNum }}"><strong>{{ $enCours }}</strong></td></tr>
                <tr><td style="{{ $td }} color:#c0392b;"><strong>{{ __('dont en retard (+:jours jours)', ['jours' => \App\Models\Tabdepot::JOURS_EN_RETARD]) }}</strong></td><td style="{{ $tdNum }} color:#c0392b;"><strong>{{ $enRetard }}</strong></td></tr>
            </table>
        </td>
    </tr>
</table>

<h4 style="margin:0 0 6px;">{{ __('Par destinataire') }}</h4>
<table style="width:100%; border-collapse:collapse;">
    <tr>
        <th style="{{ $th }}">{{ __('Destinataire') }}</th>
        <th style="{{ $th }} text-align:center;">{{ __('Clôturés ce mois') }}</th>
        <th style="{{ $th }} text-align:center;">{{ __('Délai moyen') }}</th>
        <th style="{{ $th }} text-align:center;">{{ __('En cours') }}</th>
        <th style="{{ $th }} text-align:center;">{{ __('En retard') }}</th>
    </tr>
    @forelse($parDestinataire as $label => $l)
    <tr>
        <td style="{{ $td }}">{{ \App\Models\Tabdepot::traduireDestinataire($label) }}</td>
        <td style="{{ $tdNum }}">{{ $l['clotures'] }}</td>
        <td style="{{ $tdNum }}">{{ $l['delai_moyen'] !== null ? $l['delai_moyen'] . ' ' . __('jour(s)') : '—' }}</td>
        <td style="{{ $tdNum }}">{{ $l['en_cours'] }}</td>
        <td style="{{ $tdNum }} {{ $l['en_retard'] ? 'color:#c0392b; font-weight:bold;' : '' }}">{{ $l['en_retard'] }}</td>
    </tr>
    @empty
    <tr><td colspan="5" style="{{ $td }} color:#777;">{{ __('Aucun courrier orienté vers un destinataire.') }}</td></tr>
    @endforelse
</table>
<p style="font-size:10px; color:#777; margin-top:6px;">{{ __('« En cours » et « En retard » : situation au :date.', ['date' => $genereLe->format('d/m/Y H:i')]) }} {{ __('Délai = de l\'enregistrement à l\'Accueil jusqu\'à la clôture.') }}</p>
