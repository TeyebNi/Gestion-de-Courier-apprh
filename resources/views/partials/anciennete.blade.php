{{-- Depuis combien de jours le courrier attend à son étape actuelle, coloré
     selon le retard (Tabdepot::JOURS_A_SURVEILLER / JOURS_EN_RETARD). Rien
     pour un courrier clôturé. $demande doit être défini par la vue appelante. --}}
@php
    $jours = $demande->joursALEtape();
@endphp
@if($jours !== null)
    @php
        $classe = $jours >= \App\Models\Tabdepot::JOURS_EN_RETARD ? 'badge-danger'
            : ($jours >= \App\Models\Tabdepot::JOURS_A_SURVEILLER ? 'badge-warning' : 'badge-light');
        $texte = $jours === 0 ? "aujourd'hui" : ($jours === 1 ? 'depuis 1 jour' : "depuis {$jours} jours");
    @endphp
    <span class="badge {{ $classe }}" title="À cette étape {{ $texte }}">
        <i class="far fa-clock"></i> {{ $texte }}
    </span>
@endif
