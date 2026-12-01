<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_new_user(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Fatimetou Mint Ahmed',
            'email' => 'fatimetou@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'service' => 'Etat Civil',
        ]);

        $response->assertRedirect(route('users.index'));

        $newUser = User::where('email', 'fatimetou@commune.mr')->firstOrFail();
        $this->assertSame('Etat Civil', $newUser->service);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('motdepasse123', $newUser->password));
    }

    public function test_admin_can_create_a_maire_adjoint_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Ould Mohamed Lagdhaf',
            'email' => 'lagdhaf@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 1,
        ]);

        $response->assertRedirect(route('users.index'));

        // Identifié par son poste (rang), pas par le nom de la personne.
        $newUser = User::where('email', 'lagdhaf@commune.mr')->firstOrFail();
        $this->assertSame('1er Adjoint au Maire', $newUser->service);
        $this->assertTrue($newUser->isMaireAdjoint());
    }

    public function test_mauritanian_abbreviated_names_are_accepted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Abdallah O/ Eleyouta',
            'email' => 'abdallah@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller au cabinet du Maire',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['name' => 'Abdallah O/ Eleyouta']);

        // Toujours refusé : caractères sans rapport avec un nom.
        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => '<script>',
            'email' => 'pirate@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller X',
        ])->assertSessionHasErrors('name');
    }

    public function test_a_maire_adjoint_requires_a_rank(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Sans Rang',
            'email' => 'sansrang@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
        ])->assertSessionHasErrors('ordre');

        $this->assertDatabaseMissing('users', ['email' => 'sansrang@commune.mr']);
    }

    public function test_maire_adjoint_account_ignores_any_service_value_sent_by_the_client(): void
    {
        // L'identifiant de file d'un Adjoint est calculé par le serveur à
        // partir de son rang : jamais un champ "service" arbitraire du client.
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Compte Suspect',
            'email' => 'suspect@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 3,
            'service' => 'Nom Inventé',
        ]);

        $response->assertRedirect(route('users.index'));

        $newUser = User::where('email', 'suspect@commune.mr')->firstOrFail();
        $this->assertSame('3e Adjoint au Maire', $newUser->service);
    }

    public function test_replacing_the_person_keeps_the_post_and_its_courriers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Ancien Adjoint', 'ordre' => 2, 'service' => '2e Adjoint au Maire']);
        $courrier = \App\Models\Tabdepot::create(['daterecp' => '2026-11-30', 'statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => '2e Adjoint au Maire']);

        // Nouvelle personne au même poste : on modifie le nom, rien d'autre.
        $this->actingAs($admin)->put("/utilisateurs/{$adjoint->id}", [
            'name' => 'Nouvel Adjoint',
            'email' => 'nouvel@commune.mr',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame('2e Adjoint au Maire', $adjoint->fresh()->service);
        $this->actingAs($adjoint->fresh())->get('/circuit/service')
            ->assertViewHas('demandes', fn ($d) => $d->contains('id', $courrier->id));
    }

    public function test_changing_a_post_identifier_moves_its_courriers_and_notifications(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $conseiller = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'conseiller', 'name' => 'Un Conseiller', 'role_title' => 'Conseiller juridque', 'service' => 'Conseiller juridque']);
        $courrier = \App\Models\Tabdepot::create(['daterecp' => '2026-11-30', 'statut_circuit' => 'service', 'destination_type' => 'conseiller', 'service_assigne' => 'Conseiller juridque']);
        \App\Models\ServiceNotification::create(['service' => 'Conseiller juridque', 'iddmd' => $courrier->id, 'message' => 'x']);

        // Correction d'une faute dans le titre du poste.
        $this->actingAs($admin)->put("/utilisateurs/{$conseiller->id}", [
            'name' => 'Un Conseiller',
            'email' => $conseiller->email,
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller juridique',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Conseiller juridique', $courrier->fresh()->service_assigne);
        $this->assertDatabaseHas('service_notifications', ['service' => 'Conseiller juridique', 'iddmd' => $courrier->id]);
        $this->actingAs($conseiller->fresh())->get('/circuit/service')
            ->assertViewHas('demandes', fn ($d) => $d->contains('id', $courrier->id));
    }

    public function test_a_post_with_open_courriers_cannot_be_deleted_or_change_function(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Un Adjoint', 'ordre' => 1, 'service' => '1er Adjoint au Maire']);
        \App\Models\Tabdepot::create(['daterecp' => '2026-11-30', 'statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => '1er Adjoint au Maire']);

        $this->actingAs($admin)->delete("/utilisateurs/{$adjoint->id}")->assertSessionHas('error');
        $this->assertNotNull($adjoint->fresh());

        $this->actingAs($admin)->put("/utilisateurs/{$adjoint->id}", [
            'name' => 'Un Adjoint',
            'email' => $adjoint->email,
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller X',
        ])->assertSessionHasErrors('role_kind');
        $this->assertSame('maire_adjoint', $adjoint->fresh()->role_kind);
    }

    public function test_users_index_offers_the_maire_adjoint_role_in_the_form(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/utilisateurs');

        $response->assertOk();
        $response->assertSee('Adjoint au Maire');
    }

    public function test_admin_can_create_a_conseiller_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Compte Test',
            'email' => 'conseiller@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => "Conseiller chargé de l'informatique",
        ]);

        $response->assertRedirect(route('users.index'));

        $newUser = User::where('email', 'conseiller@commune.mr')->firstOrFail();
        // Comme pour Division, "service" (l'identifiant de routage) est le
        // titre du poste, pas le nom de la personne qui l'occupe.
        $this->assertSame("Conseiller chargé de l'informatique", $newUser->service);
        $this->assertSame("Conseiller chargé de l'informatique", $newUser->role_title);
        $this->assertSame('conseiller', $newUser->specialServiceKind());
    }

    public function test_cannot_create_a_conseiller_account_without_a_title(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Compte Test',
            'email' => 'conseiller@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
        ]);

        $response->assertSessionHasErrors('role_title');
        $this->assertDatabaseMissing('users', ['email' => 'conseiller@commune.mr']);
    }

    public function test_two_maire_adjoints_with_the_same_name_are_allowed_since_the_post_identifies_them(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Sidi Mohamed', 'ordre' => 1, 'service' => '1er Adjoint au Maire']);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Sidi Mohamed',
            'email' => 'autre@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame('2e Adjoint au Maire', User::where('email', 'autre@commune.mr')->value('service'));
    }

    public function test_cannot_create_a_special_account_whose_routing_key_collides_with_an_existing_orientation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        \App\Models\Orientation::create(['name' => 'Conseiller juridique']);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Un Conseiller',
            'email' => 'conseiller@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller juridique',
        ]);

        $response->assertSessionHasErrors('role_title');
        $this->assertDatabaseMissing('users', ['email' => 'conseiller@commune.mr']);
    }

    public function test_updating_an_account_to_a_colliding_routing_key_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'conseiller', 'name' => 'Premier', 'role_title' => 'Conseiller A', 'service' => 'Conseiller A']);
        $target = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'conseiller', 'name' => 'Second', 'role_title' => 'Conseiller B', 'service' => 'Conseiller B']);

        $response = $this->actingAs($admin)->put("/utilisateurs/{$target->id}", [
            'name' => 'Second',
            'email' => $target->email,
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller A',
        ]);

        $response->assertSessionHasErrors('role_title');
        $this->assertSame('Conseiller B', $target->fresh()->service);
    }

    public function test_updating_an_account_without_changing_its_own_routing_key_is_allowed(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Un Adjoint', 'ordre' => 1, 'service' => '1er Adjoint au Maire']);

        $response = $this->actingAs($admin)->put("/utilisateurs/{$target->id}", [
            'name' => 'Un Adjoint',
            'email' => $target->email,
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 1,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_cannot_create_a_chef_de_service_without_choosing_its_service(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Un Chef',
            'email' => 'chef@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'chef_service',
        ]);

        $response->assertSessionHasErrors('division_of');
        $this->assertDatabaseMissing('users', ['email' => 'chef@commune.mr']);
    }

    public function test_users_index_offers_the_chef_de_service_and_conseiller_roles_but_not_division(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/utilisateurs');

        $response->assertOk();
        $response->assertSee('data-kind="chef_service"', false);
        $response->assertSee('data-kind="conseiller"', false);
        $response->assertDontSee('data-kind="division"', false);
    }

    public function test_admin_can_create_a_chef_de_service_account_under_a_service(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        \App\Models\Orientation::create(['name' => 'Informatique']);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Chef Informatique',
            'email' => 'chef-informatique@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'chef_service',
            'division_of' => 'Informatique',
        ]);

        $response->assertRedirect(route('users.index'));

        $newUser = User::where('email', 'chef-informatique@commune.mr')->firstOrFail();
        $this->assertSame('Chef de Service — Informatique', $newUser->service);
        $this->assertSame('chef_service', $newUser->specialServiceKind());
        $this->assertSame('Informatique', $newUser->division_of);
    }

    public function test_cannot_create_a_chef_de_service_account_without_choosing_its_service(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Chef Informatique',
            'email' => 'chef-informatique@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'chef_service',
        ]);

        $response->assertSessionHasErrors('division_of');
        $this->assertDatabaseMissing('users', ['email' => 'chef-informatique@commune.mr']);
    }

    public function test_users_index_offers_the_chef_de_service_role_in_the_form(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/utilisateurs');

        $response->assertOk();
        $response->assertSee('Chef de Service');
    }

    public function test_admin_can_create_a_restricted_admin_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Accueil Bis',
            'email' => 'accueil-bis@commune.mr',
            'tel' => '22334455',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'admin',
            // Aucune case de permission cochée : doit rester restreint, pas admin plein.
        ])->assertRedirect(route('users.index'));

        $newAdmin = User::where('email', 'accueil-bis@commune.mr')->firstOrFail();
        $this->assertTrue($newAdmin->isAdmin());
        $this->assertFalse($newAdmin->isUnrestrictedAdmin());
        $this->assertNull($newAdmin->service);
    }

    public function test_cannot_create_a_user_with_a_duplicate_email(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        User::factory()->create(['email' => 'existant@commune.mr']);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Doublon Test',
            'email' => 'existant@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'existant@commune.mr')->count());
    }

    public function test_create_user_requires_matching_password_confirmation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Test User',
            'email' => 'test-user@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'autre-chose',
            'role' => 'user',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'test-user@commune.mr']);
    }

    public function test_non_admin_cannot_create_a_user(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/utilisateurs', [
            'name' => 'Test User',
            'email' => 'test-user@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'test-user@commune.mr']);
    }

    public function test_users_index_search_filters_by_name_or_email(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        User::factory()->create(['name' => 'Ahmed Ould Sidi', 'email' => 'ahmed@commune.mr']);
        User::factory()->create(['name' => 'Fatimetou Mint', 'email' => 'fatimetou@commune.mr']);

        $response = $this->actingAs($admin)->get('/utilisateurs?search=Ahmed');

        $response->assertOk();
        $response->assertSee('Ahmed Ould Sidi');
        $response->assertDontSee('Fatimetou Mint');
    }

    public function test_admin_can_update_a_user_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User, 'name' => 'Jean Dupont']);

        $this->actingAs($admin)->put("/utilisateurs/{$target->id}", [
            'name' => 'Jean Dupont',
            'email' => $target->email,
            'role' => 'fatou',
        ])->assertRedirect(route('users.index'));

        $target->refresh();
        $this->assertTrue($target->isFatou());
        // Le service est vidé pour les rôles fatou/maire/admin (pas pertinent pour eux).
        $this->assertNull($target->service);
    }

    public function test_a_plain_user_account_without_a_service_also_requires_a_phone_number(): void
    {
        // Un compte "user" sans service a lui aussi accès au Dépôt des
        // Demandes (Accueil) — voir User::canAccessDepot() — donc le même
        // besoin d'être identifiable par téléphone qu'un compte Admin.
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Sans Service',
            'email' => 'sans-service@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
        ]);

        $response->assertSessionHasErrors('tel');
        $this->assertDatabaseMissing('users', ['email' => 'sans-service@commune.mr']);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Sans Service',
            'email' => 'sans-service@commune.mr',
            'tel' => '22334455',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
        ]);

        $response->assertSessionDoesntHaveErrors('tel');
        $newUser = User::where('email', 'sans-service@commune.mr')->firstOrFail();
        $this->assertSame('22334455', $newUser->tel);
        $this->assertTrue($newUser->canAccessDepot());
    }

    public function test_a_plain_user_account_with_a_service_does_not_require_a_phone_number(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Avec Service',
            'email' => 'avec-service@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'service' => 'Etat Civil',
        ]);

        $response->assertSessionDoesntHaveErrors('tel');
        $this->assertDatabaseHas('users', ['email' => 'avec-service@commune.mr']);
    }

    public function test_cannot_demote_the_last_remaining_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Jean Dupont']);

        $response = $this->actingAs($admin)->put("/utilisateurs/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
            'service' => 'Etat Civil',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->delete("/utilisateurs/{$admin->id}")
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_another_admin_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->delete("/utilisateurs/{$otherAdmin->id}")
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_admin_can_delete_a_regular_user(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($admin)->delete("/utilisateurs/{$target->id}")
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_can_reset_a_user_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User, 'password' => bcrypt('old-password')]);

        $this->actingAs($admin)->put("/utilisateurs/{$target->id}/mot-de-passe", [
            'password' => 'nouveau-mdp-123',
            'password_confirmation' => 'nouveau-mdp-123',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nouveau-mdp-123', $target->fresh()->password));
    }

    public function test_reset_password_requires_confirmation_match(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::User, 'password' => bcrypt('old-password')]);

        $this->actingAs($admin)->put("/utilisateurs/{$target->id}/mot-de-passe", [
            'password' => 'nouveau-mdp-123',
            'password_confirmation' => 'autre-chose',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('old-password', $target->fresh()->password));
    }

    public function test_non_admin_cannot_reset_a_user_password(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $target = User::factory()->create(['role' => UserRole::User, 'password' => bcrypt('old-password')]);

        $this->actingAs($user)->put("/utilisateurs/{$target->id}/mot-de-passe", [
            'password' => 'nouveau-mdp-123',
            'password_confirmation' => 'nouveau-mdp-123',
        ])->assertForbidden();
    }

    public function test_creating_a_user_is_logged_in_the_audit_log(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Principal']);

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Fatimetou Mint Ahmed',
            'email' => 'fatimetou-audit@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'service' => 'Etat Civil',
        ]);

        $newUser = \App\Models\User::where('email', 'fatimetou-audit@commune.mr')->firstOrFail();
        $this->assertDatabaseHas('user_audit_logs', [
            'actor_name' => 'Admin Principal',
            'target_user_id' => $newUser->id,
            'target_name' => 'Fatimetou Mint Ahmed',
            'action' => 'created',
        ]);
    }

    public function test_updating_a_user_is_logged_in_the_audit_log(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Principal']);
        $target = User::factory()->create(['role' => UserRole::User, 'name' => 'Jean Dupont']);

        $this->actingAs($admin)->put("/utilisateurs/{$target->id}", [
            'name' => 'Jean Dupont',
            'email' => $target->email,
            'role' => 'fatou',
        ]);

        $this->assertDatabaseHas('user_audit_logs', [
            'actor_name' => 'Admin Principal',
            'target_user_id' => $target->id,
            'target_name' => 'Jean Dupont',
            'action' => 'updated',
        ]);
    }

    public function test_resetting_a_password_is_logged_in_the_audit_log(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Principal']);
        $target = User::factory()->create(['role' => UserRole::User, 'name' => 'Jean Dupont']);

        $this->actingAs($admin)->put("/utilisateurs/{$target->id}/mot-de-passe", [
            'password' => 'nouveau-mdp-123',
            'password_confirmation' => 'nouveau-mdp-123',
        ]);

        $this->assertDatabaseHas('user_audit_logs', [
            'actor_name' => 'Admin Principal',
            'target_user_id' => $target->id,
            'target_name' => 'Jean Dupont',
            'action' => 'password_reset',
        ]);
    }

    public function test_deleting_a_user_is_logged_and_survives_the_deletion(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Principal']);
        $target = User::factory()->create(['role' => UserRole::User, 'name' => 'Jean Dupont']);
        $targetId = $target->id;

        $this->actingAs($admin)->delete("/utilisateurs/{$target->id}");

        $this->assertDatabaseMissing('users', ['id' => $targetId]);
        $this->assertDatabaseHas('user_audit_logs', [
            'actor_name' => 'Admin Principal',
            'target_user_id' => $targetId,
            'target_name' => 'Jean Dupont',
            'action' => 'deleted',
        ]);

        // Le journal doit rester lisible malgre la suppression du compte cible.
        $response = $this->actingAs($admin)->get('/utilisateurs/journal');
        $response->assertOk();
        $response->assertSee('Jean Dupont');
    }

    public function test_non_admin_cannot_view_the_audit_log(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->get('/utilisateurs/journal')->assertForbidden();
    }

    public function test_audit_log_search_filters_by_target_name(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Principal']);
        $targetA = User::factory()->create(['role' => UserRole::User, 'name' => 'Jean Dupont']);
        $targetB = User::factory()->create(['role' => UserRole::User, 'name' => 'Autre Personne']);

        $this->actingAs($admin)->put("/utilisateurs/{$targetA->id}/mot-de-passe", [
            'password' => 'nouveau-mdp-123',
            'password_confirmation' => 'nouveau-mdp-123',
        ]);
        $this->actingAs($admin)->put("/utilisateurs/{$targetB->id}/mot-de-passe", [
            'password' => 'nouveau-mdp-123',
            'password_confirmation' => 'nouveau-mdp-123',
        ]);

        $response = $this->actingAs($admin)->get('/utilisateurs/journal?search=Jean');

        $response->assertOk();
        $response->assertSee('Jean Dupont');
        $response->assertDontSee('Autre Personne');
    }

    public function test_cabinet_can_create_a_maire_adjoint_and_a_conseiller(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        \App\Models\Orientation::create(['name' => 'Etat Civil']);

        $this->actingAs($cabinet)->post('/utilisateurs', [
            'name' => 'Nouvel Adjoint',
            'email' => 'adjoint@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 1,
        ])->assertRedirect(route('users.index'));

        $this->actingAs($cabinet)->post('/utilisateurs', [
            'name' => 'Nouveau Conseiller',
            'email' => 'conseiller@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller juridique',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'adjoint@commune.mr', 'role_kind' => 'maire_adjoint']);
        $this->assertDatabaseHas('users', ['email' => 'conseiller@commune.mr', 'role_kind' => 'conseiller']);
    }

    public function test_cabinet_cannot_create_an_admin_a_cabinet_or_a_plain_service_account(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        foreach ([
            ['role' => 'admin', 'tel' => '22334455'],
            ['role' => 'fatou'],
            ['role' => 'user', 'service' => 'Etat Civil'],
        ] as $i => $extra) {
            $this->actingAs($cabinet)->post('/utilisateurs', array_merge([
                'name' => 'Compte Interdit',
                'email' => "interdit{$i}@commune.mr",
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
            ], $extra))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['name' => 'Compte Interdit']);
    }

    public function test_cabinet_only_sees_and_manages_special_accounts(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Adjoint Visible', 'service' => 'Adjoint Visible']);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Cache']);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'name' => 'Agent Cache', 'service' => 'Etat Civil']);

        $response = $this->actingAs($cabinet)->get('/utilisateurs');
        $response->assertOk();
        $response->assertSee('Adjoint Visible');
        $response->assertDontSee('Admin Cache');
        $response->assertDontSee('Agent Cache');

        // Comptes hors de son périmètre : ni modification, ni mot de passe, ni suppression.
        $this->actingAs($cabinet)->put("/utilisateurs/{$serviceUser->id}", [
            'name' => 'Agent Cache', 'email' => $serviceUser->email, 'role' => 'user', 'role_kind' => 'maire_adjoint',
        ])->assertForbidden();
        $this->actingAs($cabinet)->put("/utilisateurs/{$admin->id}/mot-de-passe", [
            'password' => 'nouveaumotdepasse', 'password_confirmation' => 'nouveaumotdepasse',
        ])->assertForbidden();
        $this->actingAs($cabinet)->delete("/utilisateurs/{$serviceUser->id}")->assertForbidden();

        // Ses propres comptes : oui.
        $this->actingAs($cabinet)->delete("/utilisateurs/{$adjoint->id}")->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $adjoint->id]);
    }

    public function test_an_admin_with_cabinet_access_but_no_user_management_can_manage_destinataires(): void
    {
        $cabinetAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'can_manage_users' => false,
            'can_access_cabinet' => true,
        ]);

        $this->actingAs($cabinetAdmin)->post('/utilisateurs', [
            'name' => 'Adjoint Cree',
            'email' => 'adjoint-cree@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'adjoint-cree@commune.mr']);

        $this->actingAs($cabinetAdmin)->post('/utilisateurs', [
            'name' => 'Admin Interdit',
            'email' => 'admin-interdit@commune.mr',
            'tel' => '22334455',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'admin',
        ])->assertForbidden();
    }

    public function test_a_service_cannot_have_two_chefs_de_service(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        \App\Models\Orientation::create(['name' => 'Informatique']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Informatique', 'name' => 'Premier Chef', 'service' => 'Premier Chef']);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Second Chef',
            'email' => 'second-chef@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'chef_service',
            'division_of' => 'Informatique',
        ]);

        $response->assertSessionHasErrors('division_of');
        $this->assertDatabaseMissing('users', ['email' => 'second-chef@commune.mr']);
    }

    public function test_a_chef_de_service_can_still_be_edited_without_conflicting_with_himself(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        \App\Models\Orientation::create(['name' => 'Informatique']);
        $chef = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Informatique', 'name' => 'Le Chef', 'service' => 'Le Chef']);

        $this->actingAs($admin)->put("/utilisateurs/{$chef->id}", [
            'name' => 'Le Chef',
            'email' => $chef->email,
            'role' => 'user',
            'role_kind' => 'chef_service',
            'division_of' => 'Informatique',
        ])->assertSessionDoesntHaveErrors()->assertRedirect(route('users.index'));
    }

    public function test_a_division_account_can_no_longer_be_created_by_the_cabinet_or_an_admin(): void
    {
        \App\Models\Orientation::create(['name' => 'Etat Civil']);

        foreach ([UserRole::Fatou, UserRole::Admin] as $i => $role) {
            $actor = User::factory()->create(['role' => $role]);

            // Refusé (403 pour le Cabinet, erreur de validation pour l'admin) :
            // dans les deux cas, aucun compte n'est créé.
            $this->actingAs($actor)->post('/utilisateurs', [
                'name' => 'Titulaire Division',
                'email' => "division{$i}@commune.mr",
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
                'role' => 'user',
                'role_kind' => 'division',
                'division_of' => 'Etat Civil',
                'role_title' => 'Guichet Unique',
            ]);

            $this->assertDatabaseMissing('users', ['email' => "division{$i}@commune.mr"]);
        }
    }

    public function test_an_account_cannot_be_turned_into_a_division(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        \App\Models\Orientation::create(['name' => 'Etat Civil']);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Un Adjoint', 'service' => 'Un Adjoint']);

        $this->actingAs($admin)->put("/utilisateurs/{$adjoint->id}", [
            'name' => 'Un Adjoint',
            'email' => $adjoint->email,
            'role' => 'user',
            'role_kind' => 'division',
            'division_of' => 'Etat Civil',
            'role_title' => 'Guichet Unique',
        ])->assertSessionHasErrors('role_kind');

        $this->assertSame('maire_adjoint', $adjoint->fresh()->role_kind);
    }

    public function test_two_maire_adjoints_cannot_share_the_same_rank(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Premier Adjoint', 'service' => 'Premier Adjoint', 'ordre' => 1]);

        $response = $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Autre Adjoint',
            'email' => 'autre-adjoint@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 1,
        ]);

        $response->assertSessionHasErrors('ordre');
        $this->assertDatabaseMissing('users', ['email' => 'autre-adjoint@commune.mr']);

        // Un autre rang, ou un Conseiller au même rang : accepté (rangs propres à chaque catégorie).
        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Autre Adjoint',
            'email' => 'autre-adjoint@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'maire_adjoint',
            'ordre' => 2,
        ])->assertSessionDoesntHaveErrors();

        $this->actingAs($admin)->post('/utilisateurs', [
            'name' => 'Un Conseiller',
            'email' => 'conseiller-rang1@commune.mr',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'role' => 'user',
            'role_kind' => 'conseiller',
            'role_title' => 'Conseiller juridique',
            'ordre' => 1,
        ])->assertSessionDoesntHaveErrors();
    }

    public function test_cabinet_cannot_promote_a_special_account_to_admin(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Un Adjoint', 'service' => 'Un Adjoint']);

        $this->actingAs($cabinet)->put("/utilisateurs/{$adjoint->id}", [
            'name' => 'Un Adjoint', 'email' => $adjoint->email, 'tel' => '22334455', 'role' => 'admin',
        ])->assertForbidden();

        $this->assertFalse($adjoint->fresh()->isAdmin());
    }
}
