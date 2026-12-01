<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Orientation;
use App\Models\UserAuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

use App\Traits\ExportsCsv;

class UserController extends Controller
{
    use ExportsCsv;

    /**
     * Journalise une action sur un compte utilisateur (créer/modifier/supprimer/
     * réinitialiser un mot de passe), pour la traçabilité et l'imputabilité —
     * l'acteur et la cible sont capturés par leur nom (pas seulement leur id),
     * pour que le journal reste lisible même après la suppression d'un compte.
     */
    private function logAudit(string $action, User $target, ?string $details = null): void
    {
        UserAuditLog::create([
            'actor_id' => auth()->id(),
            'actor_name' => auth()->user()->name,
            'target_user_id' => $target->id,
            'target_name' => $target->name,
            'action' => $action,
            'details' => $details,
        ]);
    }

    /**
     * Reproduit User::canAccessDepot() à partir des champs du formulaire
     * (avant la création/mise à jour du compte) : un compte Admin, ou un
     * compte "user" sans rôle à la carte ni service, aura accès à l'Accueil
     * — le téléphone doit donc lui être demandé dans les deux cas, pour
     * rester identifiable dans l'historique et pouvoir se connecter par
     * téléphone, plutôt que de ne l'exiger que pour un compte Admin alors
     * qu'un simple oubli de service donne les mêmes droits en silence.
     */
    private function willAccessDepot(Request $request): bool
    {
        if ($request->role === 'admin') {
            return true;
        }

        return $request->role === 'user'
            && (empty($request->role_kind) || $request->role_kind === 'user')
            && empty($request->service);
    }

    /**
     * "service" sert d'identifiant de file unique pour router les courriers
     * (Tabdepot.service_assigne) : un Adjoint au Maire/Chef de
     * Service/Conseiller dont le nom ou le titre de poste coïncide avec un
     * autre compte "à la carte" — ou avec un service réel (Orientation) —
     * partagerait silencieusement sa file avec lui. Rien ne l'empêchait
     * jusqu'ici ; c'est ce que cette vérification bloque.
     */
    /**
     * Un poste = un seul titulaire : renvoie [champ => message] si le compte
     * demandé occupe un poste déjà pris, null sinon.
     * - un seul Chef de Service par service ;
     * - un seul rang (ordre d'affichage) par Adjoint au Maire / Conseiller
     *   (pas deux "Adjoint au Maire n° 1") ;
     * - pas deux comptes avec le même identifiant de poste (voir
     *   User::posteKey()), ni un identifiant identique à un service existant.
     */
    private function postConflict(Request $request, ?string $specialKind, ?string $service, ?int $ignoreUserId = null): ?array
    {
        if ($specialKind === null) {
            return null;
        }

        $others = fn () => User::where('role_kind', $specialKind)
            ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId));

        if ($specialKind === 'chef_service' && $request->division_of) {
            $chef = $others()->where('division_of', $request->division_of)->first();
            if ($chef) {
                return ['division_of' => "Le service « {$request->division_of} » a déjà un Chef de Service : {$chef->name}. Modifiez ou supprimez ce compte avant d'en attribuer un autre."];
            }
        }

        if (in_array($specialKind, User::rolesWithDisplayOrder(), true) && $request->filled('ordre')) {
            $holder = $others()->where('ordre', (int) $request->ordre)->first();
            if ($holder) {
                $label = User::specialServiceRoles()[$specialKind];
                return ['ordre' => "Le rang {$request->ordre} ({$label}) est déjà attribué à {$holder->name}. Choisissez un autre rang."];
            }
        }

        if ($this->routingKeyTaken($service, $ignoreUserId)) {
            $field = match ($specialKind) {
                'maire_adjoint' => 'ordre',
                'chef_service' => 'division_of',
                default => 'role_title',
            };
            $holder = User::whereNotNull('role_kind')->where('service', $service)
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->first();

            return [$field => $holder
                ? __('« :service » est déjà attribué à :name (:role). Deux comptes ne peuvent pas occuper le même poste.', ['service' => $service, 'name' => $holder->name, 'role' => __($holder->specialServiceLabel())])
                : __('« :service » est déjà le nom d\'un service existant. Choisissez un autre nom/titre.', ['service' => $service])];
        }

        return null;
    }

    private function routingKeyTaken(?string $service, ?int $ignoreUserId = null): bool
    {
        if (! $service) {
            return false;
        }

        $usedByAnotherAccount = User::whereNotNull('role_kind')
            ->where('service', $service)
            ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->exists();

        return $usedByAnotherAccount || Orientation::where('name', $service)->exists();
    }

    /**
     * Le Cabinet de Maire oriente les courriers vers les Adjoints au Maire,
     * Chefs de Service et Conseillers : il peut gérer ces
     * comptes-là — et uniquement ceux-là — sans avoir les autres droits de
     * "Les Utilisateurs" (comptes Admin, Accueil, Cabinet, services).
     */
    private function cabinetScoped(): bool
    {
        return ! auth()->user()->canManageUsers() && auth()->user()->canAccessCabinet();
    }

    private function isSpecialAccount(?string $roleKind): bool
    {
        return array_key_exists((string) $roleKind, User::specialServiceRoles());
    }

    /**
     * Autorise un administrateur habilité, ou le Cabinet pour un compte "à la
     * carte" uniquement (cible existante, et rôle demandé à la création/
     * modification).
     */
    private function authorizeAccountManagement(?User $target = null, ?Request $request = null): void
    {
        if (auth()->user()->canManageUsers()) {
            return;
        }

        $allowed = auth()->user()->canAccessCabinet()
            && ($target === null || $this->isSpecialAccount($target->role_kind))
            && ($request === null || ($request->role === 'user' && $this->isSpecialAccount($request->role_kind)));

        if (! $allowed) {
            abort(403, __(auth()->user()->canAccessCabinet()
                ? "Le Cabinet de Maire ne peut gérer que les comptes Adjoint au Maire, Chef de Service et Conseiller."
                : "Cette page est réservée aux administrateurs habilités à gérer les comptes."));
        }
    }

    public function index(Request $request)
{
    $this->authorizeAccountManagement();
    $cabinetScoped = $this->cabinetScoped();

    $search = $request->input('search');
    $query = User::orderBy('id', 'asc')
        ->when($cabinetScoped, fn ($q) => $q->whereIn('role_kind', array_keys(User::specialServiceRoles())));
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }
    $users = $query->paginate(10)->appends(['search' => $search]);
    $services = Orientation::pluck('name');
    $adminCount = User::where('role', 'admin')->count();
    return view('users.index', compact('users', 'services', 'adminCount', 'search', 'cabinetScoped'));
}

    public function store(Request $request)
    {
        $this->authorizeAccountManagement(null, $request);

        $request->validate([
            // « / » et « . » : noms mauritaniens abrégés (O/ = Ould, M/ = Mint).
            'name' => ['required', 'string', 'max:255', "regex:/^[\pL\s'.\/-]+$/u"],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'tel' => [Rule::requiredIf($this->willAccessDepot($request)), 'nullable', 'regex:/^[234]\d{7}$/', Rule::unique('users', 'tel')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:admin,user,fatou'],
            'role_kind' => ['nullable', Rule::in(array_merge(['user'], array_keys(User::specialServiceRoles())))],
            'division_of' => [Rule::requiredIf(in_array($request->role_kind, User::serviceNestedRoleKinds())), 'nullable', Rule::in(Orientation::pluck('name'))],
            'role_title' => [Rule::requiredIf(in_array($request->role_kind, User::rolesWithOwnTitle())), 'nullable', 'string', 'max:255'],
            'ordre' => [Rule::requiredIf($request->role_kind === 'maire_adjoint'), 'nullable', 'integer', 'min:1'],
            'service' => ['nullable', 'string', 'max:255'],
        ], [
            'name.regex' => __('Le nom ne doit contenir que des lettres, espaces, apostrophes, tirets, points et « / » (ex : O/, M/).'),
            'email.unique' => __('Cet email est déjà utilisé par un autre utilisateur.'),
            'tel.required' => __('Le téléphone est obligatoire pour ce compte, qui a accès à l\'Accueil (utilisé pour identifier qui a déposé un courrier, et pour se connecter).'),
            'tel.regex' => __('Le téléphone doit contenir 8 chiffres et commencer par 2, 3 ou 4.'),
            'tel.unique' => __('Ce téléphone est déjà utilisé par un autre utilisateur.'),
            'division_of.required' => __('Veuillez choisir de quel service dépend ce compte.'),
            'division_of.in' => __('Veuillez choisir un service valide.'),
            'role_title.required' => __('Veuillez indiquer le titre de ce poste.'),
            'ordre.required' => __('Le rang de l\'Adjoint au Maire est obligatoire : c\'est lui qui identifie le poste (1er, 2e Adjoint...).'),
        ]);

        $isAdminOrFatou = in_array($request->role, ['admin', 'fatou']);
        $specialKind = ! $isAdminOrFatou && array_key_exists($request->role_kind, User::specialServiceRoles()) ? $request->role_kind : null;
        $hasOwnTitle = in_array($specialKind, User::rolesWithOwnTitle());
        $hasDisplayOrder = in_array($specialKind, User::rolesWithDisplayOrder());

        // Un compte "à la carte" est identifié par son POSTE (rang, service
        // dirigé, titre), jamais par le nom de la personne : un changement de
        // titulaire ne change rien au routage (voir User::posteKey()).
        $service = match (true) {
            $isAdminOrFatou => null,
            $specialKind !== null => User::posteKey($specialKind, $request->filled('ordre') ? (int) $request->ordre : null, $request->role_title, $request->division_of),
            default => $request->service,
        };

        if ($conflict = $this->postConflict($request, $specialKind, $service)) {
            return back()->withErrors($conflict)->withInput();
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'tel' => $this->willAccessDepot($request) ? $request->tel : null,
            'password' => bcrypt($request->password),
            'role' => UserRole::from($request->role),
            'role_kind' => $specialKind,
            'division_of' => in_array($specialKind, User::serviceNestedRoleKinds()) ? $request->division_of : null,
            'role_title' => $hasOwnTitle ? $request->role_title : null,
            'ordre' => $hasDisplayOrder ? $request->ordre : null,
            'service' => $service,
            'can_manage_users' => $request->role === 'admin' ? $request->boolean('can_manage_users') : true,
            'can_access_cabinet' => $request->role === 'admin' ? $request->boolean('can_access_cabinet') : true,
            'can_access_all_services' => $request->role === 'admin' ? $request->boolean('can_access_all_services') : true,
        ]);

        $this->logAudit('created', $user, 'Rôle : ' . ($user->isAdmin() ? 'Admin' : ucfirst($request->role)) . '. Service : ' . ($user->service ?: 'Aucun') . '.');

        return redirect()->route('users.index')->with('success', __('Compte de :name créé avec succès.', ['name' => $user->name]));
    }

    public function auditLog(Request $request)
    {
        if (! auth()->user()->canManageUsers()) {
            abort(403, __('Cette page est réservée aux administrateurs habilités à gérer les comptes.'));
        }

        $search = $request->input('search');
        $query = UserAuditLog::orderByDesc('created_at');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('actor_name', 'like', "%{$search}%")
                  ->orWhere('target_name', 'like', "%{$search}%")
                  ->orWhere('details', 'like', "%{$search}%");
            });
        }
        $logs = $query->paginate(10)->appends(['search' => $search]);

        return view('users.audit-log', compact('logs', 'search'));
    }

    public function exportExcel()
    {
        if (! auth()->user()->canManageUsers()) {
            abort(403, __('Cette page est réservée aux administrateurs habilités à gérer les comptes.'));
        }

        $users = User::orderby('id', 'asc')->get();

        return $this->streamCsv(
            $users,
            ['N°', 'Nom', 'Email', 'Rôle', 'Service'],
            fn ($u, $i) => [$i + 1, $u->name, $u->email, $u->isAdmin() ? 'Admin' : 'User', $u->service ?: ''],
            'utilisateurs'
        );
    }

   public function update(Request $request, User $user)
{
    $this->authorizeAccountManagement($user, $request);

    $request->validate([
        'name' => ['required', 'string', 'max:255', "regex:/^[\pL\s'.\/-]+$/u"],
        'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        'tel' => [Rule::requiredIf($this->willAccessDepot($request)), 'nullable', 'regex:/^[234]\d{7}$/', Rule::unique('users', 'tel')->ignore($user->id)],
        'role' => ['required', 'in:admin,user,fatou'],
        'role_kind' => ['nullable', Rule::in(array_merge(['user'], array_keys(User::specialServiceRoles())))],
        'division_of' => [Rule::requiredIf(in_array($request->role_kind, User::serviceNestedRoleKinds())), 'nullable', Rule::in(Orientation::pluck('name'))],
        'role_title' => [Rule::requiredIf(in_array($request->role_kind, User::rolesWithOwnTitle())), 'nullable', 'string', 'max:255'],
        'ordre' => [Rule::requiredIf($request->role_kind === 'maire_adjoint'), 'nullable', 'integer', 'min:1'],
        'service' => ['nullable', 'string', 'max:255'],
        'can_manage_users' => ['nullable', 'boolean'],
        'can_access_cabinet' => ['nullable', 'boolean'],
        'can_access_all_services' => ['nullable', 'boolean'],
    ], [
        'name.regex' => __('Le nom ne doit contenir que des lettres, espaces, apostrophes, tirets, points et « / » (ex : O/, M/).'),
        'email.unique' => __('Cet email est déjà utilisé par un autre utilisateur.'),
        'tel.required' => __('Le téléphone est obligatoire pour ce compte, qui a accès à l\'Accueil (utilisé pour identifier qui a déposé un courrier, et pour se connecter).'),
        'tel.regex' => __('Le téléphone doit contenir 8 chiffres et commencer par 2, 3 ou 4.'),
        'tel.unique' => __('Ce téléphone est déjà utilisé par un autre utilisateur.'),
        'division_of.required' => __('Veuillez choisir de quel service dépend ce compte.'),
        'division_of.in' => __('Veuillez choisir un service valide.'),
        'role_title.required' => __('Veuillez indiquer le titre de ce poste.'),
        'ordre.required' => __('Le rang de l\'Adjoint au Maire est obligatoire : c\'est lui qui identifie le poste (1er, 2e Adjoint...).'),
    ]);

    if ($user->isAdmin() && $request->role === 'user' && User::where('role', 'admin')->count() <= 1) {
        return redirect()->route('users.index')->with('error', __('Impossible de rétrograder le dernier administrateur.'));
    }

    $willManageUsers = $request->role === 'admin' && $request->boolean('can_manage_users');
    $otherAdminsCanManageUsers = User::where('id', '!=', $user->id)
        ->where('role', 'admin')
        ->where('can_manage_users', true)
        ->exists();

    if ($user->canManageUsers() && ! $willManageUsers && ! $otherAdminsCanManageUsers) {
        return redirect()->route('users.index')->with('error', __('Impossible de retirer l\'accès à "Les Utilisateurs" : aucun autre administrateur ne pourrait plus gérer les comptes.'));
    }

    $isAdminOrFatou = in_array($request->role, ['admin', 'fatou']);
    $specialKind = ! $isAdminOrFatou && array_key_exists($request->role_kind, User::specialServiceRoles()) ? $request->role_kind : null;
    $hasOwnTitle = in_array($specialKind, User::rolesWithOwnTitle());
    $hasDisplayOrder = in_array($specialKind, User::rolesWithDisplayOrder());

    $service = match (true) {
        $isAdminOrFatou => null,
        $specialKind !== null => User::posteKey($specialKind, $request->filled('ordre') ? (int) $request->ordre : null, $request->role_title, $request->division_of),
        default => $request->service,
    };

    if ($conflict = $this->postConflict($request, $specialKind, $service, $user->id)) {
        return back()->withErrors($conflict)->withInput();
    }

    // Un poste qui a encore des courriers en cours ne peut pas changer de
    // nature (Adjoint → Conseiller, ou compte ordinaire...) : ses courriers
    // n'auraient plus de destinataire. Changer de rang/titre/service reste
    // possible : les courriers suivent (User::moveFile()).
    $oldKey = $user->service;
    $oldKind = $user->role_kind;
    if ($oldKind !== null && $oldKind !== $specialKind && ($enCours = $user->courriersEnCoursCount()) > 0) {
        return back()->withErrors(['role_kind' => __('Ce poste a encore :encours courrier(s) en cours : terminez-les avant de changer la fonction de ce compte.', ['encours' => $enCours])])->withInput();
    }

    $user->update([
        'name' => $request->name,
        'email' => $request->email,
        'tel' => $this->willAccessDepot($request) ? $request->tel : null,
        'role' => UserRole::from($request->role),
        'role_kind' => $specialKind,
        'division_of' => in_array($specialKind, User::serviceNestedRoleKinds()) ? $request->division_of : null,
        'role_title' => $hasOwnTitle ? $request->role_title : null,
        'ordre' => $hasDisplayOrder ? $request->ordre : null,
        'service' => $service,
        'can_manage_users' => $request->role === 'admin' ? $request->boolean('can_manage_users') : true,
        'can_access_cabinet' => $request->role === 'admin' ? $request->boolean('can_access_cabinet') : true,
        'can_access_all_services' => $request->role === 'admin' ? $request->boolean('can_access_all_services') : true,
    ]);

    if ($oldKind !== null && $oldKind === $specialKind && $oldKey && $service && $oldKey !== $service) {
        User::moveFile($oldKey, $service, $specialKind);
    }

    $roleLabel = $user->isAdmin() ? 'Administrateur' : 'Utilisateur';

    $this->logAudit('updated', $user, 'Rôle : ' . ($user->isAdmin() ? 'Admin' : 'User') . '. Service : ' . ($user->service ?: 'Aucun') . '.');

    return redirect()->route('users.index')->with('success', __(':rolelabel :name mis à jour avec succès. Nouveau rôle : :user. Service : :aucun.', ['rolelabel' => $roleLabel, 'name' => $user->name, 'user' => ($user->isAdmin() ? 'Admin' : 'User'), 'aucun' => ($user->service ?: 'Aucun')]));
}
    public function resetPassword(Request $request, User $user)
    {
        $this->authorizeAccountManagement($user);

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => bcrypt($request->password)]);

        $this->logAudit('password_reset', $user);

        return redirect()->route('users.index')->with('success', __('Mot de passe de :name réinitialisé avec succès.', ['name' => $user->name]));
    }

    public function destroy(User $user)
    {
        $this->authorizeAccountManagement($user);

        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', __('Vous ne pouvez pas supprimer votre propre compte.'));
        }

        // Seul un administrateur complet est protégé : un compte Accueil (admin
        // restreint) doit pouvoir être supprimé quand l'agent quitte son poste.
        if ($user->isFullAdmin()) {
            return redirect()->route('users.index')->with('error', __('Impossible de supprimer un compte administrateur.'));
        }

        // Un poste avec des courriers en cours ne disparaît pas : ils
        // n'auraient plus de destinataire. Pour remplacer la personne, on
        // modifie le compte (nom, email, mot de passe) — le poste reste.
        if (($enCours = $user->courriersEnCoursCount()) > 0) {
            return redirect()->route('users.index')->with('error', __('Impossible de supprimer :name : ce poste a encore :encours courrier(s) en cours. Pour remplacer la personne, modifiez plutôt le compte (nom, email, mot de passe) : le poste et ses courriers restent.', ['name' => $user->name, 'encours' => $enCours]));
        }

        $this->logAudit('deleted', $user);

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')->with('success', __('Utilisateur :name supprimé avec succès.', ['name' => $name]));
    }
}