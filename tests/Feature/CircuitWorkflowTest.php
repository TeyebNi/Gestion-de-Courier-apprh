<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DemandeHistorique;
use App\Models\Orientation;
use App\Models\Tabdepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircuitWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeDepot(): Tabdepot
    {
        return Tabdepot::create([
            'nom' => 'Citoyen Test',
            'tel' => '22222222',
            'daterecp' => now()->format('Y-m-d'),
        ]);
    }

    public function test_new_depot_starts_at_accueil(): void
    {
        $depot = $this->makeDepot();

        $this->assertSame('accueil', $depot->fresh()->statut_circuit);
    }

    public function test_historique_view_shows_cabinet_instead_of_the_internal_fatou_label(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();

        $this->actingAs($accueil)->post("/circuit/{$depot->id}/envoyer-fatou");

        $response = $this->actingAs($accueil)->get("/circuit/{$depot->id}/historique");

        $response->assertOk();
        $response->assertSee('Cabinet');
        $response->assertDontSee('Fatou');
    }

    public function test_historique_view_shows_full_demande_details(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = Tabdepot::create([
            'origine' => 'interne',
            'origine_detail' => 'Etat Civil',
            'daterecp' => now()->format('Y-m-d'),
            'objet' => 'Raccordement eau',
            'reference' => 'MI/2026/245',
            'service_assigne' => 'Etat Civil',
        ]);

        $response = $this->actingAs($accueil)->get("/circuit/{$depot->id}/historique");

        $response->assertOk();
        $response->assertSee('Raccordement eau');
        $response->assertSee('MI/2026/245');
        $response->assertSee('Etat Civil');
    }

    public function test_fatou_index_shows_institution_name_objet_and_a_localized_date(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Tabdepot::create([
            'origine' => 'externe',
            'origine_detail' => "Ministère de l'Intérieur",
            'objet' => 'Demande de raccordement eau',
            'daterecp' => '2026-08-30',
            'statut_circuit' => 'fatou',
        ]);

        $response = $this->actingAs($fatou)->get('/circuit/fatou');

        $response->assertOk();
        $response->assertSee("Ministère de l&#039;Intérieur", false);
        $response->assertSee('Demande de raccordement eau');
        $response->assertSee('30/08/2026');
        $response->assertDontSee('2026-08-30');
    }

    public function test_service_index_shows_institution_name_objet_and_a_localized_date_and_time(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $pending = Tabdepot::create([
            'origine' => 'externe',
            'origine_detail' => "Ministère de l'Intérieur",
            'objet' => 'Demande de raccordement eau',
            'daterecp' => '2026-08-01',
            'statut_circuit' => 'service',
            'service_assigne' => 'Etat Civil',
        ]);
        $pending->timestamps = false;
        $pending->updated_at = '2026-08-30 14:05:00';
        $pending->save();

        $treated = Tabdepot::create([
            'origine' => 'externe',
            'origine_detail' => 'Ministère des Finances',
            'objet' => 'Demande de subvention',
            'daterecp' => '2026-08-01',
            'statut_circuit' => 'cloture',
            'service_assigne' => 'Etat Civil',
        ]);
        $treated->timestamps = false;
        $treated->updated_at = '2026-08-15 09:30:00';
        $treated->save();

        $response = $this->actingAs($serviceUser)->get('/circuit/service');

        // La colonne Date affiche désormais quand l'action a eu lieu (affectation/
        // clôture, avec l'heure), pas la date de réception d'origine.
        $response->assertOk();
        $response->assertSee("Ministère de l&#039;Intérieur", false);
        $response->assertSee('Demande de raccordement eau');
        $response->assertSee('30/08/2026 14:05');
        $response->assertSee('Ministère des Finances');
        $response->assertSee('Demande de subvention');
        $response->assertSee('15/08/2026 09:30');
        $response->assertDontSee('2026-08-30');
        $response->assertDontSee('2026-08-15');
    }

    public function test_accueil_never_sees_the_maires_annotations(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        \App\Models\Orientation::create(['name' => 'Service Technique']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Technique', 'service' => 'Chef de Service — Service Technique']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'interne']);

        // Un « — » dans le texte ne doit rien laisser fuiter de l'historique.
        $annotation = 'Refuser — dossier incomplet, voir avec le SG';
        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => $annotation,
            'destination_category' => 'service',
            'destination_value' => 'Service Technique',
        ]);

        // Suivi : où se trouve le courrier, mais pas les annotations.
        $this->actingAs($accueil)->get('/circuit/suivi')->assertOk()
            ->assertSee('Chez le Chef de Service — Service Technique')
            ->assertDontSee('Annotations du Maire')
            ->assertDontSee('dossier incomplet');

        // Export Excel : pas de colonne Annotations.
        $csv = $this->actingAs($accueil)->get('/circuit/suivi/export')->streamedContent();
        $this->assertStringNotContainsString('Annotations du Maire', $csv);
        $this->assertStringNotContainsString('dossier incomplet', $csv);

        // Historique : la destination reste visible, pas le texte du Maire.
        $this->actingAs($accueil)->get("/circuit/{$depot->id}/historique")->assertOk()
            ->assertSee('Envoyée vers : Chef de Service — Service Technique')
            ->assertDontSee('dossier incomplet');
    }

    public function test_cabinet_admin_and_the_recipient_still_see_the_annotations(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $agent = User::factory()->create(['role' => UserRole::User, 'service' => 'Service Technique']);
        $depot = $this->makeDepot();
        $depot->update([
            'statut_circuit' => 'service',
            'destination_type' => 'service',
            'service_assigne' => 'Service Technique',
            'remarque_maire' => 'Dossier prioritaire, à traiter rapidement.',
        ]);

        $this->actingAs($admin)->get('/circuit/suivi')->assertSee('Dossier prioritaire, à traiter rapidement.');
        $this->actingAs($agent)->get("/circuit/{$depot->id}/historique")->assertSee('Dossier prioritaire, à traiter rapidement.');
        $this->actingAs($agent)->get('/circuit/service')->assertSee('Dossier prioritaire, à traiter rapidement.');
    }

    public function test_fatou_form_preselects_service_for_an_internal_demande(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Informatique']);
        Orientation::create(['name' => 'Etat Civil']);
        Tabdepot::create([
            'nom' => 'Agent Test',
            'tel' => '22222222',
            'daterecp' => now()->format('Y-m-d'),
            'origine' => 'interne',
            'origine_detail' => 'Informatique',
            'statut_circuit' => 'fatou',
        ]);

        $response = $this->actingAs($fatou)->get('/circuit/fatou');

        // Le sous-menu "Quel service ?" est peuplé côté client (JS) à partir
        // de la liste des services : seul l'attribut qui pilote cette
        // pré-sélection est vérifiable côté serveur.
        $response->assertOk();
        $response->assertSee('data-preselected="Informatique"', false);
        $response->assertSee('<option value="service" selected>Service</option>', false);
    }

    public function test_historique_transferts_are_paginated_by_ten(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();

        foreach (range(1, 15) as $i) {
            DemandeHistorique::create([
                'tabdepot_id' => $depot->id,
                'vers_statut' => 'fatou',
                'commentaire' => "Entrée numéro {$i}",
            ]);
        }

        $response = $this->actingAs($accueil)->get("/circuit/{$depot->id}/historique");

        $response->assertOk();
        $response->assertViewHas('historiques', function ($historiques) {
            return $historiques->count() === 10 && $historiques->total() === 15;
        });
    }

    public function test_full_circuit_accueil_to_fatou_to_service(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Etat Civil']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Etat Civil', 'service' => 'Chef de Service — Etat Civil']);

        $depot = $this->makeDepot();

        // Accueil -> Cabinet de Maire
        $this->actingAs($accueil)
            ->post("/circuit/{$depot->id}/envoyer-fatou")
            ->assertRedirect();
        $this->assertSame('fatou', $depot->fresh()->statut_circuit);

        // Le Cabinet saisit les annotations du Maire (recueillies à la main)
        // et transmet directement au service concerné, en une seule étape.
        $this->actingAs($fatou)
            ->post("/circuit/{$depot->id}/decider", [
                'remarque_maire' => 'Vu par le Maire, à traiter en urgence.',
                'destination_category' => 'service',
                'destination_value' => 'Etat Civil',
            ])
            ->assertRedirect();

        $depot->refresh();
        $this->assertSame('service', $depot->statut_circuit);
        $this->assertSame('Vu par le Maire, à traiter en urgence.', $depot->remarque_maire);
        $this->assertSame('Etat Civil', $depot->service_assigne);

        // Le service clôture la demande : fin du circuit.
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $this->actingAs($serviceUser)
            ->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'traiter'])
            ->assertRedirect();

        $depot->refresh();
        $this->assertSame('cloture', $depot->statut_circuit);
        $this->assertSame('traiter', $depot->resolution_service);

        // Every transition must be logged in the history trail.
        $this->assertGreaterThanOrEqual(3, $depot->historiques()->count());
    }

    public function test_decide_notifies_the_assigned_service(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Etat Civil']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Etat Civil', 'service' => 'Chef de Service — Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Etat Civil',
        ]);

        $this->assertDatabaseHas('service_notifications', [
            'service' => 'Etat Civil',
            'iddmd' => $depot->id,
            'is_read' => false,
        ]);
    }

    public function test_decide_without_a_service_classes_the_demande_directly(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'Ne concerne aucun service, classée.',
        ])->assertRedirect();

        $depot->refresh();
        $this->assertSame('cloture', $depot->statut_circuit);
        $this->assertNull($depot->service_assigne);
        $this->assertDatabaseMissing('service_notifications', ['iddmd' => $depot->id]);

        // Même résolution que "Classer" côté service, pour un statut affiché
        // correct ("Classée") plutôt que le texte générique par défaut.
        $this->assertSame('classer', $depot->resolution_service);
        $this->assertSame('Clôturée (Classée)', $depot->statutLabel());
    }

    public function test_cabinet_can_transmit_a_courrier_to_an_external_authority(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'externe']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'À transmettre au Wali.',
            'destination_category' => 'externe',
            'destination_value' => 'Wali (Gouverneur)',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $depot->refresh();
        $this->assertSame('cloture', $depot->statut_circuit);
        $this->assertSame('externe', $depot->destination_type);
        $this->assertSame('transmettre', $depot->resolution_service);
        $this->assertSame("Clôturée (Transmise) — à l'Autorité externe : Wali (Gouverneur)", $depot->statutLabel());
        $this->assertDatabaseMissing('service_notifications', ['iddmd' => $depot->id]);
        $this->assertSame([$depot->id], Tabdepot::filterByStatut('externe')->pluck('id')->all());
        $this->assertSame([], Tabdepot::filterByStatut('service')->pluck('id')->all());
    }

    public function test_an_external_courrier_cannot_be_routed_to_a_service_adjoint_or_conseiller(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'externe']);

        $this->actingAs($fatou)->get('/circuit/fatou')
            ->assertSee('Autorité externe')
            ->assertDontSee('<option value="maire_adjoint">', false)
            ->assertDontSee('<option value="conseiller">', false);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Etat Civil',
        ])->assertSessionHasErrors('destination_value');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
        $this->assertDatabaseMissing('service_notifications', ['iddmd' => $depot->id]);
    }

    public function test_an_internal_courrier_can_be_sent_to_an_other_named_recipient(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'interne']);

        // Un courrier interne ne propose pas l'autorité externe, et le serveur la refuse.
        $this->actingAs($fatou)->get('/circuit/fatou')
            ->assertSee('Autre (préciser le nom)')
            ->assertDontSee('<option value="externe">', false);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'externe',
            'destination_value' => 'Wali (Gouverneur)',
        ])->assertSessionHasErrors('destination_value');
        $this->assertSame('fatou', $depot->fresh()->statut_circuit);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'Au SG.',
            'destination_category' => 'autre',
            'destination_value' => 'Secrétaire Général',
        ])->assertSessionHasNoErrors();

        $depot->refresh();
        $this->assertSame('cloture', $depot->statut_circuit);
        $this->assertSame('autre', $depot->destination_type);
        $this->assertSame('Clôturée (Transmise) — à : Secrétaire Général', $depot->statutLabel());
        $this->assertSame([$depot->id], Tabdepot::filterByStatut('externe')->pluck('id')->all());
    }

    public function test_other_recipient_is_not_offered_for_an_external_courrier(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'externe']);

        $this->actingAs($fatou)->get('/circuit/fatou')->assertDontSee('Autre (préciser le nom)');

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'autre',
            'destination_value' => 'Quelqu\'un',
        ])->assertSessionHasErrors('destination_value');
    }

    public function test_external_authority_requires_a_name(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'externe']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'externe',
            'destination_value' => '   ',
        ])->assertSessionHasErrors('destination_value');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
    }

    public function test_cabinet_can_print_the_depot_receipt_to_carry_to_the_maire(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->get("/depot/print_re%C3%A7u/{$depot->id}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_closing_a_demande_shows_the_resolution_wherever_the_status_is_displayed(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil', 'remarque_maire' => 'RAS']);

        $this->actingAs($serviceUser)->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'convoquer']);

        // Cabinet de Maire : le tableau "déjà annotées" doit refléter la vraie résolution.
        $cabinetResponse = $this->actingAs($fatou)->get('/circuit/fatou');
        $cabinetResponse->assertSee('Clôturée (Convoquée)');

        // Accueil : Suivi doit refléter la même chose, pas un générique "traitée par le service".
        $suiviResponse = $this->actingAs($accueil)->get('/circuit/suivi');
        $suiviResponse->assertSee('Clôturée (Convoquée)');
    }

    public function test_cabinet_can_route_a_demande_to_a_specific_maire_adjoint(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Ould Mohamed Lagdhaf', 'service' => 'Ould Mohamed Lagdhaf']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'maire_adjoint',
            'destination_value' => 'Ould Mohamed Lagdhaf',
        ])->assertRedirect();

        $depot->refresh();
        $this->assertSame('service', $depot->statut_circuit);
        $this->assertSame('Ould Mohamed Lagdhaf', $depot->service_assigne);
        $this->assertSame('maire_adjoint', $depot->destination_type);
    }

    public function test_choosing_service_as_the_category_requires_picking_an_actual_service(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => '',
        ])->assertSessionHasErrors('destination_value');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
    }

    public function test_choosing_maire_adjoint_requires_picking_a_real_account(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'maire_adjoint',
            'destination_value' => 'Personne Inventée',
        ])->assertSessionHasErrors('destination_value');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
    }

    public function test_a_maire_adjoint_account_sees_and_closes_its_own_demandes_like_a_service(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $adjointUser = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Ould Mohamed Lagdhaf', 'service' => 'Ould Mohamed Lagdhaf']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'maire_adjoint',
            'destination_value' => 'Ould Mohamed Lagdhaf',
        ]);

        $response = $this->actingAs($adjointUser)->get('/circuit/service');
        $response->assertOk();
        $response->assertViewHas('demandes', fn ($demandes) => $demandes->contains('id', $depot->id));

        $this->actingAs($adjointUser)->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'traiter'])
            ->assertRedirect();

        $this->assertSame('cloture', $depot->fresh()->statut_circuit);
    }

    public function test_a_demande_routed_to_one_maire_adjoint_is_not_visible_to_another(): void
    {
        // Chaque Adjoint au Maire a sa propre file individuelle, comme un
        // service — contrairement à Cabinet, qui lui reste une file commune.
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $adjoint1 = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Ould Mohamed Lagdhaf', 'service' => 'Ould Mohamed Lagdhaf']);
        $adjoint2 = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Saleh', 'service' => 'Saleh']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'maire_adjoint',
            'destination_value' => 'Ould Mohamed Lagdhaf',
        ]);

        $this->actingAs($adjoint1)->get('/circuit/service')
            ->assertViewHas('demandes', fn ($demandes) => $demandes->contains('id', $depot->id));

        $this->actingAs($adjoint2)->get('/circuit/service')
            ->assertViewHas('demandes', fn ($demandes) => ! $demandes->contains('id', $depot->id));
    }

    public function test_status_shows_the_maire_adjoints_rank_not_their_name(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Ould Mohamed Lagdhaf', 'service' => 'Ould Mohamed Lagdhaf', 'ordre' => 2]);
        $depot = $this->makeDepot();
        $depot->update([
            'statut_circuit' => 'service',
            'service_assigne' => 'Ould Mohamed Lagdhaf',
            'destination_type' => 'maire_adjoint',
        ]);

        $this->assertSame('Chez le 2e Adjoint au Maire', $depot->statutLabel());

        $this->actingAs($accueil)->get('/circuit/suivi')
            ->assertSee('Chez le 2e Adjoint au Maire')
            ->assertDontSee('Ould Mohamed Lagdhaf');
    }

    public function test_status_of_an_unranked_maire_adjoint_is_generic(): void
    {
        $depot = $this->makeDepot();
        $depot->update([
            'statut_circuit' => 'service',
            'service_assigne' => 'Sans Rang',
            'destination_type' => 'maire_adjoint',
        ]);

        $this->assertSame("Chez l'Adjoint au Maire", $depot->statutLabel());
    }

    public function test_cabinet_can_route_a_demande_to_a_specific_conseiller(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        // Le routage se fait sur le titre du poste ("service"/"role_title"),
        // et seul ce titre est affiché, jamais le nom de la personne.
        User::factory()->create([
            'role' => UserRole::User,
            'role_kind' => 'conseiller',
            'name' => 'Ahmednah O/ Amoine',
            'role_title' => "Conseiller chargé de l'informatique",
            'service' => "Conseiller chargé de l'informatique",
        ]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'conseiller',
            'destination_value' => "Conseiller chargé de l'informatique",
        ])->assertRedirect();

        $depot->refresh();
        $this->assertSame('service', $depot->statut_circuit);
        $this->assertSame("Conseiller chargé de l'informatique", $depot->service_assigne);
        $this->assertSame('conseiller', $depot->destination_type);
        $this->assertSame("Chez le Conseiller chargé de l'informatique", $depot->statutLabel());
    }

    public function test_cabinet_can_no_longer_route_a_demande_to_a_division(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Etat Civil']);
        User::factory()->create([
            'role' => UserRole::User,
            'role_kind' => 'division',
            'division_of' => 'Etat Civil',
            'name' => 'Zeineb Mint Sidi',
            'role_title' => 'Guichet Unique',
            'service' => 'Guichet Unique',
        ]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'division',
            'destination_value' => 'Guichet Unique',
        ])->assertSessionHasErrors('destination_category');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
        $this->actingAs($fatou)->get('/circuit/fatou')->assertDontSee('Zeineb Mint Sidi');
    }

    public function test_statut_label_omits_the_parent_service_when_the_chef_account_no_longer_exists(): void
    {
        $depot = Tabdepot::create([
            'daterecp' => now()->format('Y-m-d'),
            'statut_circuit' => 'service',
            'destination_type' => 'chef_service',
            'service_assigne' => 'Chef Supprimé',
        ]);

        $this->assertSame('Chez le Chef de Service', $depot->statutLabel());
    }

    public function test_a_courrier_sent_to_a_service_reaches_its_chef_de_service(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Service Informatique']);
        Orientation::create(['name' => 'Service Technique']);
        $chef = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Informatique', 'name' => 'Chef Informatique', 'service' => 'Chef Informatique']);
        $autreChef = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Technique', 'name' => 'Chef Technique', 'service' => 'Chef Technique']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'interne']);

        // Le Cabinet choisit seulement le service.
        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'À traiter',
            'destination_category' => 'service',
            'destination_value' => 'Service Informatique',
        ])->assertSessionHasNoErrors();

        $depot->refresh();
        $this->assertSame('Service Informatique', $depot->service_assigne);
        $this->assertSame('Chez le Chef de Service — Service Informatique', $depot->statutLabel());

        // Son Chef de Service le voit dans sa file, avec ses annotations et la notification…
        $this->actingAs($chef)->get('/circuit/service')
            ->assertViewHas('demandes', fn ($demandes) => $demandes->contains('id', $depot->id))
            ->assertSee('À traiter');
        $this->actingAs($chef)->get('/notifications')
            ->assertViewHas('notifications', fn ($n) => $n->contains('iddmd', $depot->id));
        $this->actingAs($chef)->get("/circuit/{$depot->id}/historique")->assertOk();

        // …et peut le clôturer.
        $this->actingAs($chef)->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'traiter'])->assertSessionHasNoErrors();
        $this->assertSame('cloture', $depot->fresh()->statut_circuit);
        $this->assertSame('Clôturée (Traitée) — par le Chef de Service — Service Informatique', $depot->fresh()->statutLabel());

        // Le Chef d'un autre service, non.
        $this->actingAs($autreChef)->get('/circuit/service')
            ->assertViewHas('demandesTraitees', fn ($demandes) => ! $demandes->contains('id', $depot->id));
        $this->actingAs($autreChef)->get("/circuit/{$depot->id}/historique")->assertForbidden();
    }

    public function test_a_recipient_can_send_a_misrouted_courrier_back_to_the_cabinet(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $chef = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Informatique', 'name' => 'Chef Informatique', 'service' => 'Chef de Service — Service Informatique']);
        $autre = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Technique', 'name' => 'Chef Technique', 'service' => 'Chef de Service — Service Technique']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Service Informatique', 'remarque_maire' => 'À traiter']);
        \App\Models\ServiceNotification::create(['service' => 'Service Informatique', 'iddmd' => $depot->id, 'message' => 'x']);

        // Pas son service : refusé. Motif obligatoire.
        $this->actingAs($autre)->post("/circuit/{$depot->id}/renvoyer-cabinet", ['motif' => 'x'])->assertForbidden();
        $this->actingAs($chef)->post("/circuit/{$depot->id}/renvoyer-cabinet", ['motif' => ''])->assertSessionHasErrors('motif');
        $this->assertSame('service', $depot->fresh()->statut_circuit);

        $this->actingAs($chef)->post("/circuit/{$depot->id}/renvoyer-cabinet", ['motif' => 'Concerne le Service Foncier'])->assertSessionHasNoErrors();

        $depot->refresh();
        $this->assertSame('fatou', $depot->statut_circuit);
        $this->assertNull($depot->service_assigne);
        $this->assertDatabaseHas('service_notifications', ['iddmd' => $depot->id, 'is_read' => true]);

        // Le Cabinet le retrouve dans sa file, avec le motif, et peut le réorienter.
        $this->actingAs($fatou)->get('/circuit/fatou')
            ->assertSee('Courrier renvoyé, à réorienter')
            ->assertSee('Concerne le Service Foncier');
        $this->actingAs($chef)->get('/circuit/service')
            ->assertViewHas('demandes', fn ($d) => ! $d->contains('id', $depot->id));
    }

    public function test_cannot_route_to_a_service_that_has_no_account_to_receive_it(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Service Foncier']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'interne']);

        $this->actingAs($fatou)->get('/circuit/fatou')
            ->assertViewHas('servicesSansDestinataire', fn ($s) => $s->contains('Service Foncier'));

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Service Foncier',
        ])->assertSessionHasErrors('destination_value');
        $this->assertSame('fatou', $depot->fresh()->statut_circuit);

        // Dès qu'un Chef de Service existe, c'est possible.
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Foncier', 'service' => 'Chef de Service — Service Foncier']);
        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Service Foncier',
        ])->assertSessionHasNoErrors();
        $this->assertSame('service', $depot->fresh()->statut_circuit);
    }

    public function test_excel_exports_neutralise_formulas_typed_in_fields(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['objet' => '=HYPERLINK("http://pirate","clic")', 'nom' => '@SUM(1+1)', 'statut_circuit' => 'fatou']);

        $csv = $this->actingAs($accueil)->get('/depot/export')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@SUM(1+1)", $csv);
        $this->assertStringNotContainsString(';=HYPERLINK', $csv);
        $this->assertStringNotContainsString(';"=HYPERLINK', $csv);
    }

    public function test_each_courrier_shows_how_long_it_has_been_waiting_at_its_step(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $recent = Tabdepot::create(['reference' => 'RECENT', 'daterecp' => '2026-11-30', 'statut_circuit' => 'fatou']);
        $surveiller = Tabdepot::create(['reference' => 'SURV', 'daterecp' => '2026-11-30', 'statut_circuit' => 'fatou']);
        $retard = Tabdepot::create(['reference' => 'RETARD', 'daterecp' => '2026-11-30', 'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Service X']);
        $clos = Tabdepot::create(['reference' => 'CLOS', 'daterecp' => '2026-11-30', 'statut_circuit' => 'cloture']);

        DemandeHistorique::create(['tabdepot_id' => $recent->id, 'vers_statut' => 'fatou']);
        $h = DemandeHistorique::create(['tabdepot_id' => $surveiller->id, 'vers_statut' => 'fatou']);
        \Illuminate\Support\Facades\DB::table('demande_historiques')->where('id', $h->id)->update(['created_at' => now()->subDays(8)]);
        $h = DemandeHistorique::create(['tabdepot_id' => $retard->id, 'vers_statut' => 'service']);
        \Illuminate\Support\Facades\DB::table('demande_historiques')->where('id', $h->id)->update(['created_at' => now()->subDays(20)]);

        $this->assertSame(0, $recent->fresh()->joursALEtape());
        $this->assertSame(8, $surveiller->fresh()->joursALEtape());
        $this->assertSame(20, $retard->fresh()->joursALEtape());
        $this->assertNull($clos->fresh()->joursALEtape());

        // Une simple note (même étape) ne remet pas le compteur à zéro.
        DemandeHistorique::create(['tabdepot_id' => $retard->id, 'de_statut' => 'service', 'vers_statut' => 'service', 'commentaire' => 'Code corrigé']);
        $this->assertSame(20, $retard->fresh()->joursALEtape());

        $html = $this->actingAs($accueil)->get('/circuit/suivi')->assertOk()->getContent();
        $this->assertStringContainsString("aujourd'hui", html_entity_decode($html, ENT_QUOTES));
        $this->assertStringContainsString('badge-warning" title="À cette étape depuis 8 jours', $html);
        $this->assertStringContainsString('badge-danger" title="À cette étape depuis 20 jours', $html);
    }

    public function test_the_notification_names_the_courrier_by_its_code(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Service Foncier']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Foncier', 'service' => 'Chef de Service — Service Foncier']);
        $depot = $this->makeDepot();
        $depot->update(['reference' => '042', 'statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Service Foncier',
        ]);

        $this->assertDatabaseHas('service_notifications', ['iddmd' => $depot->id, 'message' => 'Nouveau courrier vous a été orienté (Code : 042).']);
    }

    public function test_a_service_without_chef_de_service_is_shown_alone(): void
    {
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Service Foncier']);

        $this->assertSame('Chez le Service Foncier', $depot->statutLabel());
    }

    public function test_the_chef_de_service_category_is_no_longer_offered_for_routing(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Service Informatique']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Informatique', 'name' => 'Chef Informatique', 'service' => 'Chef Informatique']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'chef_service',
            'destination_value' => 'Chef Informatique',
        ])->assertSessionHasErrors('destination_category');
    }

    public function test_an_old_courrier_routed_directly_to_a_chef_de_service_keeps_its_label(): void
    {
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Informatique', 'name' => 'Chef Informatique', 'service' => 'Chef Informatique']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'destination_type' => 'chef_service', 'service_assigne' => 'Chef Informatique']);

        $this->assertSame('Chez le Chef de Service — Service Informatique', $depot->statutLabel());
    }

    public function test_fatou_index_orders_maire_adjoints_by_rank_and_shows_no_names(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Zaza', 'service' => 'Zaza', 'ordre' => 1]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Aya', 'service' => 'Aya', 'ordre' => 2]);
        // Sans ordre renseigné : relégué après ceux qui en ont un.
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'name' => 'Bba', 'service' => 'Bba']);

        $response = $this->actingAs($fatou)->get('/circuit/fatou');

        $response->assertOk();
        $response->assertViewHas('peopleByKind', function ($map) {
            return $map['maire_adjoint']->pluck('value')->toArray() === ['Zaza', 'Aya', 'Bba']
                && $map['maire_adjoint']->pluck('label')->toArray() === ['1er Adjoint au Maire', '2e Adjoint au Maire', 'Adjoint au Maire (rang non défini)'];
        });
    }

    public function test_fatou_index_orders_conseillers_alphabetically_by_title_without_names(): void
    {
        // Les Conseillers n'ont pas de rang (contrairement aux Adjoints au
        // Maire) : un éventuel "ordre" résiduel en base est ignoré.
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'conseiller', 'name' => 'Zaza', 'role_title' => 'Conseiller Z', 'service' => 'Conseiller Z', 'ordre' => 1]);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'conseiller', 'name' => 'Aya', 'role_title' => 'Conseiller A', 'service' => 'Conseiller A', 'ordre' => 2]);

        $response = $this->actingAs($fatou)->get('/circuit/fatou');

        $response->assertOk();
        $response->assertViewHas('peopleByKind', function ($map) {
            return $map['conseiller']->pluck('label')->toArray() === ['Conseiller A', 'Conseiller Z'];
        });
        $response->assertDontSee('Zaza');
    }

    public function test_fatou_form_has_no_extra_precisez_step_after_choosing_a_service(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Service Informatique']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Informatique', 'name' => 'Chef Informatique', 'service' => 'Chef Informatique']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'origine' => 'interne']);

        $response = $this->actingAs($fatou)->get('/circuit/fatou');

        $response->assertOk();
        $response->assertDontSee('Précisez');
        $response->assertDontSee('Chef Informatique');
    }

    public function test_an_unknown_destination_category_is_rejected(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'not_a_real_category',
        ])->assertSessionHasErrors('destination_category');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
    }

    public function test_service_close_buttons_directly_set_the_resolution(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $this->actingAs($serviceUser)->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'classer'])
            ->assertRedirect();

        $depot->refresh();
        $this->assertSame('cloture', $depot->statut_circuit);
        $this->assertSame('classer', $depot->resolution_service);
    }

    public function test_closing_a_demande_shows_a_success_message_matching_the_chosen_resolution(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $cases = [
            'traiter' => 'Le courrier a été marqué comme traité.',
            'classer' => 'Le courrier a été classé.',
            'convoquer' => 'Le demandeur a été convoqué pour ce courrier.',
        ];

        foreach ($cases as $resolution => $expectedMessage) {
            $depot = $this->makeDepot();
            $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

            $this->actingAs($serviceUser)
                ->post("/circuit/{$depot->id}/cloturer", ['resolution' => $resolution])
                ->assertSessionHas('success', $expectedMessage);
        }
    }

    public function test_closing_a_demande_marks_its_service_notification_as_read(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $notification = \App\Models\ServiceNotification::create([
            'service' => 'Etat Civil',
            'iddmd' => $depot->id,
            'message' => 'Nouvelle demande affectée à votre service.',
        ]);

        $this->actingAs($serviceUser)->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'traiter']);

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_fatou_index_shows_already_annotated_demandes(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        Orientation::create(['name' => 'Etat Civil']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Etat Civil', 'service' => 'Chef de Service — Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'Dossier vu, à traiter en priorité.',
            'destination_category' => 'service',
            'destination_value' => 'Etat Civil',
        ]);

        $response = $this->actingAs($fatou)->get('/circuit/fatou');

        $response->assertOk();
        $response->assertSee('Courriers déjà annotés');
        $response->assertSee('Dossier vu, à traiter en priorité.');
        $response->assertDontSee('Aucun courrier annoté pour le moment.');
    }

    public function test_decide_marks_the_demande_as_unseen_by_accueil(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", ['remarque_maire' => 'RAS']);

        $this->assertFalse($depot->fresh()->vue_accueil);
    }

    public function test_visiting_suivi_marks_annotations_as_seen_by_accueil(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'cloture', 'remarque_maire' => 'RAS', 'vue_accueil' => false]);

        $response = $this->actingAs($accueil)->get('/circuit/suivi');

        $response->assertOk();
        $this->assertTrue($depot->fresh()->vue_accueil);
    }

    public function test_visiting_suivi_does_not_change_the_derniere_mise_a_jour_of_unseen_demandes(): void
    {
        // Marquer "vu" en visitant Suivi ne doit pas se faire passer pour une
        // vraie mise à jour du courrier : sinon le tri par "Dernière mise à
        // jour" devient arbitraire (tout ce qui est consulté se collapse sur
        // le même horodatage).
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'cloture', 'remarque_maire' => 'RAS', 'vue_accueil' => false]);
        $depot->timestamps = false;
        $depot->updated_at = '2026-01-01 08:00:00';
        $depot->save();

        $this->actingAs($accueil)->get('/circuit/suivi')->assertOk();

        $fresh = $depot->fresh();
        $this->assertTrue($fresh->vue_accueil);
        $this->assertSame('2026-01-01 08:00:00', $fresh->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_accueil_bell_shows_the_count_of_courriers_moved_by_the_cabinet(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'cloture', 'remarque_maire' => 'RAS', 'vue_accueil' => false]);

        $response = $this->actingAs($accueil)->get('/');

        $response->assertOk();
        $response->assertSee('1 courrier(s) orienté(s) ou classé(s) par le Cabinet', false);
        $response->assertDontSee('annotation(s) du Maire');
    }

    public function test_decide_requires_annotations(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [])
            ->assertSessionHasErrors('remarque_maire');

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
    }

    public function test_only_the_assigned_service_can_close_a_demande(): void
    {
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $otherServiceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Urbanisme']);

        $this->actingAs($otherServiceUser)
            ->post("/circuit/{$depot->id}/cloturer")
            ->assertForbidden();

        $this->assertSame('service', $depot->fresh()->statut_circuit);
    }

    public function test_closed_demandes_remain_visible_to_the_service_that_closed_them(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $this->actingAs($serviceUser)->post("/circuit/{$depot->id}/cloturer", ['resolution' => 'traiter'])->assertRedirect();

        $response = $this->actingAs($serviceUser)->get('/circuit/service');

        $response->assertOk();
        $response->assertViewHas('demandesTraitees', function ($demandesTraitees) use ($depot) {
            return $demandesTraitees->contains('id', $depot->id);
        });
        // Une fois clôturée, elle ne fait plus partie des demandes "à traiter".
        $response->assertViewHas('demandes', function ($demandes) use ($depot) {
            return ! $demandes->contains('id', $depot->id);
        });
    }

    public function test_cannot_close_a_demande_that_is_not_at_the_service_step(): void
    {
        $depot = $this->makeDepot();
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $this->actingAs($serviceUser)
            ->post("/circuit/{$depot->id}/cloturer")
            ->assertForbidden();
    }

    public function test_a_service_user_cannot_send_a_demande_back_to_fatou(): void
    {
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'cloture']);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $this->actingAs($serviceUser)
            ->post("/circuit/{$depot->id}/envoyer-fatou")
            ->assertForbidden();

        $this->assertSame('cloture', $depot->fresh()->statut_circuit);
    }

    public function test_cannot_send_a_demande_to_fatou_unless_it_is_still_at_accueil(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'cloture']);

        $this->actingAs($accueil)
            ->post("/circuit/{$depot->id}/envoyer-fatou")
            ->assertForbidden();

        $this->assertSame('cloture', $depot->fresh()->statut_circuit);
    }

    public function test_cannot_decide_on_a_demande_unless_it_is_at_fatou(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'cloture']);

        $this->actingAs($fatou)
            ->post("/circuit/{$depot->id}/decider", [
                'remarque_maire' => 'RAS',
                'destination_category' => 'service',
                'destination_value' => 'Etat Civil',
            ])
            ->assertForbidden();

        $this->assertSame('cloture', $depot->fresh()->statut_circuit);
    }

    public function test_accueil_cannot_decide_directly(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou']);

        $this->actingAs($accueil)
            ->post("/circuit/{$depot->id}/decider", ['remarque_maire' => 'RAS'])
            ->assertForbidden();

        $this->assertSame('fatou', $depot->fresh()->statut_circuit);
    }

    public function test_service_user_only_sees_demandes_assigned_to_their_service(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        Orientation::create(['name' => 'Etat Civil']);
        Orientation::create(['name' => 'Urbanisme']);

        $depotForMe = $this->makeDepot();
        $depotForMe->update(['statut_circuit' => 'fatou', 'reference' => 'MI/2026/001']);
        $this->actingAs($fatou)->post("/circuit/{$depotForMe->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Etat Civil',
        ]);

        $depotForOther = $this->makeDepot();
        $depotForOther->update(['statut_circuit' => 'fatou', 'reference' => 'MI/2026/002']);
        $this->actingAs($fatou)->post("/circuit/{$depotForOther->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Urbanisme',
        ]);

        $response = $this->actingAs($serviceUser)->get('/circuit/service');

        $response->assertOk();
        $response->assertSee('MI/2026/001');
        $response->assertViewHas('demandes', function ($demandes) use ($depotForMe, $depotForOther) {
            return $demandes->contains('id', $depotForMe->id) && ! $demandes->contains('id', $depotForOther->id);
        });
    }

    public function test_suivi_shows_objet_and_last_update_date(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'objet' => 'Raccordement eau quartier X']);

        $response = $this->actingAs($accueil)->get('/circuit/suivi');

        $response->assertOk();
        $response->assertSee('Raccordement eau quartier X');
        $response->assertSee($depot->fresh()->updated_at->format('d/m/Y'));
    }

    public function test_suivi_search_matches_objet_and_reference(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update([
            'statut_circuit' => 'fatou',
            'objet' => 'Raccordement eau',
            'reference' => 'MI/2026/245',
        ]);
        $other = $this->makeDepot();
        $other->update(['statut_circuit' => 'fatou', 'reference' => 'AUTRE/2026/999']);

        $byObjet = $this->actingAs($accueil)->get('/circuit/suivi?search=Raccordement');
        $byObjet->assertSee('MI/2026/245');
        $byObjet->assertDontSee('AUTRE/2026/999');

        $byReference = $this->actingAs($accueil)->get('/circuit/suivi?search=MI/2026/245');
        $byReference->assertSee('MI/2026/245');
        $byReference->assertDontSee('AUTRE/2026/999');
    }

    public function test_suivi_search_matches_the_zero_padded_id_encoded_in_the_receipt_qr_code(): void
    {
        // Le QR code du reçu encode l'id sur 6 chiffres (voir print_reçu.blade.php) :
        // un lecteur de code-barres/QR physique le tape tel quel dans le champ de
        // recherche (aucun scan par caméra n'est plus nécessaire côté navigateur).
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'fatou', 'reference' => 'MI/2026/245']);

        $qrValue = str_pad((string) $depot->id, 6, '0', STR_PAD_LEFT);

        $response = $this->actingAs($accueil)->get('/circuit/suivi?search=' . $qrValue);

        $response->assertSee('MI/2026/245');
    }

    public function test_suivi_can_be_filtered_by_statut(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $chezService = $this->makeDepot();
        $chezService->update(['statut_circuit' => 'service', 'reference' => 'CHEZ-SERVICE', 'service_assigne' => 'Etat Civil']);

        $chezFatou = $this->makeDepot();
        $chezFatou->update(['statut_circuit' => 'fatou', 'reference' => 'CHEZ-FATOU']);

        $response = $this->actingAs($accueil)->get('/circuit/suivi?statut=service');

        $response->assertOk();
        $response->assertSee('CHEZ-SERVICE');
        $response->assertDontSee('CHEZ-FATOU');
    }

    public function test_suivi_can_be_filtered_by_maire_adjoint_or_conseiller(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $chezAdjoint = $this->makeDepot();
        $chezAdjoint->update(['statut_circuit' => 'service', 'reference' => 'CHEZ-ADJOINT', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);

        $chezConseiller = $this->makeDepot();
        $chezConseiller->update(['statut_circuit' => 'service', 'reference' => 'CHEZ-CONSEILLER', 'destination_type' => 'conseiller', 'service_assigne' => 'Vall']);

        $chezService = $this->makeDepot();
        $chezService->update(['statut_circuit' => 'service', 'reference' => 'CHEZ-SERVICE', 'destination_type' => 'service', 'service_assigne' => 'Etat Civil']);

        $response = $this->actingAs($accueil)->get('/circuit/suivi?statut=maire_adjoint');

        $response->assertOk();
        $response->assertSee('CHEZ-ADJOINT');
        $response->assertDontSee('CHEZ-CONSEILLER');
        $response->assertDontSee('CHEZ-SERVICE');
    }

    public function test_cabinet_cannot_access_suivi_directly_by_url(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        $this->actingAs($cabinet)->get('/circuit/suivi')->assertForbidden();
    }

    public function test_service_user_cannot_access_suivi_directly_by_url(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        $this->actingAs($serviceUser)->get('/circuit/suivi')->assertForbidden();
    }

    public function test_cabinet_cannot_access_circuit_service_directly_by_url(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        $this->actingAs($cabinet)->get('/circuit/service')->assertForbidden();
    }

    public function test_accueil_cannot_access_circuit_service_directly_by_url(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($accueil)->get('/circuit/service')->assertForbidden();
    }

    public function test_admin_can_access_circuit_service(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/circuit/service')->assertOk();
    }

    public function test_service_user_cannot_view_the_historique_of_a_demande_assigned_to_another_service(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Urbanisme']);

        $this->actingAs($serviceUser)->get("/circuit/{$depot->id}/historique")->assertForbidden();
    }

    public function test_service_user_can_view_the_historique_of_their_own_services_demande(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $this->actingAs($serviceUser)->get("/circuit/{$depot->id}/historique")->assertOk();
    }

    public function test_service_users_historique_back_link_does_not_point_to_suivi(): void
    {
        // Un utilisateur de service n'a pas accès à Suivi (réservé à Accueil/Admin) :
        // le bouton "retour" ne doit pas l'y renvoyer, sous peine de 403.
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $depot = $this->makeDepot();
        $depot->update(['statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $response = $this->actingAs($serviceUser)->get("/circuit/{$depot->id}/historique");

        $response->assertOk();
        $response->assertSee(route('circuit.service.index'), false);
        $response->assertDontSee(route('circuit.suivi'), false);
    }

    public function test_accueils_historique_back_link_points_to_suivi(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $depot = $this->makeDepot();

        $response = $this->actingAs($accueil)->get("/circuit/{$depot->id}/historique");

        $response->assertOk();
        $response->assertSee(route('circuit.suivi'), false);
    }

    public function test_suivi_page_no_longer_offers_the_camera_qr_scanner(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($accueil)->get('/circuit/suivi');

        $response->assertOk();
        $response->assertSee('scan_search', false);
        $response->assertDontSee('qrScannerModal', false);
        $response->assertDontSee('html5-qrcode', false);
    }

    public function test_cabinet_can_follow_the_historique_of_a_courrier_but_a_service_cannot_see_another_one(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $autre = User::factory()->create(['role' => UserRole::User, 'service' => 'Service X']);
        $depot = $this->makeDepot();

        $this->actingAs($cabinet)->get("/circuit/{$depot->id}/historique")->assertOk()->assertSee('Retour au Cabinet');
        $this->actingAs($autre)->get("/circuit/{$depot->id}/historique")->assertForbidden();
    }

    public function test_fatou_index_paginates_a_envoyer_by_two_and_deja_annotees_by_ten(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        for ($i = 0; $i < 3; $i++) {
            Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);
        }
        for ($i = 0; $i < 12; $i++) {
            Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu par le Maire']);
        }

        $response = $this->actingAs($cabinet)->get('/circuit/fatou');

        $response->assertOk();
        $response->assertViewHas('aEnvoyer', fn ($p) => $p->count() === 2 && $p->total() === 3);
        $response->assertViewHas('dejaAnnotees', fn ($p) => $p->count() === 10 && $p->total() === 12);
    }

    public function test_fatou_deja_annotees_search_filters_by_code_objet_or_tel(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu', 'reference' => 'CODE-1', 'objet' => 'Raccordement eau', 'tel' => '22334455']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu', 'reference' => 'CODE-2', 'objet' => 'Certificat de résidence', 'tel' => '33445566']);

        $response = $this->actingAs($cabinet)->get('/circuit/fatou?search=22334455');

        $response->assertOk();
        $response->assertSee('CODE-1');
        $response->assertDontSee('CODE-2');
    }

    public function test_service_index_shows_nom_tel_and_piece_jointe_for_en_cours_and_traitees(): void
    {
        $fatou = User::factory()->create(['role' => UserRole::Fatou]);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        Orientation::create(['name' => 'Etat Civil']);

        $depot = Tabdepot::create([
            'nom' => 'Citoyen En Cours',
            'tel' => '22334455',
            'piece_jointe' => 'pieces-jointes/scan-en-cours.jpg',
            'daterecp' => now()->format('Y-m-d'),
            'statut_circuit' => 'fatou',
        ]);
        $this->actingAs($fatou)->post("/circuit/{$depot->id}/decider", [
            'remarque_maire' => 'RAS',
            'destination_category' => 'service',
            'destination_value' => 'Etat Civil',
        ]);

        $traite = Tabdepot::create([
            'nom' => 'Citoyen Traite',
            'tel' => '33445566',
            'piece_jointe' => 'pieces-jointes/scan-traite.jpg',
            'daterecp' => now()->format('Y-m-d'),
            'statut_circuit' => 'cloture',
            'service_assigne' => 'Etat Civil',
            'resolution_service' => 'traiter',
        ]);

        $response = $this->actingAs($serviceUser)->get('/circuit/service');

        $response->assertOk();
        $response->assertSee('Citoyen En Cours');
        $response->assertSee('22334455');
        $response->assertSee('Citoyen Traite');
        $response->assertSee('33445566');
        $response->assertSee(route('depot.piece-jointe', $depot), false);
        $response->assertSee(route('depot.piece-jointe', $traite), false);
    }

    public function test_service_index_search_filters_both_tables_by_code_objet_or_tel(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-1', 'tel' => '22334455']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-2', 'tel' => '33445566']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-3', 'tel' => '22334455']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-4', 'tel' => '33445566']);

        $response = $this->actingAs($serviceUser)->get('/circuit/service?search=22334455');

        $response->assertOk();
        $response->assertSee('CODE-1');
        $response->assertDontSee('CODE-2');
        $response->assertSee('CODE-3');
        $response->assertDontSee('CODE-4');
    }

    public function test_service_index_deja_traitees_can_be_filtered_by_resolution(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'traiter', 'reference' => 'CODE-TRAITEE']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'classer', 'reference' => 'CODE-CLASSEE']);

        $response = $this->actingAs($serviceUser)->get('/circuit/service?statut=traiter');

        $response->assertOk();
        $response->assertSee('CODE-TRAITEE');
        $response->assertDontSee('CODE-CLASSEE');
    }

    public function test_suivi_shows_which_accueil_agent_registered_each_demande(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User, 'name' => 'Accueil Un']);
        $viewer = User::factory()->create(['role' => UserRole::User]);
        $depot = Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);
        DemandeHistorique::create(['tabdepot_id' => $depot->id, 'vers_statut' => 'accueil', 'user_id' => $accueil->id]);

        $response = $this->actingAs($viewer)->get('/circuit/suivi');

        $response->assertOk();
        $response->assertSee('Accueil Un');
    }

    public function test_suivi_export_includes_who_registered_each_demande(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User, 'name' => 'Fatimetou Accueil']);
        $depot = Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);
        DemandeHistorique::create(['tabdepot_id' => $depot->id, 'vers_statut' => 'accueil', 'user_id' => $accueil->id]);

        $response = $this->actingAs($accueil)->get('/circuit/suivi/export');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Fatimetou Accueil', $csv);
    }

    public function test_suivi_export_respects_the_statut_filter(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou', 'reference' => 'A-FATOU']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'reference' => 'B-CLOTURE']);

        $response = $this->actingAs($accueil)->get('/circuit/suivi/export?statut=cloture');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('B-CLOTURE', $csv);
        $this->assertStringNotContainsString('A-FATOU', $csv);
    }

    public function test_service_export_includes_both_en_cours_and_traitees(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-EN-COURS']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'traiter', 'reference' => 'CODE-TRAITEE']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'service_assigne' => 'Informatique', 'reference' => 'CODE-AUTRE-SERVICE']);

        $response = $this->actingAs($serviceUser)->get('/circuit/service/export');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('CODE-EN-COURS', $csv);
        $this->assertStringContainsString('CODE-TRAITEE', $csv);
        $this->assertStringNotContainsString('CODE-AUTRE-SERVICE', $csv);
    }

    public function test_fatou_export_includes_both_a_envoyer_and_deja_annotees(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou', 'reference' => 'CODE-EN-ATTENTE']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu', 'reference' => 'CODE-ANNOTEE']);

        $response = $this->actingAs($cabinet)->get('/circuit/fatou/export');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('CODE-EN-ATTENTE', $csv);
        $this->assertStringContainsString('CODE-ANNOTEE', $csv);
    }

    public function test_fatou_search_also_filters_the_en_attente_queue(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou', 'reference' => 'CODE-1', 'tel' => '22334455']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou', 'reference' => 'CODE-2', 'tel' => '33445566']);

        $response = $this->actingAs($cabinet)->get('/circuit/fatou?search=22334455');

        $response->assertOk();
        $response->assertSee('CODE-1');
        $response->assertDontSee('CODE-2');
    }

    public function test_fatou_export_excludes_the_en_attente_queue_when_a_statut_is_selected(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou', 'reference' => 'CODE-EN-ATTENTE']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu', 'reference' => 'CODE-CLOTUREE']);

        $response = $this->actingAs($cabinet)->get('/circuit/fatou/export?statut=cloture');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringNotContainsString('CODE-EN-ATTENTE', $csv);
        $this->assertStringContainsString('CODE-CLOTUREE', $csv);
    }

    public function test_service_index_hides_en_cours_table_when_a_resolution_is_selected(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-EN-COURS']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'traiter', 'reference' => 'CODE-TRAITEE']);

        $response = $this->actingAs($serviceUser)->get('/circuit/service?statut=traiter');

        $response->assertOk();
        $response->assertDontSee('Courriers orientés vers votre service');
        $response->assertDontSee('CODE-EN-COURS');
        $response->assertSee('CODE-TRAITEE');
    }

    public function test_service_export_excludes_en_cours_when_a_resolution_is_selected(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil', 'reference' => 'CODE-EN-COURS']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'traiter', 'reference' => 'CODE-TRAITEE']);

        $response = $this->actingAs($serviceUser)->get('/circuit/service/export?statut=traiter');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringNotContainsString('CODE-EN-COURS', $csv);
        $this->assertStringContainsString('CODE-TRAITEE', $csv);
    }

    public function test_fatou_hides_the_en_attente_queue_when_a_statut_is_selected(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou', 'reference' => 'CODE-EN-ATTENTE']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu', 'reference' => 'CODE-CLOTUREE']);

        // Le statut "Clôturée" ne concerne pas la file d'attente (toujours
        // "fatou") : elle ne doit plus s'afficher pour laisser la place aux
        // résultats réellement filtrés.
        $response = $this->actingAs($cabinet)->get('/circuit/fatou?statut=cloture');

        $response->assertOk();
        $response->assertDontSee("Courriers en attente d'annotations", false);
        $response->assertDontSee('CODE-EN-ATTENTE');
        $response->assertSee('CODE-CLOTUREE');

        // Sans statut sélectionné, elle réapparaît normalement.
        $response = $this->actingAs($cabinet)->get('/circuit/fatou');
        $response->assertSee("Courriers en attente d'annotations", false);
        $response->assertSee('CODE-EN-ATTENTE');
    }

    public function test_fatou_deja_annotees_can_be_filtered_by_statut(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);

        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'cloture', 'remarque_maire' => 'Vu', 'reference' => 'CODE-CLOTURE']);
        Tabdepot::create(['daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Informatique', 'remarque_maire' => 'Vu', 'reference' => 'CODE-SERVICE']);

        $response = $this->actingAs($cabinet)->get('/circuit/fatou?statut=cloture');

        $response->assertOk();
        $response->assertSee('CODE-CLOTURE');
        $response->assertDontSee('CODE-SERVICE');
    }
}
