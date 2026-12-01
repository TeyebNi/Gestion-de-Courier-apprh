@extends('layouts.master')

@section('title')
{{ __('Tableau de bord') }}
@endsection

@section('content')

<style>
    /* ---- Bannière d'accueil ---- */
    .dash-hero {
        background: linear-gradient(120deg, #0c2646 0%, #16233d 55%, #1d3457 100%);
        border-radius: 12px;
        padding: 28px 32px;
        margin-bottom: 24px;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        box-shadow: 0 8px 24px rgba(12, 38, 70, 0.18);
    }
    .dash-hero h3 {
        font-weight: 700;
        margin: 0 0 4px;
        font-size: 1.5rem;
    }
    .dash-hero p {
        margin: 0;
        color: rgba(255, 255, 255, 0.75);
        font-size: 0.9rem;
    }
    .dash-hero .dash-hero-date {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 30px;
        padding: 8px 18px;
        font-size: 0.85rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .dash-hero .dash-hero-date i { color: #e8862c; margin-right: 6px; }

    /* ---- Cartes statistiques : icônes en pastille + accent couleur ---- */
    .dashboard-page .card-stats,
    .dashboard-page .card-chart,
    .dashboard-page .card-tasks {
        border: none;
        border-top: 3px solid #e2e6ea;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .dashboard-page .card-stats:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
    }
    .dashboard-page .card-stats .icon-big {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(44, 168, 255, 0.12);
    }
    .dashboard-page .card-stats .icon-big i { font-size: 22px; }
    .dashboard-page .card-stats:has(.text-info) { border-top-color: #2CA8FF; }
    .dashboard-page .card-stats:has(.text-info) .icon-big { background: rgba(44, 168, 255, 0.12); }
    .dashboard-page .card-stats:has(.text-primary) { border-top-color: #e8862c; }
    .dashboard-page .card-stats:has(.text-primary) .icon-big { background: rgba(232, 134, 44, 0.14); }
    .dashboard-page .card-stats:has(.text-success) { border-top-color: #18ce0f; }
    .dashboard-page .card-stats:has(.text-success) .icon-big { background: rgba(24, 206, 15, 0.12); }
    .dashboard-page .card-stats:has(.text-warning) { border-top-color: #FFA534; }
    .dashboard-page .card-stats:has(.text-warning) .icon-big { background: rgba(255, 165, 52, 0.14); }
    .dashboard-page .card-stats:has(.text-danger) { border-top-color: #FB404B; }
    .dashboard-page .card-stats:has(.text-danger) .icon-big { background: rgba(251, 64, 75, 0.12); }

    .dashboard-page .card-chart,
    .dashboard-page .card-tasks { border-top-color: #1d3457; }
    .dashboard-page .card-header .card-title { font-weight: 700; color: #2c3e50; }
    .dashboard-page .table thead th { color: #1d3457 !important; }

    /* ---- Grilles de répartition (par service/personne/étape) : mêmes
       cartes que les KPI, en plus compact pour tenir à plusieurs par ligne. */
    .dashboard-page .card-stats-mini .icon-big { width: 42px; height: 42px; }
    .dashboard-page .card-stats-mini .icon-big i { font-size: 17px; }
    .dashboard-page .card-stats-mini .card-category {
        font-size: 0.76rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
        margin-bottom: 2px;
    }
    .dashboard-page .card-stats-mini .card-title { font-size: 1.35rem; margin-bottom: 0; }
    .dashboard-page .card-stats-mini .card-body { padding: 12px 14px; }
</style>

<div class="dashboard-page">

<div class="dash-hero">
    <div>
        <h3>{{ __('Bonjour, :name', ['name' => auth()->user()->name]) }} 👋</h3>
        <p>{{ __('Bienvenue sur le tableau de bord — Gestion de Courrier') }}</p>
    </div>
    <div class="dash-hero-date">
        <i class="now-ui-icons ui-1_calendar-60"></i>{{ now()->format('d/m/Y') }} · {{ now()->format('H:i') }}
    </div>
</div>

@if($isPlainUser)

<!-- KPI cards -->
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons ui-1_calendar-60 text-info"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Aujourd\'hui') }}</p>
                            <h4 class="card-title">{{ $totalDemandesToday }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons files_box"></i> {{ __('Courriers déposés aujourd\'hui') }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons files_single-copy-04 text-primary"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Cette semaine') }}</p>
                            <h4 class="card-title">{{ $totalDemandesWeek }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons ui-1_calendar-60"></i> {{ __('Du lundi à aujourd\'hui') }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons files_paper text-success"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Total Général') }}</p>
                            <h4 class="card-title">{{ $totalDemandesAll }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons arrows-1_refresh-69"></i> {{ __('Depuis le début') }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons ui-1_send text-danger"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('En attente d\'envoi') }}</p>
                            <h4 class="card-title">{{ $totalEnAttenteEnvoi }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <a href="{{ route('depot.index') }}">
                        <i class="now-ui-icons arrows-1_share-66"></i> {{ __('Pas encore envoyées au Cabinet') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons ui-1_simple-delete text-danger"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('En Corbeille') }}</p>
                            <h4 class="card-title">{{ $totalCorbeille }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <a href="{{ route('depot.trashed') }}">
                        <i class="now-ui-icons arrows-1_refresh-69"></i> {{ __('Courriers supprimés') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@include('partials.dashboard-workload-charts')

<!-- Évolution -->
<div class="row">
    <div class="col-lg-12">
        <div class="card card-chart">
            <div class="card-header">
                <h5 class="card-category">{{ __('Suivi dans le temps') }}</h5>
                <h4 class="card-title">{{ __('Évolution des Courriers (6 derniers mois)') }}</h4>
            </div>
            <div class="card-body">
                <div class="chart-area">
                    <canvas id="evolutionChart"></canvas>
                </div>
            </div>
            <div class="card-footer">
                <div class="stats">
                    <i class="now-ui-icons arrows-1_refresh-69"></i> {{ __('Basé sur la date de réception des courriers') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Derniers courriers -->
<div class="row">
    <div class="col-md-12">
        <div class="card card-tasks">
            <div class="card-header">
                <h5 class="card-category">{{ __('Guichet') }}</h5>
                <h4 class="card-title">{{ __('Derniers Courriers Déposés') }}</h4>
            </div>
            <div class="card-body">
                <div class="table-full-width table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Enregistrée le') }}</th>
                        </thead>
                        <tbody>
                            @forelse($recentDemandesUser as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td>{{ $d->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ __('Aucun courrier pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <a href="{{ route('depot.index') }}">
                        <i class="now-ui-icons files_box"></i> {{ __('Voir tous les courriers') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@elseif($isCabinet)

<!-- Dashboard minimal Cabinet de Maire -->
<div class="row justify-content-center">
    <div class="col-lg-5 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons ui-1_bell-53 text-danger"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ $queueLabel }}</p>
                            <h4 class="card-title">{{ $pendingCount }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <a href="{{ $queueRoute }}">
                        <i class="now-ui-icons arrows-1_share-66"></i>
                        {{ __('Aller au Cabinet de Maire') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons arrows-1_share-66 text-success"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Annotées') }}</p>
                            <h4 class="card-title">{{ $totalAnnotees }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons ui-1_send"></i> {{ __('Total des annotations saisies') }}
                </div>
            </div>
        </div>
    </div>
</div>

@include('partials.dashboard-workload-charts')

<div class="row">
    <div class="col-md-12">
        <div class="card card-tasks">
            <div class="card-header">
                <h5 class="card-category">{{ __('Cabinet de Maire') }}</h5>
                <h4 class="card-title">{{ __('Courriers en attente') }}</h4>
            </div>
            <div class="card-body">
                <div class="table-full-width table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Enregistrée le') }}</th>
                        </thead>
                        <tbody>
                            @forelse($recentQueue as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td>{{ $d->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ __('Aucun courrier en attente.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@else
<div class="row">
    @if($isAdmin)
    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons files_paper text-info"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Nombre de Courriers') }}</p>
                            <h4 class="card-title">{{ $totalDemandes }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons files_box"></i> {{ $isAdmin ? 'Total déposé au guichet' : 'Concernant votre service' }}
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons shopping_delivery-fast text-primary"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Courriers Assignés') }}</p>
                            <h4 class="card-title">{{ $totalDemandesAssignees }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons location_compass-05"></i>
                    {{ $isAdmin ? 'Tous services confondus' : 'Pour votre service' }}
                </div>
            </div>
        </div>
    </div>

    @if(!$isAdmin)
    <div class="col-lg-3 col-md-6">
        <div class="card card-stats">
            <div class="card-body">
                <div class="row">
                    <div class="col-5 col-md-4">
                        <div class="icon-big text-center icon-warning">
                            <i class="now-ui-icons business_briefcase-24 text-danger"></i>
                        </div>
                    </div>
                    <div class="col-7 col-md-8">
                        <div class="numbers">
                            <p class="card-category">{{ __('Courriers en Cours') }}</p>
                            <h4 class="card-title">{{ $totalEnCours }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons ui-1_email-85"></i> {{ __('En attente de clôture par votre service') }}
                </div>
            </div>
        </div>
    </div>
    @endif

</div>

@if($isAdmin)
    @include('partials.dashboard-workload-charts')
@endif

<!-- Évolution -->
<div class="row">
    <div class="col-lg-12">
        <div class="card card-chart">
            <div class="card-header">
                <h5 class="card-category">{{ __('Suivi dans le temps') }}</h5>
                <h4 class="card-title">{{ __('Évolution des Courriers (6 derniers mois)') }}</h4>
            </div>
            <div class="card-body">
                <div class="chart-area">
                    <canvas id="evolutionChart"></canvas>
                </div>
            </div>
            <div class="card-footer">
                <div class="stats">
                    <i class="now-ui-icons arrows-1_refresh-69"></i> {{ __('Basé sur la date de réception des courriers') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Derniers courriers -->
<div class="row">
    <div class="col-lg-12">
        <div class="card card-tasks">
            <div class="card-header">
                <h5 class="card-category">{{ __('Activité récente') }}</h5>
                <h4 class="card-title">{{ $isAdmin ? 'Derniers Courriers Déposés' : 'Derniers Courriers de votre Service' }}</h4>
            </div>
            <div class="card-body">
                <div class="table-full-width table-responsive">
                    @if($isAdmin)
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Enregistrée le') }}</th>
                        </thead>
                        <tbody>
                            @forelse($recentDemandes as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td>{{ $d->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">{{ __('Aucun courrier pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    @else
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Dernière mise à jour') }}</th>
                        </thead>
                        <tbody>
                            @forelse($recentServiceDemandes as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:180px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td><span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($d->statut_circuit) }}">{{ $d->statutLabelAffiche() }}</span></td>
                                <td>{{ $d->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ __('Aucun courrier pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
            <div class="card-footer">
                <hr>
                <div class="stats">
                    <i class="now-ui-icons loader_refresh"></i> {{ __('Mis à jour à l\'instant') }}
                </div>
            </div>
        </div>
    </div>
</div>

@endif

</div>

@endsection

@section('scripts')
@if(!$isPlainUser && !$isCabinet)
<script src="{{ asset('assets/js/plugins/chartjs.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var months = @json($months);
    var monthCounts = @json($monthCounts);

    new Chart(document.getElementById('evolutionChart'), {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: @json(__('Courriers')),
                data: monthCounts,
                borderColor: '#e8862c',
                backgroundColor: 'rgba(232,134,44,0.15)',
                fill: true,
                tension: 0.35,
                pointBackgroundColor: '#e8862c',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { display: false } }
        }
    });

});
</script>
@elseif($isPlainUser)
<script src="{{ asset('assets/js/plugins/chartjs.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var months = @json($months);
    var monthCounts = @json($monthCounts);

    new Chart(document.getElementById('evolutionChart'), {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: @json(__('Courriers')),
                data: monthCounts,
                borderColor: '#e8862c',
                backgroundColor: 'rgba(232,134,44,0.15)',
                fill: true,
                tension: 0.35,
                pointBackgroundColor: '#e8862c',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
@endif
@endsection