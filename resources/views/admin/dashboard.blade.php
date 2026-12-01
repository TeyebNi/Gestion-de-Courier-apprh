@extends('layouts.master')

@section('title')
{{ __('Tableau de bord') }}
@endsection

@section('content')

@include('partials.dashboard-styles')

@php
    $listeRoute = $listeRoute ?? null;
    $surCabinet = $listeRoute === 'circuit.fatou.index';
    // Étape du circuit -> filtre de la liste (le parcours est cliquable).
    $stageFiltres = [
        "À l'accueil" => 'accueil',
        'Chez le Cabinet de Maire' => 'fatou',
        'Chez un service' => 'service',
        "Chez l'Adjoint au Maire" => 'maire_adjoint',
        'Chez le Conseiller' => 'conseiller',
        'Clôturée' => 'cloture',
    ];
    $stageIcones = [
        "À l'accueil" => 'fa-inbox',
        'Chez le Cabinet de Maire' => 'fa-pen-nib',
        'Chez un service' => 'fa-briefcase',
        "Chez l'Adjoint au Maire" => 'fa-user-tie',
        'Chez le Conseiller' => 'fa-user',
        'Clôturée' => 'fa-check-circle',
    ];
@endphp

<div class="dash">

    {{-- ===== Bandeau d'accueil ===== --}}
    <section class="dash-hero">
        <div class="dash-hero-text">
            <span class="dash-role"><i class="fas fa-id-badge"></i> {{ __($roleLabel) }}</span>
            <h3>{{ __('Bonjour, :name', ['name' => auth()->user()->name]) }}</h3>
            <p>{{ __('Bienvenue sur le tableau de bord — Gestion de Courrier') }}</p>
            <div class="dash-hero-meta">
                <span><i class="far fa-calendar-alt"></i> {{ now()->locale(app()->getLocale())->translatedFormat('l d F Y') }}</span>
                <span class="dash-clock"><i class="far fa-clock"></i> <time id="dashClock" datetime="{{ now()->toIso8601String() }}">{{ now()->format('H:i:s') }}</time></span>
                @if($retardCount > 0)
                    @if($retardUrl)
                    <a href="{{ $retardUrl }}" class="dash-alert">
                    @else
                    <span class="dash-alert">
                    @endif
                        <i class="fas fa-exclamation-triangle"></i>
                        {{ __(':n courrier(s) en retard', ['n' => $retardCount]) }}
                    @if($retardUrl)</a>@else</span>@endif
                @else
                <span class="dash-ok"><i class="fas fa-check-circle"></i> {{ __('Aucun courrier en retard') }}</span>
                @endif
            </div>
        </div>
        <nav class="dash-actions" aria-label="{{ __('Actions rapides') }}">
            @foreach($actions as [$label, $icone, $url])
            <a href="{{ $url }}" class="dash-action" title="{{ __($label) }}" aria-label="{{ __($label) }}" data-toggle="tooltip"><i class="fas {{ $icone }}"></i></a>
            @endforeach
        </nav>
    </section>

    {{-- ===== Chiffres clés ===== --}}
    @php $nbTuiles = count($tuiles); @endphp
    <section class="dash-tiles" style="--cols: {{ $nbTuiles === 6 ? 3 : min($nbTuiles, 5) }};">
        @foreach($tuiles as $t)
            @include('partials.dashboard-tile', ['t' => $t])
        @endforeach
    </section>

    @if(! $isAdmin && ! $isPlainUser && ! $isCabinet)
    {{-- ===================== Destinataire ===================== --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <span class="dash-eyebrow">{{ __('Priorités') }}</span>
                        <h4>{{ __('À traiter en priorité') }}</h4>
                    </div>
                    <a href="{{ route('circuit.service.index') }}" class="dash-link" title="{{ __('Voir tous les courriers') }}"><i class="fas fa-arrow-right"></i></a>
                </div>
                @include('partials.dashboard-table', ['rows' => $prioritaires, 'mode' => 'priorite', 'vide' => 'Aucun courrier en attente. Bravo !'])
            </div>
        </div>
        <div class="col-lg-5">
            <div class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <span class="dash-eyebrow">{{ __('Suivi dans le temps') }}</span>
                        <h4>{{ __('Évolution des Courriers (6 derniers mois)') }}</h4>
                    </div>
                </div>
                <div class="dash-chart"><canvas id="evolutionChart" role="img" aria-label="{{ __('Évolution des Courriers (6 derniers mois)') }}"></canvas></div>
                <p class="dash-note">{{ __('Courriers reçus par votre service, par mois de réception') }}</p>
            </div>
        </div>
    </div>

    <div class="dash-card">
        <div class="dash-card-head">
            <div>
                <span class="dash-eyebrow">{{ __('Activité récente') }}</span>
                <h4>{{ __('Derniers Courriers de votre Service') }}</h4>
            </div>
        </div>
        @include('partials.dashboard-table', ['rows' => $recentServiceDemandes, 'mode' => 'activite', 'vide' => 'Aucun courrier pour le moment.'])
    </div>

    @else
    {{-- ============ Admin, Accueil, Cabinet : vue de la commune ============ --}}

    {{-- Parcours du courrier --}}
    <div class="dash-card">
        <div class="dash-card-head">
            <div>
                <span class="dash-eyebrow">{{ __("Vue d'ensemble") }}</span>
                <h4>{{ __('Courriers par Étape du Circuit') }}</h4>
            </div>
        </div>
        @if($stageLabels->isEmpty())
            <p class="dash-empty">{{ __('Aucun courrier pour le moment.') }}</p>
        @else
        <div class="dash-pipeline">
            @foreach($stageLabels as $i => $label)
                @php
                    $filtre = $stageFiltres[$label] ?? null;
                    $lien = match (true) {
                        ! $listeRoute => null,
                        $surCabinet && $filtre === 'accueil' => null,
                        $surCabinet && $filtre === 'fatou' => route('circuit.fatou.index'),
                        default => route($listeRoute, ['statut' => $filtre]),
                    };
                @endphp
                @if($i > 0)<i class="fas fa-chevron-right dash-pipe-arrow" aria-hidden="true"></i>@endif
                @if($lien)
                <a href="{{ $lien }}" class="dash-step {{ $label === 'Clôturée' ? 'is-done' : '' }}" title="{{ __('Voir ces courriers') }}">
                @else
                <div class="dash-step {{ $label === 'Clôturée' ? 'is-done' : '' }}">
                @endif
                    <i class="fas {{ $stageIcones[$label] ?? 'fa-circle' }}"></i>
                    <strong>{{ $stageCounts[$i] }}</strong>
                    <span>{{ __($label) }}</span>
                @if($lien)</a>@else</div>@endif
            @endforeach
        </div>
        @endif
    </div>

    <div class="row">
        <div class="col-lg-{{ $isPlainUser ? 12 : 8 }}">
            <div class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <span class="dash-eyebrow">{{ __('Suivi dans le temps') }}</span>
                        <h4>{{ __('Évolution des Courriers (6 derniers mois)') }}</h4>
                    </div>
                </div>
                <div class="dash-chart"><canvas id="evolutionChart" role="img" aria-label="{{ __('Évolution des Courriers (6 derniers mois)') }}"></canvas></div>
                <p class="dash-note">{{ __($isCabinet ? 'Reçus au Cabinet : par date de réception. Départ : par date d\'envoi.' : 'Reçus : par date de réception. Départ : par date d\'envoi.') }}</p>
            </div>
        </div>
        @unless($isPlainUser)
        <div class="col-lg-4">
            @include('partials.dashboard-barlist', [
                'eyebrow' => 'Détail',
                'title' => 'Clôtures par Résolution',
                'labels' => $clotureLabels,
                'counts' => $clotureCounts,
                'retards' => [],
                'vide' => 'Aucune clôture pour le moment.',
                'lien' => $listeRoute ? fn ($label, $retard = false) => isset($clotureKeys[$label]) ? route($listeRoute, ['statut' => 'cloture', 'resolution' => $clotureKeys[$label]]) : null : null,
            ])
        </div>
        @endunless
    </div>

    @unless($isPlainUser)
    @include('partials.dashboard-workload-charts')
    @endunless

    @if($isCabinet)
    <div class="dash-card">
        <div class="dash-card-head">
            <div>
                <span class="dash-eyebrow">{{ __('Cabinet de Maire') }}</span>
                <h4>{{ __('Courriers en attente') }} <small class="dash-muted">— {{ __('les plus anciens d\'abord') }}</small></h4>
            </div>
            <a href="{{ route('circuit.fatou.index') }}" class="dash-link" title="{{ __('Aller au Cabinet de Maire') }}"><i class="fas fa-arrow-right"></i></a>
        </div>
        @include('partials.dashboard-table', ['rows' => $recentQueue, 'mode' => 'file', 'vide' => 'Aucun courrier en attente.'])
    </div>
    @else
    <div class="dash-card">
        <div class="dash-card-head">
            <div>
                <span class="dash-eyebrow">{{ __($isPlainUser ? 'Guichet' : 'Activité récente') }}</span>
                <h4>{{ __('Derniers Courriers Déposés') }}</h4>
            </div>
            @if(auth()->user()->canAccessDepot())
            <a href="{{ route('depot.index') }}" class="dash-link" title="{{ __('Voir tous les courriers') }}"><i class="fas fa-arrow-right"></i></a>
            @endif
        </div>
        @include('partials.dashboard-table', ['rows' => $isPlainUser ? $recentDemandesUser : $recentDemandes, 'mode' => 'depot', 'vide' => 'Aucun courrier pour le moment.'])
    </div>
    @endif

    @endif
</div>

@endsection

@section('scripts')
<script src="{{ asset('assets/js/plugins/chartjs.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Heure en direct (horloge du serveur, avancée chaque seconde).
    var horloge = document.getElementById('dashClock');
    if (horloge) {
        var decalage = new Date(horloge.getAttribute('datetime')).getTime() - Date.now();
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        setInterval(function () {
            var d = new Date(Date.now() + decalage);
            horloge.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        }, 1000);
    }

    // Lignes de tableau et barres cliquables : ouvrent la liste ou le courrier.
    document.querySelectorAll('.dash [data-href]').forEach(function (tr) {
        tr.addEventListener('click', function (e) {
            if (e.target.closest('a, button')) { return; }
            window.location = tr.dataset.href;
        });
    });

    var canvas = document.getElementById('evolutionChart');
    if (!canvas || typeof Chart === 'undefined') { return; }

    var rtl = document.documentElement.dir === 'rtl';
    var departs = @json($departCounts ?? null);
    var moisCles = @json($monthKeys ?? []);
    var lienArrivees = @json(isset($listeRoute) && $listeRoute ? route($listeRoute) : null);
    var lienDeparts = @json(auth()->user()->canAccessDepart() ? route('depart.index') : null);
    var datasets = [{
        label: @json(__('Courriers reçus')),
        data: @json($monthCounts),
        borderColor: '#257de0',
        backgroundColor: 'rgba(37,125,224,0.10)',
        fill: true,
        cubicInterpolationMode: 'monotone',
        borderWidth: 2,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointBackgroundColor: '#257de0',
        pointBorderColor: '#ffffff',
        pointBorderWidth: 2
    }];
    if (departs) {
        datasets.push({
            label: @json(__('Courriers départ')),
            data: departs,
            borderColor: '#f47230',
            backgroundColor: 'transparent',
            fill: false,
            cubicInterpolationMode: 'monotone',
            borderWidth: 2,
            borderDash: [6, 4],
            pointRadius: 4,
            pointHoverRadius: 6,
            pointStyle: 'rectRot',
            pointBackgroundColor: '#f47230',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2
        });
    }

    new Chart(canvas, {
        type: 'line',
        data: { labels: @json($months), datasets: datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            // Clic sur un mois : les courriers reçus (ou envoyés, si on vise
            // la courbe du départ) ce mois-là.
            onClick: function (evt, elements, chart) {
                var pts = chart.getElementsAtEventForMode(evt, 'nearest', { intersect: false }, true);
                if (!pts.length) { return; }
                var mois = moisCles[pts[0].index];
                var base = pts[0].datasetIndex === 1 ? lienDeparts : lienArrivees;
                if (base && mois) { window.location = base + (base.indexOf('?') < 0 ? '?' : '&') + 'mois=' + mois; }
            },
            onHover: function (evt, elements) {
                evt.native.target.style.cursor = elements.length && (lienArrivees || lienDeparts) ? 'pointer' : 'default';
            },
            layout: { padding: { top: 6 } },
            scales: {
                x: { reverse: rtl, grid: { display: false }, border: { display: false }, ticks: { color: '#6b7280', font: { size: 11 } } },
                y: { beginAtZero: true, position: rtl ? 'right' : 'left', border: { display: false },
                     grid: { color: '#eef0f4' }, ticks: { precision: 0, color: '#6b7280', font: { size: 11 } } }
            },
            plugins: {
                legend: {
                    display: datasets.length > 1,
                    position: 'top',
                    align: rtl ? 'end' : 'start',
                    rtl: rtl,
                    labels: { usePointStyle: true, boxWidth: 8, color: '#374151', font: { size: 12 } }
                },
                tooltip: {
                    rtl: rtl,
                    backgroundColor: '#0c2646',
                    padding: 10,
                    cornerRadius: 8,
                    usePointStyle: true
                }
            }
        }
    });
});
</script>
@endsection
