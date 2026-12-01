{{-- Bandeau des filtres ouverts depuis le tableau de bord : la liste dit ce
     qu'elle montre (« En retard », « Chez Service X »...), avec un lien pour
     tout réafficher. $route : la page courante. --}}
@php
    $filtresActifs = \App\Models\Tabdepot::filtresTableauDeBordActifs(request()->only(\App\Models\Tabdepot::FILTRES_TABLEAU_DE_BORD));
@endphp
@if($filtresActifs)
<div class="filtres-actifs">
    <i class="fas fa-filter"></i>
    <span>{{ __('Filtre') }} :</span>
    @foreach($filtresActifs as $libelle)
        <span class="filtre-chip">{{ $libelle }}</span>
    @endforeach
    <a href="{{ route($route, request()->except(array_merge(\App\Models\Tabdepot::FILTRES_TABLEAU_DE_BORD, ['page', 'demandes_page', 'traitees_page', 'annotees_page', 'a_envoyer_page', 'copies_page']))) }}" class="filtre-clear" title="{{ __('Retirer le filtre et tout afficher') }}">
        <i class="fas fa-times"></i> {{ __('Tout afficher') }}
    </a>
</div>
<style>
    .filtres-actifs { position: relative; z-index: 3; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 36px 0 16px; padding: 10px 14px;
        background: #fff8ef; border: 1px solid #f6d3a8; border-radius: 12px; color: #7a4a12; font-size: 13px; }
    .filtre-chip { background: #e8862c; color: #fff; border-radius: 999px; padding: 3px 12px; font-weight: 600; }
    .filtre-clear { margin-inline-start: auto; font-weight: 600; color: #7a4a12 !important; }
</style>
@endif
