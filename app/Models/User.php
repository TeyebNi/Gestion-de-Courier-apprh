<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Libellés de catégorie pour les rôles "à la carte" (Adjoint au Maire,
     * Chef de Service, Conseiller) : chaque compte de ce type a sa propre file
     * individuelle (comme un service), identifiée par son propre nom dans
     * "service" — ces constantes ne servent qu'à l'affichage de la catégorie
     * (rôle affiché, préfixe de statut), jamais de valeur de "service".
     */
    public const MAIRE_ADJOINT_LABEL = 'Adjoint au Maire';
    public const CHEF_SERVICE_LABEL = 'Chef de Service';
    public const CONSEILLER_LABEL = 'Conseiller';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'tel',
        'password',
        'role',
        'role_kind',
        'division_of',
        'role_title',
        'ordre',
        'service',
        'can_manage_users',
        'can_access_cabinet',
        'can_access_all_services',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'can_manage_users' => 'boolean',
            'can_access_cabinet' => 'boolean',
            'can_access_all_services' => 'boolean',
        ];
    }

    /**
     * Whether this user has the 'admin' role.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Whether this user has the 'fatou' (coordination) role.
     */
    public function isFatou(): bool
    {
        return $this->role === UserRole::Fatou;
    }

    /**
     * Whether this user can access the Dépôt des Demandes module (reception intake).
     * Cabinet de Maire and service users have their own dedicated circuit pages instead.
     */
    public function canAccessDepot(): bool
    {
        return $this->isAdmin() || (! $this->isFatou() && empty($this->service));
    }

    /**
     * Whether this user can access "Suivi des Demandes" (cross-service tracking
     * of every demande in the circuit). Accueil and admins need the full picture;
     * Cabinet de Maire (purely transactional) and service users (scoped to their
     * own queue) do not.
     */
    public function canAccessSuivi(): bool
    {
        return $this->canAccessDepot();
    }

    /**
     * Registre du courrier départ : tenu par le bureau d'ordre (Accueil) et
     * le Cabinet, qui enregistrent ce que la commune envoie.
     */
    public function canAccessDepart(): bool
    {
        return $this->canAccessDepot() || $this->canAccessCabinet();
    }

    /**
     * Rapport mensuel d'activité : l'Accueil (bureau d'ordre, qui enregistre
     * tout le courrier), le Cabinet (qui suit les retards) et les admins.
     * Pas les services : le rapport montre la charge de tous les autres. Il
     * ne contient que des chiffres, jamais d'annotations du Maire.
     */
    public function canAccessRapports(): bool
    {
        return $this->canAccessDepot() || $this->canAccessCabinet();
    }

    /**
     * Files de courriers de ce compte (valeurs de Tabdepot.service_assigne) :
     * la sienne propre, plus — pour un Chef de Service — celle du service
     * qu'il dirige. Le Cabinet oriente vers « Service X » : c'est son Chef de
     * Service qui le reçoit et le traite.
     */
    public function fileKeys(): array
    {
        return array_values(array_unique(array_filter([
            $this->service,
            $this->role_kind === 'chef_service' ? $this->division_of : null,
        ])));
    }

    /**
     * Ce courrier (par son service_assigne) est-il dans l'une des files de ce compte ?
     */
    public function ownsFile(?string $serviceAssigne): bool
    {
        return $serviceAssigne !== null && in_array($serviceAssigne, $this->fileKeys(), true);
    }

    /**
     * Identifiant de file d'un poste « à la carte » : le POSTE, jamais le nom
     * de la personne — l'application est faite pour durer, les titulaires
     * changent. Remplacer une personne = modifier le compte (nom, email, mot
     * de passe) : le poste, et donc ses courriers, restent.
     * - Adjoint au Maire : son rang (« 1er Adjoint au Maire ») ;
     * - Chef de Service : « Chef de Service — <service> » ;
     * - Conseiller : le titre du poste.
     */
    public static function posteKey(string $kind, ?int $ordre, ?string $title, ?string $divisionOf): ?string
    {
        return match ($kind) {
            'maire_adjoint' => $ordre ? Tabdepot::adjointLabel($ordre) : null,
            'chef_service' => $divisionOf ? 'Chef de Service — ' . $divisionOf : null,
            'conseiller' => $title,
            default => null,
        };
    }

    /**
     * Courriers encore en cours dans la file propre de ce compte.
     */
    public function courriersEnCoursCount(): int
    {
        if (! $this->service) {
            return 0;
        }

        return Tabdepot::where('service_assigne', $this->service)->where('statut_circuit', 'service')->count();
    }

    /**
     * Le poste change d'identifiant (nouveau rang, titre corrigé...) : ses
     * courriers et notifications suivent, au lieu de rester orphelins sous
     * l'ancien identifiant.
     */
    public static function moveFile(string $oldKey, string $newKey, string $destinationType): void
    {
        if ($oldKey === $newKey) {
            return;
        }

        DB::transaction(function () use ($oldKey, $newKey, $destinationType) {
            Tabdepot::withTrashed()->where('service_assigne', $oldKey)->where('destination_type', $destinationType)
                ->update(['service_assigne' => $newKey, 'updated_at' => DB::raw('updated_at')]);
            ServiceNotification::where('service', $oldKey)->update(['service' => $newKey]);
        });
    }

    /**
     * Administrateur complet (ni Accueil, ni admin restreint) : seul habilité
     * à modifier la liste des services et à supprimer définitivement.
     */
    public function isFullAdmin(): bool
    {
        return $this->canManageUsers() && $this->canAccessAllServices();
    }

    /**
     * Annotations du Maire : instructions internes destinées à qui traite le
     * courrier, pas à l'Accueil (qui n'a besoin que de savoir où il se trouve,
     * pour renseigner le citoyen). Voient TOUTES les annotations : le Cabinet
     * (qui les saisit) et un admin à accès complet. Le destinataire voit
     * celles de ses propres courriers (Tabdepot::annotationsVisiblesPar()).
     */
    public function canSeeAllAnnotations(): bool
    {
        return $this->canAccessCabinet() || $this->canAccessAllServices();
    }

    /**
     * Whether this admin can access "Les Utilisateurs" (user account management).
     * Lets a specific admin (ex: le compte Accueil) keep the rest of the admin
     * rights (Orientation, Types de demande...) without seeing/managing accounts.
     */
    public function canManageUsers(): bool
    {
        // NULL est traité comme "autorisé" (comportement par défaut d'un admin) :
        // seule une restriction explicite (false) retire l'accès.
        return $this->isAdmin() && $this->can_manage_users !== false;
    }

    /**
     * Whether this user can access the Cabinet (Fatou) coordination pages.
     */
    public function canAccessCabinet(): bool
    {
        return $this->isFatou() || ($this->isAdmin() && $this->can_access_cabinet !== false);
    }

    /**
     * Whether this admin sees every service's queue in "Demandes du Circuit" /
     * "Suivi", instead of being scoped to their own service like a service user.
     * A restricted admin (ex: Accueil) has no service of their own, so being
     * scoped down here means they simply see nothing there — not their concern.
     */
    public function canAccessAllServices(): bool
    {
        return $this->isAdmin() && $this->can_access_all_services !== false;
    }

    /**
     * Kind key => libellé de catégorie, pour les rôles "à la carte" qui ne
     * représentent pas un vrai département (Orientation) mais une personne
     * précise (comme un service, mais individuel plutôt que par département).
     */
    public static function specialServiceRoles(): array
    {
        return [
            'maire_adjoint' => self::MAIRE_ADJOINT_LABEL,
            'chef_service' => self::CHEF_SERVICE_LABEL,
            'conseiller' => self::CONSEILLER_LABEL,
        ];
    }

    /**
     * Parmi les rôles "à la carte", ceux qui dépendent d'un service précis
     * (via "division_of") plutôt que d'être une catégorie transversale comme
     * Adjoint au Maire/Conseiller.
     */
    public static function serviceNestedRoleKinds(): array
    {
        return ['chef_service'];
    }

    /**
     * Parmi les rôles "à la carte", ceux qui ont plusieurs titres distincts
     * possibles (ex: "Conseiller chargé
     * de l'informatique" pour un Conseiller) : "role_title" identifie alors
     * le poste lui-même, indépendamment de qui l'occupe ("name"). Un rôle
     * absent d'ici (Adjoint au Maire, Chef de Service) est identifié par le
     * nom de la personne, faute de titre propre distinct à saisir.
     */
    public static function rolesWithOwnTitle(): array
    {
        return ['conseiller'];
    }

    /**
     * Parmi les rôles "à la carte", ceux qui répondent à un ordre protocolaire
     * fixe (ordre officiel des Adjoints au Maire : n° 1, n° 2...) plutôt
     * que d'être triés alphabétiquement : "ordre" identifie leur rang
     * d'affichage dans les listes de destination du Cabinet de Maire.
     * Les Conseillers n'ont pas de rang (tri alphabétique par titre), et
     * le Chef de Service est déjà rattaché à son service.
     */
    public static function rolesWithDisplayOrder(): array
    {
        return ['maire_adjoint'];
    }

    /**
     * Catégorie de rôle "à la carte" de ce compte (stockée, pas dérivée de
     * "service" qui contient ici son propre nom) — null pour un service réel
     * ou un compte Accueil.
     */
    public function specialServiceKind(): ?string
    {
        return $this->role_kind;
    }

    /**
     * Libellé d'affichage de la catégorie de ce compte (Adjoint au Maire,
     * Chef de Service, Conseiller), ou null si c'est un service réel.
     */
    public function specialServiceLabel(): ?string
    {
        $kind = $this->specialServiceKind();

        return $kind ? (self::specialServiceRoles()[$kind] ?? null) : null;
    }

    /**
     * Whether this account is an Adjoint au Maire : a service-like queue
     * shared by everyone with this role (see MAIRE_ADJOINT_LABEL), not a
     * real department.
     */
    public function isMaireAdjoint(): bool
    {
        return $this->specialServiceKind() === 'maire_adjoint';
    }

    /**
     * Whether this account is a "full" admin (sees everything) as opposed to
     * an admin restricted to specific config areas (ex: le compte Accueil,
     * qui garde Orientation mais pas Cabinet/Utilisateurs).
     * Used to decide which dashboard variant to show.
     */
    public function isUnrestrictedAdmin(): bool
    {
        return $this->isAdmin()
            && $this->canManageUsers()
            && $this->canAccessCabinet()
            && $this->canAccessAllServices();
    }
}