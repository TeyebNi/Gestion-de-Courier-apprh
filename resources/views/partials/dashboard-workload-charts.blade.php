{{-- Charge de travail par destinataire : courriers en cours chez chacun,
     dont en retard — services, Adjoints au Maire et Conseillers côte à côte. --}}
@php
    $blocs = array_values(array_filter([
        ['Courriers par Service', $serviceLabels, $serviceCounts, $serviceRetards, 'Aucun courrier en cours dans les services.'],
        $maireAdjointLabels->isNotEmpty() ? ['Courriers par Adjoint au Maire', $maireAdjointLabels, $maireAdjointCounts, $maireAdjointRetards, null] : null,
        $conseillerLabels->isNotEmpty() ? ['Courriers par Conseiller', $conseillerLabels, $conseillerCounts, $conseillerRetards, null] : null,
    ]));
    $col = 12 / count($blocs);
    // Chaque barre ouvre les courriers en cours chez ce destinataire ; le
    // badge rouge, seulement ceux qui sont en retard.
    $listeRoute = $listeRoute ?? null;
    $lienCharge = $listeRoute
        ? fn ($label, $retard = false) => route($listeRoute, array_filter([
            'statut' => 'en_cours',
            'destinataire' => $label,
            'retard' => $retard ? 1 : null,
        ]))
        : null;
@endphp
<div class="row">
    @foreach($blocs as [$titre, $labels, $counts, $retards, $vide])
    <div class="col-lg-{{ $col }}">
        @include('partials.dashboard-barlist', [
            'eyebrow' => 'Charge de travail',
            'title' => $titre,
            'labels' => $labels,
            'counts' => $counts,
            'retards' => $retards,
            'vide' => $vide,
            'lien' => $lienCharge,
        ])
    </div>
    @endforeach
</div>