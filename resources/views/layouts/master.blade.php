<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('assets/img/apple-icon.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <title>
@yield('title')
    </title>
    <meta content='width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0, shrink-to-fit=no' name='viewport' />
    <!--     Fonts and icons     -->
    <link href="{{ asset('assets/fonts/montserrat/200.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/fonts/montserrat/400.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/fonts/montserrat/700.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/fontawesome/css/all.min.css') }}" rel="stylesheet">
    <!-- CSS Files -->
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/now-ui-dashboard.css?v=1.0.1') }}" rel="stylesheet" />
    <!-- CSS Just for demo purpose, don't include it in your project -->
    <link href="{{ asset('assets/demo/demo.css') }}" rel="stylesheet" />
    <style>
        /* Sidebar personnalisé : dégradé bleu marine élégant, cohérent avec le reste de l'application */
        .sidebar[data-color="blue"]:after {
            background: #16233d;
            background: linear-gradient(180deg, #0c2646 0%, #16233d 55%, #1d3457 100%);
        }
        .sidebar .logo {
            border-bottom: 1px solid rgba(255,255,255,0.15);
        }
        .sidebar[data-color="blue"] .nav li.active > a,
        .sidebar[data-color="blue"] .nav li.active > a i {
            color: #e8862c;
        }
        .sidebar .nav li > a {
            transition: all 0.2s ease-in-out;
        }
        .sidebar .nav li:not(.active) > a:hover {
            color: #ffffff !important;
            opacity: 0.85;
        }

        /* Bordures verticales entre les colonnes de tous les tableaux de l'application */
        .table th,
        .table td {
            border-right: 2px solid #adb5bd;
            border-top: 2px solid #adb5bd;
        }
        .table th:last-child,
        .table td:last-child {
            border-right: none;
        }
        .table thead th {
            border-top: 2px solid #adb5bd !important;
            border-bottom: 2px solid #adb5bd !important;
            border-right: 2px solid #adb5bd !important;
        }
        .table thead th:last-child {
            border-right: none !important;
        }
        /* ---- Interface en arabe : lecture de droite à gauche ---- */
        html[dir="rtl"] body,
        html[dir="rtl"] .btn,
        html[dir="rtl"] .form-control,
        html[dir="rtl"] h1, html[dir="rtl"] h2, html[dir="rtl"] h3, html[dir="rtl"] h4, html[dir="rtl"] h5,
        html[dir="rtl"] .sidebar .nav p,
        html[dir="rtl"] .card-title,
        html[dir="rtl"] .card-category {
            font-family: Tahoma, "Segoe UI", Arial, sans-serif;
        }
        html[dir="rtl"] body { text-align: right; }
        html[dir="rtl"] .table th, html[dir="rtl"] .table td { text-align: right; }
        html[dir="rtl"] .table th:last-child, html[dir="rtl"] .table td:last-child { border-right: 2px solid #adb5bd; }
        html[dir="rtl"] .table th:first-child, html[dir="rtl"] .table td:first-child { border-right: none; }
        html[dir="rtl"] .text-right { text-align: left !important; }
        html[dir="rtl"] .ml-2 { margin-left: 0 !important; margin-right: .5rem !important; }
        html[dir="rtl"] .mr-2 { margin-right: 0 !important; margin-left: .5rem !important; }
        html[dir="rtl"] .dropdown-menu-right { right: auto; left: 0; text-align: right; }
        html[dir="rtl"] .modal-header .close { margin: -1rem auto -1rem -1rem; }
        html[dir="rtl"] .custom-file-label::after { right: auto; left: 0; border-left: none; border-right: inherit; }
        html[dir="rtl"] .sidebar .nav i { float: right; margin-right: 0; margin-left: 12px; }
        html[dir="rtl"] .sidebar .nav p { text-align: right; }
        html[dir="rtl"] .sidebar .logo a.logo-mini { float: right; margin-left: 12px; margin-right: 10px; }
        @media (min-width: 992px) {
            html[dir="rtl"] .sidebar { left: auto; right: 0; }
            html[dir="rtl"] .main-panel { float: left; }
        }
        /* Sélecteur de langue */
        .lang-switch { font-weight: 700; padding: 0.5rem 0.7rem; }
    </style>
</head>

<body class="">
    <div class="wrapper ">
        <div class="sidebar" data-color="blue"><!-- Tip 1: You can change the color sidebar using: data-color="blue | green | orange | red | yellow"-->
            <div class="logo">
                <a href="{{ route('dashboard') }}" class="simple-text logo-mini">
                    {{ __('Gt') }}
                </a>
                <a href="{{ route('dashboard') }}" class="simple-text logo-normal">
                    {{ __('Courier') }}
                </a>
            </div>
            <div class="sidebar-wrapper">
                <ul class="nav">
                    <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <a href="{{ route('dashboard') }}">
                            <i class="now-ui-icons design_app"></i>
                            <p>{{ __('Dashboard') }}</p>
                        </a>
                    </li>
                    @if(auth()->check() && auth()->user()->isFullAdmin())
                    <li class="{{ request()->is('orientation*') ? 'active' : '' }}">
                        <a href="{{ route('orientation.index') }}">
                            <i class="now-ui-icons location_compass-05"></i>
                            <p>{{ __('Orientation') }}</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->canAccessDepot())
                    @php
                        $pendingSendCount = \App\Models\Tabdepot::where('statut_circuit', 'accueil')->count();
                    @endphp
                    <li class="{{ request()->is('depot') || request()->is('depot/*') ? 'active' : '' }}">
                        <a href="{{ route('depot.index') }}">
                            <i class="now-ui-icons files_box"></i>
                            <p>
                                {{ __('Dépôt des Courriers') }}
                                @if($pendingSendCount > 0)
                                    <span class="badge badge-warning" title="{{ __('En attente d\'envoi au Cabinet') }}">{{ $pendingSendCount }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="{{ request()->is('depot-corbeille*') ? 'active' : '' }}">
                        <a href="{{ route('depot.trashed') }}">
                            <i class="fas fa-trash-restore"></i>
                            <p>{{ __('Corbeille') }}</p>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->canAccessDepart())
                    <li class="{{ request()->is('courrier-depart*') ? 'active' : '' }}">
                        <a href="{{ route('depart.index') }}">
                            <i class="fas fa-paper-plane"></i>
                            <p>{{ __('Courrier Départ') }}</p>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->canAccessCabinet())
                    <li class="{{ request()->is('circuit/fatou*') ? 'active' : '' }}">
                        <a href="{{ route('circuit.fatou.index') }}">
                            <i class="now-ui-icons arrows-1_share-66"></i>
                            <p>{{ __('Circuit - Cabinet de Maire') }}</p>
                        </a>
                    </li>
                    @endif
                    @if(!empty(auth()->user()->service) || auth()->user()->canAccessAllServices())
                    <li class="{{ request()->is('circuit/service*') ? 'active' : '' }}">
                        <a href="{{ route('circuit.service.index') }}">
                            <i class="now-ui-icons {{ auth()->user()->specialServiceLabel() ? 'users_single-02' : 'business_briefcase-24' }}"></i>
                            <p>{{ __(auth()->user()->specialServiceLabel() ? 'Mes Courriers' : 'Courriers du Service') }}</p>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->canAccessSuivi())
                    <li class="{{ request()->is('circuit/suivi*') ? 'active' : '' }}">
                        <a href="{{ route('circuit.suivi') }}">
                            <i class="now-ui-icons ui-1_zoom-bold"></i>
                            <p>{{ __('Suivi des Courriers') }}</p>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->canAccessRapports())
                    <li class="{{ request()->is('rapports*') ? 'active' : '' }}">
                        <a href="{{ route('rapports.index') }}">
                            <i class="fas fa-chart-bar"></i>
                            <p>{{ __('Rapport mensuel') }}</p>
                        </a>
                    </li>
                    @endif
                    @if(auth()->check() && (auth()->user()->canManageUsers() || auth()->user()->canAccessCabinet()))
                    <li class="{{ request()->is('utilisateurs*') ? 'active' : '' }}">
                        <a href="{{ route('users.index') }}">
                            <i class="now-ui-icons users_single-02"></i>
                            <p>{{ __(auth()->user()->canManageUsers() ? 'Les Utilisateurs' : 'Destinataires') }}</p>
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="main-panel">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-absolute bg-white fixed-top">
                <div class="container-fluid">
                    <div class="navbar-wrapper">
                        <div class="navbar-toggle">
                            <button type="button" class="navbar-toggler">
                                <span class="navbar-toggler-bar bar1"></span>
                                <span class="navbar-toggler-bar bar2"></span>
                                <span class="navbar-toggler-bar bar3"></span>
                            </button>
                        </div>
                        <a class="navbar-brand" style="font-weight: 700; color: #212529; font-size: 1.15em;" href="{{ route('dashboard') }}">{{ request()->routeIs('dashboard') ? __('Gestion de Courier') : '' }}</a>
                    </div>
                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navigation" aria-controls="navigation-index" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                        <span class="navbar-toggler-bar navbar-kebab"></span>
                        <span class="navbar-toggler-bar navbar-kebab"></span>
                        <span class="navbar-toggler-bar navbar-kebab"></span>
                    </button>
                    <div class="collapse navbar-collapse justify-content-end" id="navigation">
                        <form method="GET" action="{{ url()->current() }}">
                            <div class="input-group no-border">
                                <input type="text" class="form-control"   name="search" value="{{ request('search') }}"  placeholder="{{ __('Rechercher...') }}">
                                <button type="submit" class="input-group-addon" style="border:none; background:transparent;">
                                    <i class="now-ui-icons ui-1_zoom-bold"></i>
                                </button>
                            </div>
                        </form>
                        <ul class="navbar-nav">
                            @if(auth()->user()->canAccessDepot() || auth()->user()->canAccessCabinet())
                            @php
                                $accueilPendingCount = auth()->user()->canAccessDepot()
                                    ? \App\Models\Tabdepot::where('statut_circuit', 'accueil')->count()
                                    : 0;
                                $cabinetPendingCount = auth()->user()->canAccessCabinet()
                                    ? \App\Models\Tabdepot::where('statut_circuit', 'fatou')->count()
                                    : 0;
                                $nouvellesAnnotationsCount = auth()->user()->canAccessDepot()
                                    ? \App\Models\Tabdepot::where('vue_accueil', false)->count()
                                    : 0;
                                $circuitPendingTotal = $accueilPendingCount + $cabinetPendingCount + $nouvellesAnnotationsCount;
                                // Courriers qui attendent à cette étape depuis plus de JOURS_EN_RETARD jours.
                                $accueilRetardCount = $accueilPendingCount ? \App\Models\Tabdepot::enRetard()->where('statut_circuit', 'accueil')->count() : 0;
                                $cabinetRetardCount = $cabinetPendingCount ? \App\Models\Tabdepot::enRetard()->where('statut_circuit', 'fatou')->count() : 0;
                            @endphp
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="circuitBellDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="position:relative;">
                                    <i class="now-ui-icons ui-1_bell-53"></i>
                                    @if($circuitPendingTotal > 0)
                                        <span class="badge badge-danger" style="position:absolute; top:2px; right:2px; font-size:10px; padding:3px 5px;">{{ $circuitPendingTotal }}</span>
                                    @endif
                                </a>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="circuitBellDropdown" style="min-width:320px;">
                                    <span class="dropdown-item-text"><strong>{{ __('En attente de traitement') }}</strong></span>
                                    <div class="dropdown-divider"></div>
                                    @if(auth()->user()->canAccessDepot())
                                        <a class="dropdown-item" href="{{ route('depot.index') }}" style="white-space:normal;">
                                            <span class="badge badge-secondary">{{ __('Accueil') }}</span>
                                            <div>{{ __(':n courrier(s) à transmettre au Cabinet', ['n' => $accueilPendingCount]) }}</div>
                                            @if($accueilRetardCount)<div class="text-danger"><i class="fas fa-exclamation-triangle"></i> {{ __('dont :n en retard', ['n' => $accueilRetardCount]) }}</div>@endif
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        {{-- Ce qui compte pour l'Accueil : un courrier a avancé
                                             (orienté ou classé par le Cabinet), pas le texte des annotations. --}}
                                        @if($nouvellesAnnotationsCount > 0)
                                        <a class="dropdown-item" href="{{ route('circuit.suivi') }}" style="white-space:normal;">
                                            <span class="badge badge-warning">{{ __('Suivi') }}</span>
                                            <div>{{ __(':n courrier(s) orienté(s) ou classé(s) par le Cabinet', ['n' => $nouvellesAnnotationsCount]) }}</div>
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        @endif
                                    @endif
                                    @if(auth()->user()->canAccessCabinet())
                                        <a class="dropdown-item" href="{{ route('circuit.fatou.index') }}" style="white-space:normal;">
                                            <span class="badge badge-info">{{ __('Cabinet de Maire') }}</span>
                                            <div>{{ __(':n courrier(s) en attente d\'annotations', ['n' => $cabinetPendingCount]) }}</div>
                                            @if($cabinetRetardCount)<div class="text-danger"><i class="fas fa-exclamation-triangle"></i> {{ __('dont :n en retard', ['n' => $cabinetRetardCount]) }}</div>@endif
                                        </a>
                                        <div class="dropdown-divider"></div>
                                    @endif
                                </div>
                            </li>
                            @endif
                            @if(!empty(auth()->user()->service) || auth()->user()->canAccessAllServices())
                            @php
                                $notifBaseQuery = auth()->user()->canAccessAllServices()
                                    ? \App\Models\ServiceNotification::query()
                                    : \App\Models\ServiceNotification::whereIn('service', auth()->user()->fileKeys());
                                $unreadNotifCount = (clone $notifBaseQuery)->where('is_read', false)->count();
                                $recentNotifs = (clone $notifBaseQuery)->where('is_read', false)->orderByDesc('created_at')->limit(5)->get();
                            @endphp
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="notifBellDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="position:relative;">
                                    <i class="now-ui-icons ui-1_bell-53"></i>
                                    @if($unreadNotifCount > 0)
                                        <span class="badge badge-danger" style="position:absolute; top:2px; right:2px; font-size:10px; padding:3px 5px;">{{ $unreadNotifCount }}</span>
                                    @endif
                                </a>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="notifBellDropdown" style="min-width:320px;">
                                    <span class="dropdown-item-text"><strong>{{ __('Notifications') }}</strong></span>
                                    <div class="dropdown-divider"></div>
                                    @forelse($recentNotifs as $n)
                                        <a class="dropdown-item" href="{{ route('notifications.index') }}" style="white-space:normal;">
                                            <span class="badge badge-primary">{{ $n->service }}</span>
                                            <div>{{ $n->message }}</div>
                                            <small class="text-muted">{{ $n->created_at->format('d/m/Y H:i') }}</small>
                                        </a>
                                        <div class="dropdown-divider"></div>
                                    @empty
                                        <span class="dropdown-item-text text-muted">{{ __('Aucune nouvelle notification.') }}</span>
                                        <div class="dropdown-divider"></div>
                                    @endforelse
                                    <a class="dropdown-item text-center" href="{{ route('notifications.index') }}"><strong>{{ __('Voir toutes les notifications') }}</strong></a>
                                </div>
                            </li>
                            @endif
                            <li class="nav-item">
                                @if(app()->getLocale() === 'ar')
                                <a class="nav-link lang-switch" href="{{ route('langue', 'fr') }}" title="Passer l'interface en français" lang="fr">FR</a>
                                @else
                                <a class="nav-link lang-switch" href="{{ route('langue', 'ar') }}" title="التحويل إلى العربية" lang="ar">ع</a>
                                @endif
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="userAccountDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="now-ui-icons users_single-02"></i>
                                    <p>
                                        <span class="d-lg-none d-md-block">
                                            {{ auth()->check() ? auth()->user()->name : __('Compte') }}
                                        </span>
                                    </p>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userAccountDropdown">
                                    @auth
                                        <span class="dropdown-item-text">
                                            <strong>{{ auth()->user()->name }}</strong><br>
                                            <small class="text-muted">{{ auth()->user()->email }}</small><br>
                                            <span class="badge badge-{{ auth()->user()->isAdmin() ? 'danger' : 'info' }}">
                                                {{ __(auth()->user()->isAdmin() ? 'Admin' : 'User') }}
                                            </span>
                                        </span>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="{{ route('compte.edit') }}"><i class="fas fa-key"></i> {{ __('Mon compte / mot de passe') }}</a>
                                        <a class="dropdown-item" href="{{ route('auth.login.logout') }}"><i class="now-ui-icons media-1_button-power"></i> {{ __('Logout') }}</a>
                                    @endauth
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
            <!-- End Navbar -->
            <div class="panel-header panel-header-sm" style="background: #FFFFFF;">
            </div>
            <div class="content">
                @yield('content')
                
            </div>
            <footer class="footer">
                <div class="container-fluid">
                    <nav>
                        <ul>
                            <li>
                                <a href="https://www.creative-tim.com">
                                    {{ __('Courier') }}
                                </a>
                            </li>
                            <li>
                                <a href="http://presentation.creative-tim.com">
                                    
                                </a>
                            </li>
                            <li>
                                <a href="http://blog.creative-tim.com">
                                    
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <div class="copyright">
                        &copy;
                        <script>
                            document.write(new Date().getFullYear())
                        </script>, {{ __('Service Informatique') }}.
                    </div>
                </div>
            </footer>
        </div>
    </div>
</body>
<!--   Core JS Files   -->
<script src="{{ asset('assets/js/core/jquery.min.js') }}"></script>
<script src="{{ asset('assets/js/core/popper.min.js') }}"></script>
<script src="{{ asset('assets/js/core/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/js/plugins/perfect-scrollbar.jquery.min.js') }}"></script>
<!--  Google Maps Plugin    -->
<!-- Chart JS -->
<script src="{{ asset('assets/js/plugins/chartjs.min.js') }}"></script>
<!--  Notifications Plugin    -->
<script src="{{ asset('assets/js/plugins/bootstrap-notify.js') }}"></script>
<!-- Control Center for Now Ui Dashboard: parallax effects, scripts for the example pages etc -->
<script src="{{ asset('assets/js/now-ui-dashboard.js?v=1.0.1') }}"></script>
<!-- Now Ui Dashboard DEMO methods, don't include it in your project! -->
<script src="{{ asset('assets/demo/demo.js') }}"></script>

<style>
/* Corrections responsive - mobile et tablette */
@media (max-width: 768px) {
    .modal-right {
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    .modal-right .modal-content {
        border-radius: 0;
        min-height: 100vh;
    }
    .table-responsive {
        font-size: 13px;
    }
    .btn-sm, .btn {
        white-space: nowrap;
    }
    .card-header .category {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
}
@media (max-width: 576px) {
    .navbar .form-group {
        display: none;
    }
    h4.card-title {
        font-size: 1.1rem;
    }
}
</style>

<script>
// Boutons en icônes : leur nom (attribut title) s'affiche immédiatement en
// infobulle au survol, sur toutes les pages — y compris pour les boutons
// ajoutés après coup (délégation via "selector"). L'infobulle est retirée à
// l'ouverture d'une fenêtre, pour ne pas rester figée à l'écran.
$(function () {
    $('body').tooltip({ selector: '.btn[title]', trigger: 'hover', container: 'body', boundary: 'window' });
    $(document).on('show.bs.modal click', function () { $('.tooltip').remove(); });
});
</script>

<script>
// Impression directe : tout lien ".js-print" charge son document (PDF ou page)
// dans une iframe cachée puis ouvre la fenêtre d'impression du navigateur
// (choix de l'imprimante) — sans téléchargement ni nouvel onglet. En cas
// d'échec (navigateur qui bloque l'impression d'une iframe), le document
// s'ouvre simplement dans un nouvel onglet.
document.addEventListener('click', function (e) {
    var link = e.target.closest('a.js-print');
    if (!link) { return; }
    e.preventDefault();

    var old = document.getElementById('printFrame');
    if (old) { old.remove(); }

    var frame = document.createElement('iframe');
    frame.id = 'printFrame';
    frame.style.cssText = 'position:fixed; right:0; bottom:0; width:0; height:0; border:0; visibility:hidden;';
    frame.onload = function () {
        setTimeout(function () {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch (err) {
                window.open(link.href, '_blank');
            }
        }, 400);
    };
    frame.src = link.href;
    document.body.appendChild(frame);
});
</script>

@yield('scripts')

<!-- Déconnexion automatique après 60 minutes d'inactivité -->
<script>
(function () {
    var logoutUrl = "{{ route('auth.login.logout') }}";
    var keepAliveUrl = "{{ route('keep-alive') }}";
    var timeoutMinutes = 60;
    var warningBeforeMinutes = 2;
    var inactivityTimer, warningTimer;
    var lastPing = 0;
    var pingIntervalMs = 60 * 1000; // 1 ping serveur max par minute

    function resetTimers() {
        clearTimeout(inactivityTimer);
        clearTimeout(warningTimer);
        warningTimer = setTimeout(showWarning, (timeoutMinutes - warningBeforeMinutes) * 60 * 1000);
        inactivityTimer = setTimeout(doLogout, timeoutMinutes * 60 * 1000);

        // Maintient la session serveur en vie tant qu'il y a une vraie activité
        var now = Date.now();
        if (now - lastPing > pingIntervalMs) {
            lastPing = now;
            fetch(keepAliveUrl, { credentials: 'same-origin' }).catch(function () {});
        }
    }

    function showWarning() {
        if (confirm("Vous allez être déconnecté dans " + warningBeforeMinutes + " minute(s) pour cause d'inactivité. Cliquez sur OK pour rester connecté.")) {
            // Vérifie que la session est encore vraiment valide côté serveur
            // avant de relancer les minuteurs (le temps de répondre au message
            // peut avoir suffi à faire expirer la session pendant ce temps).
            fetch(keepAliveUrl, { credentials: 'same-origin', redirect: 'manual' })
                .then(function (response) {
                    if (response.type === 'opaqueredirect' || response.status === 0 || response.status === 401 || response.status === 419) {
                        window.location.href = logoutUrl;
                    } else {
                        resetTimers();
                    }
                })
                .catch(function () {
                    window.location.href = logoutUrl;
                });
        }
    }

    function doLogout() {
        window.location.href = logoutUrl;
    }

    ['mousemove', 'mousedown', 'keypress', 'scroll', 'touchstart', 'click'].forEach(function (evt) {
        document.addEventListener(evt, resetTimers, false);
    });

    resetTimers();
})();
</script>
</html>