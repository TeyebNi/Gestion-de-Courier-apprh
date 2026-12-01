<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourrierCopie;
use App\Models\CourrierDepart;
use App\Models\DemandeHistorique;
use App\Models\Tabdepot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Tableau de bord, adapté à chaque profil :
 * - admin : vue d'ensemble de toute la commune ;
 * - Accueil (bureau d'ordre) : dépôts, envois au Cabinet, courrier départ ;
 * - Cabinet de Maire : file d'annotations et orientation du courrier ;
 * - destinataire (service, Adjoint, Conseiller) : sa propre file.
 *
 * Chaque profil reçoit des « tuiles » (chiffres clés cliquables), l'alerte
 * des retards qui le concernent, l'évolution sur 6 mois et ses listes.
 */
class DashboardController extends Controller
{
    /**
     * Charge par destinataire, pour les listes « Courriers par Service /
     * Adjoint au Maire / Conseiller » : courriers EN COURS chez chacun (ce
     * qu'il a réellement sur son bureau), et combien sont en retard. Chaque
     * Chef de Service est regroupé dans son service ; les Adjoints au Maire
     * sont désignés par leur rang, jamais par leur nom. Les courriers
     * transmis hors circuit (autorité externe, « Autre ») ne sont la charge
     * d'aucun service : ignorés.
     */
    private function workloadChartData($assignedQuery): array
    {
        $chefParents = User::where('role_kind', 'chef_service')->pluck('division_of', 'service');
        $adjointRanks = User::where('role_kind', 'maire_adjoint')->pluck('ordre', 'service');
        $enRetardIds = Tabdepot::enRetard()->where('statut_circuit', 'service')->pluck('id')->flip();

        $maps = ['service' => [], 'maire_adjoint' => [], 'conseiller' => []];
        $retards = ['service' => [], 'maire_adjoint' => [], 'conseiller' => []];

        foreach ((clone $assignedQuery)->where('statut_circuit', 'service')->get(['id', 'service_assigne', 'destination_type']) as $d) {
            if (in_array($d->destination_type, ['externe', 'autre'], true)) {
                continue;
            }
            [$groupe, $label] = match ($d->destination_type) {
                'maire_adjoint' => ['maire_adjoint', Tabdepot::adjointLabel($adjointRanks[$d->service_assigne] ?? null)],
                'conseiller' => ['conseiller', $d->service_assigne],
                'chef_service' => ['service', $chefParents[$d->service_assigne] ?? $d->service_assigne],
                default => ['service', $d->service_assigne],
            };
            $maps[$groupe][$label] = ($maps[$groupe][$label] ?? 0) + 1;
            if (isset($enRetardIds[$d->id])) {
                $retards[$groupe][$label] = ($retards[$groupe][$label] ?? 0) + 1;
            }
        }
        // Les plus chargés d'abord ; aucune troncature : chaque service compte.
        foreach ($maps as &$m) {
            arsort($m);
        }
        unset($m);

        return [
            'serviceLabels' => collect(array_keys($maps['service'])),
            'serviceCounts' => collect(array_values($maps['service'])),
            'serviceRetards' => $retards['service'],
            'maireAdjointLabels' => collect(array_keys($maps['maire_adjoint'])),
            'maireAdjointCounts' => collect(array_values($maps['maire_adjoint'])),
            'maireAdjointRetards' => $retards['maire_adjoint'],
            'conseillerLabels' => collect(array_keys($maps['conseiller'])),
            'conseillerCounts' => collect(array_values($maps['conseiller'])),
            'conseillerRetards' => $retards['conseiller'],
        ] + $this->stageAndClotureData();
    }

    /**
     * Où se trouvent les courriers (trajet réel : Accueil → Cabinet →
     * destinataires → clôture), et le détail des clôtures par résolution.
     */
    private function stageAndClotureData(): array
    {
        $stageOrder = ["À l'accueil", 'Chez le Cabinet de Maire', 'Chez un service', "Chez l'Adjoint au Maire", 'Chez le Conseiller', 'Clôturée'];
        $stageCountsMap = [];
        foreach (Tabdepot::selectRaw('statut_circuit, destination_type, count(*) as c')
            ->groupBy('statut_circuit', 'destination_type')
            ->get() as $row) {
            $label = match (true) {
                ($row->statut_circuit ?? 'accueil') === 'accueil' => "À l'accueil",
                $row->statut_circuit === 'fatou' => 'Chez le Cabinet de Maire',
                $row->statut_circuit === 'service' && $row->destination_type === 'maire_adjoint' => "Chez l'Adjoint au Maire",
                $row->statut_circuit === 'service' && $row->destination_type === 'conseiller' => 'Chez le Conseiller',
                $row->statut_circuit === 'service' => 'Chez un service',
                $row->statut_circuit === 'cloture' => 'Clôturée',
                default => "À l'accueil",
            };
            $stageCountsMap[$label] = ($stageCountsMap[$label] ?? 0) + $row->c;
        }
        $ordered = [];
        foreach ($stageOrder as $label) {
            if (isset($stageCountsMap[$label])) {
                $ordered[$label] = $stageCountsMap[$label];
            }
        }

        $clotureLabels = ['traiter' => 'Traitées', 'classer' => 'Classées', 'convoquer' => 'Convoquées', 'transmettre' => 'Transmises (hors circuit)'];
        $clotureCountsMap = [];
        foreach (Tabdepot::where('statut_circuit', 'cloture')
            ->selectRaw('resolution_service, count(*) as c')
            ->groupBy('resolution_service')
            ->pluck('c', 'resolution_service') as $key => $c) {
            $label = $clotureLabels[$key] ?? 'Non précisée';
            $clotureCountsMap[$label] = ($clotureCountsMap[$label] ?? 0) + $c;
        }
        arsort($clotureCountsMap);

        $clotureKeys = [];
        foreach ($clotureLabels as $key => $label) {
            $clotureKeys[$label] = $key;
        }

        return [
            'clotureKeys' => $clotureKeys,
            'stageLabels' => collect(array_keys($ordered)),
            'stageCounts' => collect(array_values($ordered)),
            'clotureLabels' => collect(array_keys($clotureCountsMap)),
            'clotureCounts' => collect(array_values($clotureCountsMap)),
        ];
    }

    /**
     * Évolution sur 6 mois : courriers reçus (date de réception) et, si
     * demandé, courriers départ. Mois affichés dans la langue de l'interface.
     */
    private function evolution($arriveesQuery, bool $avecDeparts): array
    {
        $months = [];
        $monthKeys = [];
        $arrivees = [];
        $departs = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $months[] = $date->copy()->locale(app()->getLocale())->translatedFormat('M Y');
            $monthKeys[] = $date->format('Y-m');
            $arrivees[] = (clone $arriveesQuery)->whereYear('daterecp', $date->year)->whereMonth('daterecp', $date->month)->count();
            if ($avecDeparts) {
                $departs[] = CourrierDepart::whereYear('date_envoi', $date->year)->whereMonth('date_envoi', $date->month)->count();
            }
        }

        return [
            'months' => $months,
            'monthKeys' => $monthKeys,
            'monthCounts' => $arrivees,
            'departCounts' => $avecDeparts ? $departs : null,
        ];
    }

    /**
     * Délai moyen de traitement (jours, de l'enregistrement à la clôture)
     * des courriers clôturés ces 90 derniers jours — éventuellement limité
     * aux files d'un destinataire.
     */
    private function delaiMoyen(?array $fileKeys = null): ?float
    {
        $jours = DemandeHistorique::where('vers_statut', 'cloture')
            ->where(fn ($q) => $q->whereNull('de_statut')->orWhere('de_statut', '!=', 'cloture'))
            ->where('created_at', '>=', now()->subDays(90))
            ->whereHas('tabdepot', fn ($q) => $fileKeys === null ? $q : $q->whereIn('service_assigne', $fileKeys))
            ->with('tabdepot:id,created_at')
            ->get()
            ->unique('tabdepot_id')
            ->map(fn ($h) => max(0, $h->tabdepot->created_at->diffInDays($h->created_at)));

        return $jours->isEmpty() ? null : round($jours->avg(), 1);
    }

    /**
     * Parcours du courrier sans l'étape « À l'accueil » : pour le Cabinet,
     * qui n'a pas à voir ce qui ne lui a pas encore été envoyé.
     */
    private function sansEtapeAccueil(array $data): array
    {
        $i = $data['stageLabels']->search("À l'accueil");
        if ($i !== false) {
            $data['stageLabels'] = $data['stageLabels']->forget($i)->values();
            $data['stageCounts'] = $data['stageCounts']->forget($i)->values();
        }

        return $data;
    }

    /** Une tuile de chiffre clé. */
    private function tuile(string $label, $valeur, string $icone, string $ton, ?string $url = null, ?string $aide = null): array
    {
        return compact('label', 'valeur', 'icone', 'ton', 'url', 'aide');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $isCabinet = ! $isAdmin && $user->isFatou();
        // Un admin restreint (ex : Accueil, sans Cabinet ni accès à tous les
        // services) a le tableau de bord de l'Accueil. Manquer seulement
        // can_manage_users ne change rien à ce qu'il voit du courrier.
        $isPlainUser = (! $isAdmin && ! $isCabinet && empty($user->service))
            || ($isAdmin && ! $user->canAccessCabinet() && ! $user->canAccessAllServices());

        $debutMois = now()->startOfMonth();
        $moisCourant = $debutMois->format('Y-m');
        $departUrl = route('depart.index', ['mois' => $moisCourant]);
        $departsMois = CourrierDepart::where('date_envoi', '>=', $debutMois->toDateString())->count();
        $actions = [];

        // ----- Cabinet de Maire -----
        if ($isCabinet) {
            $pendingCount = Tabdepot::where('statut_circuit', 'fatou')->count();
            $retardCount = Tabdepot::enRetard()->where('statut_circuit', 'fatou')->count();
            // Chaque annotation saisie est journalisée depuis l'étape « fatou ».
            $annotees = DemandeHistorique::where('de_statut', 'fatou')->whereIn('vers_statut', ['service', 'cloture']);
            $totalAnnotees = (clone $annotees)->count();
            $annoteesMois = (clone $annotees)->where('created_at', '>=', $debutMois)->count();

            $tuiles = [
                $this->tuile("En attente d'annotations", $pendingCount, 'fa-inbox', 'blue', route('circuit.fatou.index'), 'Portez-les au Maire'),
                $this->tuile('En retard', $retardCount, 'fa-exclamation-triangle', 'critical', route('circuit.fatou.index', ['retard' => 1]), 'En attente depuis plus de :jours jours'),
                $this->tuile('Annotées', $totalAnnotees, 'fa-pen-nib', 'aqua', route('circuit.fatou.index') . '#annotees', ':n ce mois-ci'),
                $this->tuile('Courriers départ', $departsMois, 'fa-paper-plane', 'orange', $departUrl, 'Envoyés ce mois-ci'),
            ];
            $tuiles[2]['aideParams'] = ['n' => $annoteesMois];

            // Les plus anciennes d'abord : ce sont elles qu'il faut porter au Maire.
            $recentQueue = Tabdepot::with('dernierHistorique')->where('statut_circuit', 'fatou')->orderBy('id')->limit(8)->get();

            $actions = [
                ['Circuit - Cabinet de Maire', 'fa-inbox', route('circuit.fatou.index')],
                ['Courrier Départ', 'fa-paper-plane', route('depart.index')],
                ['Rapport mensuel', 'fa-chart-bar', route('rapports.index')],
            ];

            return view('admin.dashboard', compact(
                'isAdmin', 'isPlainUser', 'isCabinet', 'pendingCount', 'totalAnnotees', 'recentQueue', 'tuiles', 'actions', 'retardCount'
            ) + [
                'queueLabel' => "En attente d'annotations",
                'retardUrl' => route('circuit.fatou.index', ['retard' => 1]),
                'listeRoute' => 'circuit.fatou.index',
                'roleLabel' => 'Cabinet de Maire',
            ] + $this->evolution(Tabdepot::where('statut_circuit', '!=', 'accueil'), true)
              + $this->sansEtapeAccueil($this->workloadChartData(Tabdepot::whereNotNull('service_assigne'))));
        }

        // ----- Accueil (bureau d'ordre) -----
        if ($isPlainUser) {
            $totalEnAttenteEnvoi = Tabdepot::where('statut_circuit', 'accueil')->count();
            $retardCount = Tabdepot::enRetard()->where('statut_circuit', 'accueil')->count();
            $totalCorbeille = Tabdepot::onlyTrashed()->count();

            $tuiles = [
                $this->tuile("Aujourd'hui", Tabdepot::whereDate('created_at', today())->count(), 'fa-calendar-day', 'blue', route('depot.index', ['periode' => 'jour']), "Courriers déposés aujourd'hui"),
                $this->tuile('Cette semaine', Tabdepot::where('created_at', '>=', now()->startOfWeek())->count(), 'fa-calendar-week', 'violet', route('depot.index', ['periode' => 'semaine']), "Du lundi à aujourd'hui"),
                $this->tuile("En attente d'envoi", $totalEnAttenteEnvoi, 'fa-share-square', 'orange', route('depot.index', ['statut' => 'accueil']), 'Pas encore envoyées au Cabinet'),
                $this->tuile('Courriers départ', $departsMois, 'fa-paper-plane', 'aqua', $departUrl, 'Envoyés ce mois-ci'),
                $this->tuile('Total Général', Tabdepot::count(), 'fa-archive', 'navy', route('depot.index'), 'Depuis le début'),
                $this->tuile('En Corbeille', $totalCorbeille, 'fa-trash-restore', 'muted', route('depot.trashed'), 'Courriers supprimés'),
            ];
            if ($retardCount) {
                array_splice($tuiles, 3, 0, [$this->tuile('En retard', $retardCount, 'fa-exclamation-triangle', 'critical', route('depot.index', ['statut' => 'accueil', 'retard' => 1]), 'À envoyer au Cabinet depuis plus de :jours jours')]);
            }

            $recentDemandesUser = Tabdepot::with('dernierHistorique')->orderByDesc('id')->limit(8)->get();

            $actions = [
                ['Dépôt des Courriers', 'fa-inbox', route('depot.index')],
                ['Courrier Départ', 'fa-paper-plane', route('depart.index')],
                ['Suivi des Courriers', 'fa-route', route('circuit.suivi')],
                ['Rapport mensuel', 'fa-chart-bar', route('rapports.index')],
            ];

            return view('admin.dashboard', compact(
                'isAdmin', 'isPlainUser', 'isCabinet', 'totalEnAttenteEnvoi', 'totalCorbeille', 'recentDemandesUser', 'tuiles', 'actions', 'retardCount'
            ) + [
                'retardUrl' => route('depot.index', ['statut' => 'accueil', 'retard' => 1]),
                'listeRoute' => 'depot.index',
                'roleLabel' => 'Accueil',
            ] + $this->evolution(Tabdepot::query(), true)
              + $this->stageAndClotureData());
        }

        // ----- Administrateur : toute la commune -----
        if ($isAdmin) {
            $totalDemandes = Tabdepot::count();
            $enCours = Tabdepot::where('statut_circuit', '!=', 'cloture')->count();
            $retardCount = Tabdepot::enRetard()->count();
            $delai = $this->delaiMoyen();

            $liste = $user->canAccessDepot() ? 'depot.index' : 'circuit.suivi';
            $tuiles = [
                $this->tuile('Nombre de Courriers', $totalDemandes, 'fa-archive', 'blue', route($liste), ':n reçus ce mois-ci'),
                $this->tuile('En cours', $enCours, 'fa-spinner', 'violet', route($liste, ['statut' => 'en_cours']), 'Pas encore clôturés'),
                $this->tuile('En retard', $retardCount, 'fa-exclamation-triangle', 'critical', route($liste, ['retard' => 1]), 'Bloqués depuis plus de :jours jours'),
                $this->tuile('Délai moyen', $delai !== null ? $delai : '—', 'fa-stopwatch', 'aqua', route('rapports.index'), 'Jours pour clôturer (90 derniers jours)'),
                $this->tuile('Courriers départ', $departsMois, 'fa-paper-plane', 'orange', $departUrl, 'Envoyés ce mois-ci'),
            ];
            $tuiles[0]['aideParams'] = ['n' => Tabdepot::where('created_at', '>=', $debutMois)->count()];

            $recentDemandes = Tabdepot::with('dernierHistorique')->orderByDesc('id')->limit(8)->get();

            $actions = array_values(array_filter([
                $user->canAccessDepot() ? ['Dépôt des Courriers', 'fa-inbox', route('depot.index')] : null,
                $user->canAccessCabinet() ? ['Circuit - Cabinet de Maire', 'fa-pen-nib', route('circuit.fatou.index')] : null,
                ['Courrier Départ', 'fa-paper-plane', route('depart.index')],
                $user->canAccessSuivi() ? ['Suivi des Courriers', 'fa-route', route('circuit.suivi')] : null,
                ['Rapport mensuel', 'fa-chart-bar', route('rapports.index')],
                $user->canManageUsers() ? ['Les Utilisateurs', 'fa-users-cog', route('users.index')] : null,
            ]));

            return view('admin.dashboard', compact(
                'isAdmin', 'isPlainUser', 'isCabinet', 'totalDemandes', 'recentDemandes', 'tuiles', 'actions', 'retardCount'
            ) + [
                'retardUrl' => route($liste, ['retard' => 1]),
                'listeRoute' => $liste,
                'roleLabel' => 'Administrateur',
                'recentServiceDemandes' => collect(),
            ] + $this->evolution(Tabdepot::query(), true)
              + $this->workloadChartData(Tabdepot::whereNotNull('service_assigne')));
        }

        // ----- Destinataire : service, Adjoint au Maire, Conseiller -----
        $keys = $user->fileKeys();
        $assignedQuery = Tabdepot::whereIn('service_assigne', $keys);
        $totalDemandesAssignees = (clone $assignedQuery)->count();
        $totalEnCours = (clone $assignedQuery)->where('statut_circuit', 'service')->count();
        $retardCount = Tabdepot::enRetard()->where('statut_circuit', 'service')->whereIn('service_assigne', $keys)->count();
        $enCopie = CourrierCopie::whereIn('destinataire', $keys)->count();
        $delai = $this->delaiMoyen($keys);
        $cloturesMois = (clone $assignedQuery)->filtresTableauDeBord(['cloture' => 'mois'])->count();

        $tuiles = [
            $this->tuile('Courriers en Cours', $totalEnCours, 'fa-inbox', 'blue', route('circuit.service.index') . '#en-cours', 'En attente de clôture par votre service'),
            $this->tuile('En retard', $retardCount, 'fa-exclamation-triangle', 'critical', route('circuit.service.index', ['retard' => 1]), 'En attente depuis plus de :jours jours'),
            $this->tuile('Clôturés ce mois', $cloturesMois, 'fa-check-double', 'aqua', route('circuit.service.index', ['cloture' => 'mois']), 'Traités, classés ou convoqués'),
            $this->tuile('Délai moyen', $delai !== null ? $delai : '—', 'fa-stopwatch', 'violet', null, 'Jours pour clôturer (90 derniers jours)'),
            $this->tuile('Reçus en copie', $enCopie, 'fa-share', 'orange', route('circuit.service.index') . '#copies', 'Pour information'),
            $this->tuile('Courriers Assignés', $totalDemandesAssignees, 'fa-archive', 'navy', route('circuit.service.index'), 'Depuis le début'),
        ];

        // À traiter en priorité : les plus anciens encore en attente.
        $prioritaires = (clone $assignedQuery)->with('dernierHistorique')->where('statut_circuit', 'service')->orderBy('id')->limit(5)->get();
        $recentServiceDemandes = (clone $assignedQuery)->orderByDesc('updated_at')->limit(5)->get();

        $actions = [
            [$user->specialServiceLabel() ? 'Mes Courriers' : 'Courriers du Service', 'fa-inbox', route('circuit.service.index')],
            ['Notifications', 'fa-bell', route('notifications.index')],
        ];

        return view('admin.dashboard', compact(
            'isAdmin', 'isPlainUser', 'isCabinet', 'totalDemandesAssignees', 'totalEnCours', 'prioritaires', 'recentServiceDemandes', 'tuiles', 'actions', 'retardCount'
        ) + [
            'recentDemandes' => collect(),
            'retardUrl' => route('circuit.service.index', ['retard' => 1]),
            'listeRoute' => 'circuit.service.index',
            'roleLabel' => $user->specialServiceLabel() ? Tabdepot::traduireDestinataire($user->service) : Tabdepot::serviceName($user->service ?? ''),
        ] + $this->evolution(clone $assignedQuery, false));
    }
}
