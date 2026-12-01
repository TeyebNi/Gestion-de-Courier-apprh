<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tabdepot extends Model
{
     use HasFactory, SoftDeletes;
    protected $table ='tabdepot';
    protected $fillable = [
        'objet', 'reference', 'origine', 'origine_detail', 'piece_jointe', 'nom', 'nni', 'tel', 'daterecp',
        'statut_circuit', 'remarque_maire', 'service_assigne', 'destination_type', 'resolution_service', 'note_service', 'cloture_le', 'vue_accueil'];
    protected $hidden=['created_at' ,'updated_at'];

    protected function casts(): array
    {
        return [
            'vue_accueil' => 'boolean',
            'cloture_le' => 'datetime',
        ];
    }

    /**
     * Filtre par statut réutilisé partout où un tri par étape du circuit est
     * proposé (Gestion des Demandes, Suivi des Demandes) : "service" regroupe
     * service/chef de service (routage vers un département), par
     * opposition à Adjoint au Maire/Conseiller (routage vers une personne).
     * Les trois catégories incluent aussi bien les courriers encore en cours
     * (statut_circuit "service") que déjà clôturés pour cette même catégorie
     * — pour retrouver tout ce qui concerne un service/Adjoint/Conseiller en
     * une seule recherche, qu'il soit terminé ou non. "Clôturée" reste un
     * filtre à part, pour voir tout ce qui est terminé tous destinataires
     * confondus.
     */
    public function scopeFilterByStatut($query, ?string $statut)
    {
        if (! $statut) {
            return $query;
        }

        // "destination_type" absent (NULL) ne vaut "service" que tant que le
        // courrier y est encore (vieilles données sans ce champ) — une fois
        // clôturé sans avoir jamais été routé (Cabinet "classer directement"),
        // ce NULL ne doit pas le faire apparaître comme "chez un service".
        $serviceDestinationTypes = ['service', 'chef_service'];

        return match ($statut) {
            'service' => $query->where(fn ($q) => $q
                ->where(fn ($qq) => $qq->where('statut_circuit', 'service')
                    ->where(fn ($qqq) => $qqq->whereNull('destination_type')->orWhereIn('destination_type', $serviceDestinationTypes)))
                ->orWhere(fn ($qq) => $qq->where('statut_circuit', 'cloture')->whereIn('destination_type', $serviceDestinationTypes))),
            'maire_adjoint', 'conseiller' => $query->where(fn ($q) => $q->whereIn('statut_circuit', ['service', 'cloture'])->where('destination_type', $statut)),
            // Transmis hors circuit : autorité externe ou "Autre" destinataire.
            'externe' => $query->whereIn('destination_type', ['externe', 'autre']),
            // Tout ce qui n'est pas encore clôturé, quelle que soit l'étape.
            'en_cours' => $query->where('statut_circuit', '!=', 'cloture'),
            default => $query->where('statut_circuit', $statut),
        };
    }

    /**
     * Filtres ouverts depuis le tableau de bord (chaque tuile, étape, barre
     * ou point du graphique mène à la liste exacte qu'il compte) :
     * - retard=1 : en retard (Tabdepot::enRetard) ;
     * - periode=jour|semaine : déposés aujourd'hui / depuis lundi ;
     * - mois=AAAA-MM : reçus ce mois-là (date de réception) ;
     * - destinataire=X : chez X (un service compte aussi son Chef de Service) ;
     * - resolution=traiter|classer|convoquer|transmettre ;
     * - cloture=mois : clôturés ce mois-ci.
     */
    public const FILTRES_TABLEAU_DE_BORD = ['retard', 'periode', 'mois', 'destinataire', 'resolution', 'cloture'];

    public function scopeFiltresTableauDeBord($query, array $f)
    {
        return $query
            ->when(! empty($f['retard']), fn ($q) => $q->enRetard())
            ->when(($f['periode'] ?? null) === 'jour', fn ($q) => $q->whereDate('created_at', today()))
            ->when(($f['periode'] ?? null) === 'semaine', fn ($q) => $q->where('created_at', '>=', now()->startOfWeek()))
            ->when(preg_match('/^(\d{4})-(\d{2})$/', (string) ($f['mois'] ?? ''), $m), fn ($q) => $q
                ->whereYear('daterecp', $m[1])->whereMonth('daterecp', $m[2]))
            ->when(! empty($f['destinataire']), fn ($q) => $q->whereIn('service_assigne', [
                $f['destinataire'], 'Chef de Service — ' . $f['destinataire'],
            ]))
            ->when(! empty($f['resolution']), fn ($q) => $q->where('resolution_service', $f['resolution']))
            ->when(($f['cloture'] ?? null) === 'mois', fn ($q) => $q->where('statut_circuit', 'cloture')
                ->where(fn ($qq) => $qq->where('cloture_le', '>=', now()->startOfMonth())
                    ->orWhere(fn ($q3) => $q3->whereNull('cloture_le')->where('updated_at', '>=', now()->startOfMonth()))));
    }

    /**
     * Libellés des filtres du tableau de bord actifs dans cette requête,
     * affichés au-dessus de la liste (avec un lien pour les retirer).
     */
    public static function filtresTableauDeBordActifs(array $f): array
    {
        $resolutions = ['traiter' => 'Traitée', 'classer' => 'Classée', 'convoquer' => 'Convoquée', 'transmettre' => 'Transmise'];
        $actifs = [];
        if (! empty($f['retard'])) {
            $actifs[] = __('En retard');
        }
        if (($f['periode'] ?? null) === 'jour') {
            $actifs[] = __("Déposés aujourd'hui");
        }
        if (($f['periode'] ?? null) === 'semaine') {
            $actifs[] = __('Déposés cette semaine');
        }
        if (preg_match('/^(\d{4})-(\d{2})$/', (string) ($f['mois'] ?? ''), $m)) {
            $actifs[] = __('Reçus en :mois', ['mois' => \Carbon\Carbon::create((int) $m[1], (int) $m[2], 1)->locale(app()->getLocale())->translatedFormat('F Y')]);
        }
        if (! empty($f['destinataire'])) {
            $actifs[] = __('Chez :destinataire', ['destinataire' => self::traduireDestinataire($f['destinataire'])]);
        }
        if (! empty($f['resolution'])) {
            $actifs[] = __($resolutions[$f['resolution']] ?? $f['resolution']);
        }
        if (($f['cloture'] ?? null) === 'mois') {
            $actifs[] = __('Clôturés ce mois');
        }

        return $actifs;
    }

    /**
     * Annotations du Maire visibles par cet utilisateur : Cabinet, admin à
     * accès complet, ou le destinataire même du courrier — jamais l'Accueil.
     */
    public function annotationsVisiblesPar(User $user): bool
    {
        return $user->canSeeAllAnnotations()
            || $user->ownsFile($this->service_assigne)
            || $this->estEnCopiePour($user);
    }

    /**
     * Seuils d'ancienneté d'un courrier à son étape actuelle (en jours) :
     * au-delà, il est signalé en orange (à surveiller) puis en rouge (en retard).
     */
    public const JOURS_A_SURVEILLER = 7;
    public const JOURS_EN_RETARD = 15;

    /**
     * Courriers en retard (en SQL, pour compter sans tout charger) : pas
     * clôturés, et aucun vrai changement d'étape depuis JOURS_EN_RETARD jours
     * — même règle que joursALEtape(), les simples notes ne comptant pas.
     */
    public function scopeEnRetard($query, ?int $jours = null)
    {
        $limite = now()->subDays($jours ?? self::JOURS_EN_RETARD);

        return $query->where('statut_circuit', '!=', 'cloture')
            ->where('created_at', '<=', $limite)
            ->whereDoesntHave('historiques', fn ($q) => $q
                ->where('created_at', '>', $limite)
                ->where(fn ($qq) => $qq->whereNull('de_statut')->orWhereColumn('de_statut', '!=', 'vers_statut')));
    }

    /**
     * Dernière étape du circuit : sa date dit depuis quand le courrier
     * attend là où il est (à charger avec with('dernierHistorique') dans les
     * listes, pour éviter une requête par ligne).
     */
    public function dernierHistorique()
    {
        // Seuls les vrais changements d'étape comptent : une simple note
        // (informations modifiées, code corrigé...) a de_statut = vers_statut
        // et ne doit pas remettre l'ancienneté à zéro.
        return $this->hasOne(DemandeHistorique::class, 'tabdepot_id')->ofMany(['id' => 'max'], function ($q) {
            $q->where(fn ($qq) => $qq->whereNull('de_statut')->orWhereColumn('de_statut', '!=', 'vers_statut'));
        });
    }

    /**
     * Nombre de jours passés à l'étape actuelle (null une fois clôturé : il
     * n'attend plus personne).
     */
    public function joursALEtape(): ?int
    {
        if ($this->statut_circuit === 'cloture') {
            return null;
        }

        $depuis = $this->dernierHistorique?->created_at ?? $this->created_at;

        return $depuis ? (int) floor($depuis->diffInDays(now())) : null;
    }

    /**
     * Documents joints en plus du scan principal (piece_jointe) : documents
     * déposés, et réponse(s) jointe(s) par le destinataire à la clôture.
     */
    public function piecesJointes()
    {
        return $this->morphMany(PieceJointe::class, 'attachable')->orderBy('id');
    }

    /** Destinataires en copie « pour information ». */
    public function copies()
    {
        return $this->hasMany(CourrierCopie::class, 'tabdepot_id')->orderBy('destinataire');
    }

    /** Courriers départ envoyés en réponse à ce courrier. */
    public function reponsesDepart()
    {
        return $this->hasMany(CourrierDepart::class, 'tabdepot_id')->orderByDesc('date_envoi');
    }

    /** Ce compte reçoit-il ce courrier en copie pour information ? */
    public function estEnCopiePour(User $user): bool
    {
        $keys = $user->fileKeys();

        return $keys !== [] && $this->copies()->whereIn('destinataire', $keys)->exists();
    }

    /**
     * Qui peut consulter ce courrier (détail, historique, documents) :
     * Accueil/admin, Cabinet, son destinataire, et les destinataires en copie.
     */
    public function consultablePar(User $user): bool
    {
        return $user->canAccessDepot()
            || $user->canAccessCabinet()
            || $user->canAccessAllServices()
            || $user->ownsFile($this->service_assigne)
            || $this->estEnCopiePour($user);
    }

    /** Nombre total de documents (scan principal + pièces jointes). */
    public function nombreDocuments(): int
    {
        return ($this->piece_jointe ? 1 : 0)
            + ($this->relationLoaded('piecesJointes') ? $this->piecesJointes->count() : $this->piecesJointes()->count());
    }

    public function historiques()
    {
        return $this->hasMany(DemandeHistorique::class, 'tabdepot_id')->orderByDesc('created_at');
    }

    /**
     * L'entrée d'historique du dépôt initial ("→ accueil"), pour retrouver
     * quel agent Accueil a enregistré cette demande — utile maintenant que
     * plusieurs comptes Accueil distincts coexistent.
     */
    public function depotHistorique()
    {
        return $this->hasOne(DemandeHistorique::class, 'tabdepot_id')->where('vers_statut', 'accueil')->oldest();
    }

    /**
     * Nom de l'agent Accueil qui a enregistré cette demande, ou null si
     * l'information n'est pas disponible (donnée historique, ou compte
     * supprimé depuis).
     */
    public function agentAccueil(): ?string
    {
        return $this->depotHistorique?->user?->name;
    }

    /**
     * Date de réception affichée au format local, tolérante à une valeur
     * historique mal formée plutôt que de faire planter la page.
     */
    public function daterecpFormatted(): string
    {
        if (! $this->daterecp) {
            return '—';
        }

        try {
            return \Carbon\Carbon::parse($this->daterecp)->format('d/m/Y');
        } catch (\Exception $e) {
            return $this->daterecp;
        }
    }

    /**
     * Rang protocolaire en toutes lettres courtes : 1 → "1er", 2 → "2e".
     */
    public static function rangLabel(int $ordre): string
    {
        return $ordre === 1 ? '1er' : $ordre . 'e';
    }

    /**
     * Libellé d'un Adjoint au Maire sans son nom : par son rang
     * ("1er Adjoint au Maire"), ou générique s'il n'a pas de rang.
     */
    public static function adjointLabel(?int $ordre): string
    {
        return $ordre ? self::rangLabel($ordre) . ' Adjoint au Maire' : 'Adjoint au Maire';
    }

    /**
     * Destinataire affiché du courrier, SANS nom de personne (Accueil, Suivi,
     * Cabinet, historique...) : rang pour un Adjoint au Maire, titre du poste
     * pour un Conseiller, service pour un Chef de Service. Renvoie
     * [article, libellé] pour que l'appelant puisse composer "Chez le ...",
     * "par l'..." ou l'afficher seul.
     */
    private function destinataireParts(): array
    {
        $value = $this->service_assigne ?? '—';

        if (in_array($this->destination_type, ['maire_adjoint', 'chef_service'], true)) {
            $holder = User::where('role_kind', $this->destination_type)
                ->where('service', $this->service_assigne)
                ->first(['ordre', 'division_of']);
        }
        $parent = isset($holder) && $holder?->division_of ? ' — ' . self::serviceName($holder->division_of) : '';

        return match ($this->destination_type) {
            // L'identifiant de file est désormais le poste lui-même
            // (« 2e Adjoint au Maire », « Chef de Service — Service X ») :
            // il se lit tel quel, même si le compte a été supprimé depuis.
            'maire_adjoint' => match (true) {
                (bool) ($holder?->ordre ?? null) => ['le ', self::adjointLabel($holder->ordre)],
                (bool) preg_match('/^\d+(er|e) Adjoint au Maire$/u', $value) => ['le ', $value],
                default => ["l'", 'Adjoint au Maire'],
            },
            'chef_service' => match (true) {
                $parent !== '' => ['le ', 'Chef de Service' . $parent],
                str_starts_with($value, 'Chef de Service — ') => ['le ', $value],
                default => ['le ', 'Chef de Service'],
            },
            'conseiller' => ['le ', stripos($value, 'conseiller') === 0 ? $value : 'Conseiller : ' . $value],
            'externe' => ["l'", 'Autorité externe : ' . $value],
            'autre' => ['', $value],
            // Courrier orienté vers un service : c'est son Chef de Service qui
            // le reçoit (User::fileKeys()), d'où « Chez le Chef de Service —
            // Service X ». Sans Chef de Service, le service seul.
            default => User::where('role_kind', 'chef_service')->where('division_of', $this->service_assigne)->exists()
                ? ['le ', 'Chef de Service — ' . self::serviceName($value)]
                : ['le ', self::serviceName($value)],
        };
    }

    /**
     * Nom complet d'un service : les noms enregistrés commencent déjà par
     * "Service" (ex: "Service Informatique") ; un ancien nom qui ne le porte
     * pas encore est préfixé pour rester lisible ("Service Etat Civil").
     */
    public static function serviceName(string $name): string
    {
        return stripos($name, 'service') === 0 ? $name : 'Service ' . $name;
    }

    /**
     * Destinataire seul, sans article (ex: "1er Adjoint au Maire",
     * "Service Etat Civil") — pour l'historique et le détail du courrier.
     */
    public function destinataireLabel(): ?string
    {
        return $this->service_assigne ? $this->destinataireParts()[1] : null;
    }

    /**
     * Autorités hors commune proposées au Cabinet quand le Maire transmet un
     * courrier à l'extérieur. "Autre" (dans le formulaire) permet d'en saisir
     * librement une autre (ministère, établissement public...).
     */
    public const AUTORITES_EXTERNES = [
        'Hakem (Préfet)',
        'Wali (Gouverneur)',
    ];

    public function statutLabel(): string
    {
        // Aucun nom de personne ici : voir destinataireParts().
        $who = fn () => implode('', $this->destinataireParts());

        return match ($this->statut_circuit) {
            'accueil' => 'À l\'accueil',
            'fatou' => 'Chez le Cabinet de Maire',
            'service' => 'Chez ' . $who(),
            'cloture' => 'Clôturée (' . ($this->resolutionLabel() ?: 'traitée par le service') . ')'
                . ($this->service_assigne
                    ? (in_array($this->destination_type, ['externe', 'autre'], true)
                        ? ' — à ' . ($this->destination_type === 'autre' ? ': ' : '') . $who()
                        : ' — par ' . $who())
                    : ''),
            default => $this->statut_circuit ?? 'À l\'accueil',
        };
    }

    /**
     * Version AFFICHÉE d'un destinataire, traduite quand l'interface est en
     * arabe. Les identifiants eux-mêmes (« 1er Adjoint au Maire »,
     * « Chef de Service — X ») restent en français en base : ce sont des
     * clés de file, jamais traduites (voir User::posteKey()).
     */
    public static function traduireDestinataire(?string $label): ?string
    {
        if ($label === null || app()->getLocale() !== 'ar') {
            return $label;
        }

        $ordinaux = [1 => 'الأول', 2 => 'الثاني', 3 => 'الثالث', 4 => 'الرابع', 5 => 'الخامس', 6 => 'السادس', 7 => 'السابع', 8 => 'الثامن', 9 => 'التاسع', 10 => 'العاشر'];

        if (preg_match('/^(\d+)(?:er|e) Adjoint au Maire$/u', $label, $m)) {
            return 'المساعد ' . ($ordinaux[(int) $m[1]] ?? $m[1]) . ' للعمدة';
        }
        if (preg_match('/^Chef de Service — (.+)$/u', $label, $m)) {
            return 'رئيس المصلحة — ' . self::traduireDestinataire($m[1]);
        }
        if (preg_match('/^Autorité externe : (.+)$/u', $label, $m)) {
            return 'سلطة خارجية : ' . $m[1];
        }
        if (preg_match('/^Conseiller : (.+)$/u', $label, $m)) {
            return 'المستشار : ' . $m[1];
        }

        return __($label);
    }

    /** destinataireLabel() pour l'affichage (traduit en arabe). */
    public function destinataireLabelAffiche(): ?string
    {
        return self::traduireDestinataire($this->destinataireLabel());
    }

    /**
     * statutLabel() pour l'affichage. En français, identique à statutLabel()
     * (qui reste la version enregistrée dans les journaux et les exports).
     */
    public function statutLabelAffiche(): string
    {
        if (app()->getLocale() !== 'ar') {
            return $this->statutLabel();
        }

        $dest = fn () => self::traduireDestinataire($this->destinataireParts()[1]);

        return match ($this->statut_circuit) {
            'fatou' => 'لدى ديوان العمدة',
            'service' => 'لدى ' . $dest(),
            'cloture' => 'مغلقة (' . ($this->resolutionLabel() ? __($this->resolutionLabel()) : 'عولجت من المصلحة') . ')'
                . ($this->service_assigne
                    ? (in_array($this->destination_type, ['externe', 'autre'], true) ? ' — إلى ' : ' — من طرف ') . $dest()
                    : ''),
            default => 'في الاستقبال',
        };
    }

    /**
     * Libellé de la résolution choisie par le service à la clôture
     * (traiter/classer/convoquer), réutilisé partout où le statut est affiché.
     */
    public function resolutionLabel(): ?string
    {
        return match ($this->resolution_service) {
            'traiter' => 'Traitée',
            'classer' => 'Classée',
            'convoquer' => 'Convoquée',
            'transmettre' => 'Transmise',
            default => null,
        };
    }

    /**
     * Libellé court d'une étape du circuit, pour l'affichage de l'historique
     * des transferts (ex: "fatou" s'affiche "Cabinet de Maire").
     */
    public static function circuitStepLabel(?string $step): string
    {
        return match ($step) {
            'accueil' => 'Accueil',
            'fatou' => 'Cabinet de Maire',
            'service' => 'Service',
            'cloture' => 'Clôturée',
            default => $step ? ucfirst($step) : '',
        };
    }

    /**
     * Classe de badge Bootstrap associée à une étape du circuit, réutilisée
     * partout où le statut est affiché (Gestion des Demandes, Suivi, Historique).
     */
    public static function circuitStepBadgeClass(?string $step): string
    {
        return match ($step) {
            'fatou' => 'badge-info',
            'service' => 'badge-primary',
            'cloture' => 'badge-success',
            default => 'badge-secondary',
        };
    }
}
