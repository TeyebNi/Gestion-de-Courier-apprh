<?php

namespace App\Http\Controllers;

use App\Models\CourrierCopie;
use App\Models\DemandeHistorique;
use App\Models\Orientation;
use App\Models\PieceJointe;
use App\Models\ServiceNotification;
use App\Models\Tabdepot;
use App\Models\User;
use App\Traits\ExportsCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CircuitController extends Controller
{
    use ExportsCsv;


    /**
     * Enregistre une étape dans l'historique de la demande.
     */
    private function logHistorique(Tabdepot $tabdepot, ?string $de, string $vers, ?string $commentaire = null): void
    {
        DemandeHistorique::create([
            'tabdepot_id' => $tabdepot->id,
            'de_statut' => $de,
            'vers_statut' => $vers,
            'user_id' => auth()->id(),
            'commentaire' => $commentaire,
        ]);
    }

    /**
     * Destinataires possibles d'une copie pour information : identifiant de
     * file => [libellé, type]. Services ayant un compte pour la recevoir,
     * Adjoints au Maire (par rang), Conseillers (par titre) — jamais de nom.
     */
    private function filesDeCopie()
    {
        $services = collect(Orientation::namesWithDestinataire())->sort()
            ->mapWithKeys(fn ($name) => [$name => ['label' => Tabdepot::serviceName($name), 'type' => 'service']]);

        $adjoints = User::where('role_kind', 'maire_adjoint')->whereNotNull('service')
            ->orderByRaw('ordre IS NULL, ordre')->get(['service', 'ordre'])
            ->mapWithKeys(fn ($u) => [$u->service => ['label' => $u->ordre ? Tabdepot::adjointLabel($u->ordre) : $u->service, 'type' => 'maire_adjoint']]);

        $conseillers = User::where('role_kind', 'conseiller')->whereNotNull('service')->orderBy('service')->pluck('service')
            ->mapWithKeys(fn ($title) => [$title => ['label' => $title, 'type' => 'conseiller']]);

        return $services->union($adjoints)->union($conseillers);
    }

    /**
     * Enregistre les copies pour information et prévient chaque destinataire.
     */
    private function enregistrerCopies(Tabdepot $tabdepot, $copies): void
    {
        if ($copies->isEmpty()) {
            return;
        }

        $files = $this->filesDeCopie();

        foreach ($copies as $destinataire) {
            $copie = CourrierCopie::firstOrCreate(
                ['tabdepot_id' => $tabdepot->id, 'destinataire' => $destinataire],
                ['destination_type' => $files[$destinataire]['type'] ?? null]
            );

            if ($copie->wasRecentlyCreated) {
                ServiceNotification::create([
                    'service' => $destinataire,
                    'iddmd' => $tabdepot->id,
                    'message' => "Courrier {$tabdepot->reference} reçu en copie, pour information.",
                ]);
            }
        }

        // Simple note (pas un changement d'étape, voir Tabdepot::dernierHistorique()).
        $this->logHistorique($tabdepot, $tabdepot->statut_circuit, $tabdepot->statut_circuit,
            'Copie pour information : ' . $copies->map(fn ($c) => $files[$c]['label'] ?? $c)->implode(', '));
    }

    /**
     * Accueil : envoyer une demande vers Fatou.
     */
    public function sendToFatou(Tabdepot $tabdepot)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        if ($tabdepot->statut_circuit !== 'accueil') {
            abort(403, __('Ce courrier n\'est plus à l\'accueil, il ne peut pas être renvoyé au Cabinet depuis ici.'));
        }

        $ancien = $tabdepot->statut_circuit;

        $tabdepot->update([
            'statut_circuit' => 'fatou',
            'remarque_maire' => null,
            'service_assigne' => null,
            'destination_type' => null,
        ]);

        $this->logHistorique($tabdepot, $ancien, 'fatou');

        return back()->with('success', __('Le courrier a été envoyé au Cabinet.'));
    }

    /**
     * Cabinet de Maire : liste des demandes en attente d'annotations du Maire.
     * Le Maire ne se connecte jamais à l'application : le Cabinet lui porte le
     * dossier papier à la main, recueille ses annotations, et les saisit ici
     * en une seule étape (plus d'envoi séparé "au Maire" dans l'application).
     */
    /**
     * Recherche code/objet/téléphone, commune à "en attente d'annotations" et
     * à "déjà annotées" (et à leur export) — le statut détaillé ne concerne
     * que les annotées ; la file d'attente n'a qu'un seul statut possible par
     * définition ("fatou").
     */
    private function fatouSearch($query, ?string $search)
    {
        return $query->when($search, function ($q) use ($search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('reference', 'like', "%{$search}%")
                    ->orWhere('objet', 'like', "%{$search}%")
                    ->orWhere('tel', 'like', "%{$search}%");
            });
        });
    }

    public function fatouIndex(Request $request)
    {
        $search = $request->search;
        $statut = $request->statut;

        // Petite file d'attente courte, une carte détaillée par demande :
        // 2 par page pour rester lisible sans trop défiler.
        $aEnvoyer = $this->fatouSearch(Tabdepot::with('dernierHistorique')->where('statut_circuit', 'fatou'), $search)
            ->when($request->boolean('retard'), fn ($q) => $q->enRetard())
            ->orderByDesc('id')
            ->paginate(2, ['*'], 'a_envoyer_page')
            ->withQueryString();
        $orientations = Orientation::orderBy('name')->get();
        // Proposés mais non sélectionnables : services sans aucun compte pour
        // recevoir le courrier (voir Orientation::namesWithDestinataire()).
        $servicesSansDestinataire = $orientations->pluck('name')->diff(Orientation::namesWithDestinataire())->values();

        // Listes de routage SANS nom de personne : {value, label}, où value
        // est l'identifiant de file (colonne "service" du compte) et label ce
        // qui est affiché — le rang pour un Adjoint au Maire ("1er Adjoint
        // au Maire"), le titre du poste pour un Conseiller.
        $peopleByKind = collect([
            'maire_adjoint' => User::where('role_kind', 'maire_adjoint')
                ->orderByRaw('ordre IS NULL, ordre')
                ->orderBy('name')
                ->get(['service', 'ordre'])
                ->map(fn ($u) => [
                    'value' => $u->service,
                    'label' => $u->ordre ? Tabdepot::adjointLabel($u->ordre) : 'Adjoint au Maire (rang non défini)',
                ])
                ->values(),
            'conseiller' => User::where('role_kind', 'conseiller')
                ->orderBy('service')
                ->pluck('service')
                ->map(fn ($title) => ['value' => $title, 'label' => $title])
                ->values(),
        ]);

        // Le Cabinet n'a pas accès à Suivi (vue globale tous services) : ce
        // second tableau lui donne uniquement la trace de son propre travail
        // d'annotation, une fois la demande sortie de la file d'attente —
        // avec le même filtre par statut détaillé que Suivi/Gestion des
        // Demandes, pour retrouver une demande précise parmi les annotées.
        $dejaAnnotees = $this->fatouSearch(Tabdepot::whereNotNull('remarque_maire'), $search)
            ->filterByStatut($statut)
            ->filtresTableauDeBord($request->only(['destinataire', 'resolution', 'mois', 'cloture']))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'annotees_page')
            ->withQueryString();

        $filesDeCopie = $this->filesDeCopie();

        return view('circuit.fatou', compact('aEnvoyer', 'orientations', 'peopleByKind', 'servicesSansDestinataire', 'dejaAnnotees', 'search', 'statut', 'filesDeCopie'));
    }

    /**
     * Export Excel (CSV) du Cabinet de Maire : la file d'attente et les
     * demandes déjà annotées, avec le même filtre (recherche + statut) que
     * ce qui est affiché à l'écran.
     */
    public function fatouExportExcel(Request $request)
    {
        $search = $request->search;
        $statut = $request->statut;

        // Même logique que l'affichage : un statut (service/Adjoint au
        // Maire/Conseiller/Clôturée) ne concerne que les déjà annotées, donc
        // la file d'attente ("fatou") n'y a pas sa place dans l'export non
        // plus — sinon l'export contiendrait des lignes qu'on ne voit plus
        // à l'écran une fois ce statut choisi.
        $demandes = $this->fatouSearch(Tabdepot::whereNotNull('remarque_maire'), $search)
            ->filterByStatut($statut)
            ->filtresTableauDeBord($request->only(['destinataire', 'resolution', 'mois', 'cloture']))
            ->get();

        if (! $statut) {
            $demandes = $this->fatouSearch(Tabdepot::where('statut_circuit', 'fatou'), $search)->get()
                ->merge($demandes);
        }

        $demandes = $demandes->unique('id')->sortByDesc('updated_at')->values();

        return $this->streamCsv(
            $demandes,
            ['N°', 'Code', 'Objet', 'Nom', 'Téléphone', 'Origine', 'Statut', 'Annotations du Maire', 'Dernière mise à jour'],
            fn ($d, $i) => [$i + 1, $d->reference, $d->objet, $d->nom, $d->tel, $d->origine, $d->statutLabel(), $d->remarque_maire, $d->updated_at->format('d/m/Y H:i')],
            'cabinet_courriers'
        );
    }

    /**
     * Cabinet de Maire : saisir les annotations du Maire (recueillies sur le
     * dossier papier) et, si la demande concerne un service, la lui transmettre.
     * Sans service concerné, la demande est directement clôturée.
     */
    public function decide(Request $request, Tabdepot $tabdepot)
    {
        if (! auth()->user()->canAccessCabinet()) {
            abort(403, __('Cette page est réservée au Cabinet de Maire et aux administrateurs.'));
        }

        if ($tabdepot->statut_circuit !== 'fatou') {
            abort(403, __('Ce courrier n\'est pas en attente d\'annotations du Maire.'));
        }

        $request->validate([
            'remarque_maire' => ['required', 'string', 'max:2000'],
            'destination_category' => ['nullable', Rule::in(['service', 'maire_adjoint', 'conseiller', 'externe', 'autre'])],
            'destination_value' => ['nullable', 'string', 'max:255'],
            'copies' => ['nullable', 'array'],
            'copies.*' => ['string', 'max:255'],
        ], [
            'remarque_maire.required' => __('Les annotations du Maire sont obligatoires.'),
        ]);

        // Copies pour information : uniquement vers des files réelles de la
        // commune (services, Adjoints, Conseillers), et pas pour un courrier
        // externe (qui ne circule pas dans les services).
        $copies = collect($request->input('copies', []))->filter()->unique()->values();
        if ($copies->isNotEmpty()) {
            if ($tabdepot->origine === 'externe') {
                return back()->withErrors(['copies' => __('Un courrier externe ne peut pas être envoyé en copie aux services.')])->withInput();
            }
            if ($copies->diff($this->filesDeCopie()->keys())->isNotEmpty()) {
                return back()->withErrors(['copies' => __('Veuillez choisir des destinataires en copie valides.')])->withInput();
            }
        }

        $category = $request->destination_category ?: null;
        $value = $request->destination_value ?: null;

        // Un courrier externe ne circule pas vers les services, Adjoints ou
        // Conseillers : il est soit classé, soit transmis à une autorité
        // externe (Hakem, Wali...).
        if ($tabdepot->origine === 'externe' && $category !== null && $category !== 'externe') {
            return back()->withErrors(['destination_value' => __('Un courrier externe ne peut être que classé ou transmis à une autorité externe.')])->withInput();
        }

        // Et inversement : l'autorité externe n'est proposée qu'au courrier externe.
        if ($tabdepot->origine !== 'externe' && $category === 'externe') {
            return back()->withErrors(['destination_value' => __('Un courrier interne ne peut pas être transmis à une autorité externe.')])->withInput();
        }

        if ($category === 'externe' || $category === 'autre') {
            // Autorité hors commune (Hakem, Wali, ministère...) ou "Autre"
            // destinataire nommé librement (courrier interne) : texte libre,
            // aucun compte de l'application derrière, rien d'autre à vérifier.
            $value = trim((string) $value);
            if ($value === '') {
                return back()->withErrors(['destination_value' => __($category === 'externe'
                    ? "Veuillez préciser l'autorité externe destinataire."
                    : 'Veuillez saisir le nom du destinataire.')])->withInput();
            }

            // Le courrier sort du circuit de la commune (personne ici ne le
            // traitera) : il est clôturé directement avec la résolution
            // "Transmise", l'autorité destinataire restant dans service_assigne
            // pour l'affichage et le suivi. Aucune notification : pas de file.
            $tabdepot->update([
                'remarque_maire' => $request->remarque_maire,
                'statut_circuit' => 'cloture',
                'service_assigne' => $value,
                'destination_type' => $category,
                'resolution_service' => 'transmettre',
                'cloture_le' => now(),
                'vue_accueil' => false,
            ]);

            $this->logHistorique(
                $tabdepot,
                'fatou',
                'cloture',
                'Annotations du Maire : ' . $request->remarque_maire
                    . ($category === 'externe' ? " — Transmise à l'autorité externe : " : ' — Transmise à : ') . $value
            );

            $this->enregistrerCopies($tabdepot, $copies);

            return back()->with('success', __('Les annotations ont été enregistrées et le courrier transmis à : :value.', ['value' => $value]));
        }

        if ($category !== null) {
            // "service" (colonne) est l'identifiant de file de chaque poste
            // (voir User::posteKey()) : le rang pour un Adjoint au Maire, le
            // titre du poste pour un Conseiller.
            $validValues = $category === 'service'
                ? Orientation::pluck('name')
                : User::where('role_kind', $category)->pluck('service');

            if (! $value || ! $validValues->contains($value)) {
                $label = __($category === 'service' ? 'un service' : 'une personne');
                return back()->withErrors(['destination_value' => __('Veuillez choisir :label valide.', ['label' => $label])])->withInput();
            }

            // Un service sans aucun compte (ni Chef de Service, ni agent) :
            // le courrier n'arriverait chez personne.
            if ($category === 'service' && ! in_array($value, Orientation::namesWithDestinataire(), true)) {
                return back()->withErrors(['destination_value' => __('Le :value n\'a encore aucun compte pour recevoir les courriers : créez d\'abord son Chef de Service.', ['value' => $value])])->withInput();
            }
        }

        $destinationType = $category;
        $destination = $category !== null ? $value : null;

        $tabdepot->update([
            'remarque_maire' => $request->remarque_maire,
            'statut_circuit' => $destination ? 'service' : 'cloture',
            'service_assigne' => $destination,
            'destination_type' => $destinationType,
            // Classée directement par le Cabinet (sans passer par un service) :
            // c'est la même résolution que "Classer" côté service, pour que le
            // statut affiché ("Classée") et les filtres par résolution restent
            // corrects, au lieu de tomber sur le texte générique par défaut
            // ("traitée par le service") qui ne s'applique pas ici.
            'resolution_service' => $destination ? null : 'classer',
            'cloture_le' => $destination ? null : now(),
            'vue_accueil' => false,
        ]);

        $this->logHistorique(
            $tabdepot,
            'fatou',
            $destination ? 'service' : 'cloture',
            'Annotations du Maire : ' . $request->remarque_maire
                . ($destination ? ' — Envoyée vers : ' . $tabdepot->destinataireLabel() : ' — Classée sans destination concernée')
        );

        if ($destination) {
            ServiceNotification::create([
                'service' => $destination,
                'iddmd' => $tabdepot->id,
                'message' => "Nouveau courrier vous a été orienté (Code : {$tabdepot->reference}).",
            ]);
        }

        $this->enregistrerCopies($tabdepot, $copies->reject(fn ($c) => $c === $destination));

        return back()->with('success', __($destination
            ? 'Les annotations ont été enregistrées et le courrier envoyé.'
            : 'Les annotations ont été enregistrées et le courrier classé.'));
    }

    /**
     * Service : liste des demandes orientées vers le service de l'utilisateur connecté.
     */
    /**
     * Filtre commun à "Demandes du Service" et à son export : borné au
     * statut_circuit demandé (service = en cours, cloture = traitées), scopé
     * au service de l'utilisateur (sauf pour un admin qui voit tout), et à la
     * même recherche code/objet/téléphone des deux côtés. Sert aussi bien un
     * service réel qu'un Adjoint au Maire/Conseiller/Chef de
     * Service : tous passent par cette même page.
     */
    private function serviceQuery(string $statutCircuit, $user, ?string $search)
    {
        return Tabdepot::where('statut_circuit', $statutCircuit)
            ->when(! $user->canAccessAllServices(), fn ($q) => $q->whereIn('service_assigne', $user->fileKeys()))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhere('objet', 'like', "%{$search}%")
                        ->orWhere('tel', 'like', "%{$search}%");
                });
            });
    }

    public function serviceIndex(Request $request)
    {
        $user = auth()->user();

        if (! $user->isAdmin() && empty($user->service)) {
            abort(403, __('Cette page est réservée aux agents de service et aux administrateurs.'));
        }

        // Le statut ne concerne que les demandes traitées (leur type de
        // résolution), les demandes en cours n'ayant qu'un seul état possible
        // ici.
        $search = $request->search;
        $statut = $request->statut;

        $demandes = $this->serviceQuery('service', $user, $search)->with('dernierHistorique')->withCount('piecesJointes')
            ->filtresTableauDeBord($request->only(['retard', 'mois']))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'demandes_page')
            ->withQueryString();

        $demandesTraitees = $this->serviceQuery('cloture', $user, $search)
            ->when($statut, fn ($q) => $q->where('resolution_service', $statut))
            ->filtresTableauDeBord($request->only(['cloture', 'mois']))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'traitees_page')
            ->withQueryString();

        // Courriers reçus en copie, pour information (lecture seule).
        $enCopie = $user->fileKeys() === []
            ? null
            : Tabdepot::whereHas('copies', fn ($q) => $q->whereIn('destinataire', $user->fileKeys()))
                ->when($search, fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('reference', 'like', "%{$search}%")
                    ->orWhere('objet', 'like', "%{$search}%")
                    ->orWhere('tel', 'like', "%{$search}%")))
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'copies_page')
                ->withQueryString();

        return view('circuit.service', compact('demandes', 'demandesTraitees', 'enCopie', 'search', 'statut'));
    }

    /**
     * Export Excel (CSV) de "Demandes du Service" : les demandes en cours et
     * les demandes traitées, avec le même filtre (recherche + résolution)
     * que ce qui est affiché à l'écran.
     */
    public function serviceExportExcel(Request $request)
    {
        $user = auth()->user();

        if (! $user->isAdmin() && empty($user->service)) {
            abort(403, __('Cette page est réservée aux agents de service et aux administrateurs.'));
        }

        $search = $request->search;
        $statut = $request->statut;

        // Même logique que l'affichage : une résolution (Traitée/Classée/
        // Convoquée) ne concerne que les demandes déjà traitées, donc les
        // demandes en cours n'ont pas leur place dans l'export une fois ce
        // filtre choisi.
        $demandes = $this->serviceQuery('cloture', $user, $search)
            ->when($statut, fn ($q) => $q->where('resolution_service', $statut))
            ->filtresTableauDeBord($request->only(['cloture', 'mois']))
            ->get();

        // Filtre « en retard » : seulement les en cours ; « clôturés ce
        // mois » : seulement les traités — comme à l'écran.
        if ($request->boolean('retard')) {
            $demandes = collect();
        }
        if (! $statut && ! $request->filled('cloture')) {
            $demandes = $this->serviceQuery('service', $user, $search)
                ->filtresTableauDeBord($request->only(['retard', 'mois']))
                ->get()->merge($demandes);
        }

        $demandes = $demandes->sortByDesc('updated_at')->values();

        return $this->streamCsv(
            $demandes,
            ['N°', 'Code', 'Objet', 'Nom', 'Téléphone', 'Origine', 'Statut', 'Annotations du Maire', 'Dernière mise à jour'],
            fn ($d, $i) => [$i + 1, $d->reference, $d->objet, $d->nom, $d->tel, $d->origine, $d->statutLabel(), $d->remarque_maire, $d->updated_at->format('d/m/Y H:i')],
            'courriers_service'
        );
    }

    /**
     * Destinataire : renvoyer au Cabinet un courrier qui ne le concerne pas
     * (erreur d'orientation), avec le motif — seule façon de corriger un
     * mauvais routage. Le Cabinet le retrouve dans sa file d'attente, avec le
     * motif, et le réoriente.
     */
    public function returnToCabinet(Request $request, Tabdepot $tabdepot)
    {
        $user = auth()->user();

        if (! $user->canAccessAllServices() && ! $user->ownsFile($tabdepot->service_assigne)) {
            abort(403, __('Ce courrier n\'est pas assigné à votre service.'));
        }

        if ($tabdepot->statut_circuit !== 'service') {
            abort(403, __('Ce courrier n\'est pas en attente de traitement par un service.'));
        }

        $request->validate([
            'motif' => ['required', 'string', 'max:1000'],
        ], [
            'motif.required' => __('Indiquez pourquoi ce courrier ne vous concerne pas : le Cabinet en a besoin pour le réorienter.'),
        ]);

        $quiRenvoie = $tabdepot->destinataireLabel();

        ServiceNotification::where('iddmd', $tabdepot->id)
            ->where('service', $tabdepot->service_assigne)
            ->update(['is_read' => true]);

        $tabdepot->update([
            'statut_circuit' => 'fatou',
            'service_assigne' => null,
            'destination_type' => null,
            'resolution_service' => null,
        ]);

        $this->logHistorique($tabdepot, 'service', 'fatou', 'Renvoyé au Cabinet par : ' . $quiRenvoie . ' — Motif : ' . $request->motif);

        return back()->with('success', __('Le courrier a été renvoyé au Cabinet pour être réorienté.'));
    }

    /**
     * Service : marquer une demande comme traitée (fin du circuit), avec le
     * type de résolution retenu par le service (traiter / classer / convoquer).
     */
    public function closeDemande(Request $request, Tabdepot $tabdepot)
    {
        $user = auth()->user();

        if (! $user->canAccessAllServices() && ! $user->ownsFile($tabdepot->service_assigne)) {
            abort(403, __('Ce courrier n\'est pas assigné à votre service.'));
        }

        if ($tabdepot->statut_circuit !== 'service') {
            abort(403, __('Ce courrier n\'est pas en attente de traitement par un service.'));
        }

        $request->validate([
            'resolution' => ['required', 'in:traiter,classer,convoquer'],
            'note_service' => ['nullable', 'string', 'max:2000'],
            'reponses' => ['nullable', 'array', 'max:' . PieceJointe::NOMBRE_MAX],
            'reponses.*' => PieceJointe::REGLE,
        ], [
            'resolution.required' => __('Veuillez choisir une résolution (Traiter, Classer ou Convoquer).'),
            'reponses.*.mimes' => __('La réponse jointe doit être une image (JPG, PNG), un PDF ou un fichier Word.'),
            'reponses.*.max' => __('Chaque document joint ne doit pas dépasser 10 Mo.'),
        ]);

        $note = trim((string) $request->note_service) ?: null;

        $tabdepot->update([
            'statut_circuit' => 'cloture',
            'resolution_service' => $request->resolution,
            'note_service' => $note,
            'cloture_le' => now(),
        ]);

        $reponses = $request->file('reponses') ?? [];
        PieceJointe::enregistrer($tabdepot, $reponses, 'reponse');

        // Sans nom de personne (rang/titre/service), comme partout ailleurs.
        $this->logHistorique($tabdepot, 'service', 'cloture', $tabdepot->resolutionLabel() . ' par : ' . $tabdepot->destinataireLabel()
            . ($note ? ' — Suite donnée : ' . $note : '')
            . (count($reponses) ? ' — ' . count($reponses) . ' document(s) de réponse joint(s)' : ''));

        // La demande est traitée : la notification qui l'annonçait n'a plus
        // besoin d'apparaître comme "à traiter" dans la cloche du service.
        ServiceNotification::where('iddmd', $tabdepot->id)
            ->where('service', $tabdepot->service_assigne)
            ->update(['is_read' => true]);

        $message = match ($request->resolution) {
            'classer' => 'Le courrier a été classé.',
            'convoquer' => 'Le demandeur a été convoqué pour ce courrier.',
            default => 'Le courrier a été marqué comme traité.',
        };

        return back()->with('success', __($message));
    }

    /**
     * Filtre commun à Suivi et à son export : "tous les statuts", ou choisi
     * dans la liste (fatou/service/maire_adjoint/conseiller/cloture) — pour
     * que l'export ne ramène que ce qui est réellement affiché à l'écran.
     */
    private function suiviQuery(?string $search, ?string $statut)
    {
        return Tabdepot::where('statut_circuit', '!=', 'accueil')
            ->filterByStatut($statut)
            ->filtresTableauDeBord(request()->only(Tabdepot::FILTRES_TABLEAU_DE_BORD))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('objet', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('tel', 'like', "%{$search}%")
                        ->orWhere('id', 'like', "%{$search}%")
                        ->orWhere('id', ltrim($search, '0') ?: '0');
                });
            });
    }

    /**
     * Accueil / Admin : suivi de toutes les demandes engagées dans le circuit.
     */
    public function suiviIndex(Request $request)
    {
        if (! auth()->user()->canAccessSuivi()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        // Visiter Suivi vaut consultation : les annotations fraîchement saisies
        // par le Cabinet ne sont plus signalées comme "nouvelles" dans la cloche.
        // "updated_at" est explicitement laissé tel quel (sinon ce simple
        // passage marquerait tous les courriers concernés comme "mis à jour
        // à l'instant", faussant le tri par dernière mise à jour ci-dessous).
        Tabdepot::where('vue_accueil', false)->update(['vue_accueil' => true, 'updated_at' => DB::raw('updated_at')]);

        $search = $request->search;
        $statut = $request->statut;

        $demandes = $this->suiviQuery($search, $statut)
            ->with(['depotHistorique.user', 'dernierHistorique'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // L'Accueil voit où se trouve chaque courrier, pas les annotations du Maire.
        $voirAnnotations = auth()->user()->canSeeAllAnnotations();

        return view('circuit.suivi', compact('demandes', 'search', 'statut', 'voirAnnotations'));
    }

    /**
     * Export Excel (CSV) de Suivi des Demandes, respectant le même filtre par
     * statut et la même recherche que ce qui est affiché à l'écran : "tous",
     * ou seulement un service/l'Adjoint au Maire/le Conseiller/le Cabinet
     * (fatou)/les clôturées, selon ce qui est sélectionné.
     */
    public function suiviExportExcel(Request $request)
    {
        if (! auth()->user()->canAccessSuivi()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $demandes = $this->suiviQuery($request->search, $request->statut)
            ->with('depotHistorique.user')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        // Même règle qu'à l'écran : colonne des annotations absente pour l'Accueil.
        if (auth()->user()->canSeeAllAnnotations()) {
            return $this->streamCsv(
                $demandes,
                ['N°', 'Code', 'Objet', 'Nom', 'Téléphone', 'Origine', 'Où se trouve le courrier', 'Annotations du Maire', 'Enregistré par', 'Dernière mise à jour'],
                fn ($d, $i) => [$i + 1, $d->reference, $d->objet, $d->nom, $d->tel, $d->origine, $d->statutLabel(), $d->remarque_maire, $d->agentAccueil(), $d->updated_at->format('d/m/Y H:i')],
                'suivi_courriers'
            );
        }

        return $this->streamCsv(
            $demandes,
            ['N°', 'Code', 'Objet', 'Nom', 'Téléphone', 'Origine', 'Où se trouve le courrier', 'Enregistré par', 'Dernière mise à jour'],
            fn ($d, $i) => [$i + 1, $d->reference, $d->objet, $d->nom, $d->tel, $d->origine, $d->statutLabel(), $d->agentAccueil(), $d->updated_at->format('d/m/Y H:i')],
            'suivi_courriers'
        );
    }

    /**
     * Détail + historique complet d'un courrier : Accueil / admin (Suivi), le
     * Cabinet (qui l'a orienté et doit pouvoir suivre ce qu'il est devenu),
     * et son destinataire.
     */
    public function historique(Tabdepot $tabdepot)
    {
        if (! $tabdepot->consultablePar(auth()->user())) {
            abort(403, __('Vous n\'avez pas accès à l\'historique de ce courrier.'));
        }

        $tabdepot->load(['piecesJointes', 'copies', 'reponsesDepart']);
        $historiques = $tabdepot->historiques()->with('user')->paginate(10);
        $filesDeCopie = $this->filesDeCopie();

        return view('circuit.historique', compact('tabdepot', 'historiques', 'filesDeCopie'));
    }
}
