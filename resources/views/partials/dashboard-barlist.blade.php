{{-- Barres horizontales (une seule teinte = une grandeur) : un libellé,
     une barre proportionnelle, la valeur, et le nombre en retard (icône +
     texte, jamais la couleur seule). $retards : [libellé => nombre].
     $lien (facultatif) : fn ($libellé, $retard = false) => URL de la liste
     exacte que la barre compte ; toute la ligne devient alors cliquable. --}}
@php
    $max = max(1, (int) ($counts->max() ?? 1));
    $retards = $retards ?? [];
    $lien = $lien ?? null;
@endphp
<div class="dash-card">
    <div class="dash-card-head">
        <div>
            <span class="dash-eyebrow">{{ __($eyebrow) }}</span>
            <h4>{{ __($title) }}</h4>
        </div>
    </div>
    @if($labels->isEmpty())
        <p class="dash-empty">{{ __($vide ?? 'Aucun courrier pour le moment.') }}</p>
    @else
    <ul class="dash-bars">
        @foreach($labels as $i => $label)
        @php
            $n = $counts[$i];
            $r = $retards[$label] ?? 0;
            $affiche = \App\Models\Tabdepot::traduireDestinataire($label);
            $url = $lien ? $lien($label) : null;
            $urlRetard = $lien && $r ? $lien($label, true) : null;
        @endphp
        <li class="{{ $url ? 'is-link' : '' }}" @if($url) data-href="{{ $url }}" @endif>
            @if($url)
            <a href="{{ $url }}" class="dash-bar-label" title="{{ __('Voir ces courriers') }} : {{ $affiche }}">{{ $affiche }}</a>
            @else
            <span class="dash-bar-label" title="{{ $affiche }}">{{ $affiche }}</span>
            @endif
            <span class="dash-bar-track"><span class="dash-bar-fill" style="width: {{ max(3, round($n / $max * 100)) }}%"></span></span>
            <span class="dash-bar-value">{{ $n }}</span>
            @if($r)
                @if($urlRetard)
                <a href="{{ $urlRetard }}" class="dash-bar-late" title="{{ __(':n en retard', ['n' => $r]) }}"><i class="fas fa-exclamation-triangle"></i> {{ $r }}</a>
                @else
                <span class="dash-bar-late" title="{{ __(':n en retard', ['n' => $r]) }}"><i class="fas fa-exclamation-triangle"></i> {{ $r }}</span>
                @endif
            @endif
        </li>
        @endforeach
    </ul>
    @endif
</div>
