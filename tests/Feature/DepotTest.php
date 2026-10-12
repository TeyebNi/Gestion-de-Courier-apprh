<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tabdepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepotTest extends TestCase
{
    use RefreshDatabase;

    private function makeDepot(array $overrides = []): Tabdepot
    {
        return Tabdepot::create(array_merge([
            'origine' => 'externe',
            'reference' => 'MI/2026/245',
            'piece_jointe' => 'pieces-jointes/existant.jpg',
            'daterecp' => now()->format('Y-m-d'),
        ], $overrides));
    }

    public function test_store_creates_a_demande_and_defaults_the_reception_date(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
        ]);

        $response->assertRedirect(route('depot.index'));

        $demande = Tabdepot::firstOrFail();
        $this->assertSame(now()->format('Y-m-d'), $demande->daterecp);
    }

    public function test_store_auto_generates_a_sequential_reference_code(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),'origine' => 'externe']);

        $demande = Tabdepot::firstOrFail();
        $this->assertSame(sprintf('%03d', $demande->id), $demande->reference);
    }

    public function test_index_shows_a_preview_of_the_next_reference_code(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $existing = $this->makeDepot();

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        $response->assertSee(sprintf('value="%03d" disabled', $existing->id + 1), false);
    }

    public function test_store_generates_distinct_reference_codes_for_successive_demandes(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),'origine' => 'externe']);
        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),'origine' => 'externe']);

        $references = Tabdepot::orderBy('id')->pluck('reference');
        $this->assertCount(2, $references->unique());
    }

    public function test_reference_cannot_be_overridden_via_the_request(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'reference' => 'FORCED-CODE',
        ]);

        $demande = Tabdepot::firstOrFail();
        $this->assertNotSame('FORCED-CODE', $demande->reference);
        $this->assertSame(sprintf('%03d', $demande->id), $demande->reference);
    }

    public function test_reference_is_never_changed_by_update(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();
        $originalReference = $demande->reference;

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'reference' => 'FORCED-CODE',
        ]);

        $this->assertSame($originalReference, $demande->fresh()->reference);
    }

    public function test_store_logs_who_registered_the_demande(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'name' => 'Fatimetou Accueil']);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
        ]);

        $demande = Tabdepot::firstOrFail();
        $historique = $demande->historiques()->first();

        $this->assertNotNull($historique);
        $this->assertSame('accueil', $historique->vers_statut);
        $this->assertSame($user->id, $historique->user_id);
    }

    public function test_store_does_not_require_an_attachment(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', ['origine' => 'externe']);

        $response->assertSessionDoesntHaveErrors('piece_jointe');
        $this->assertDatabaseCount('tabdepot', 1);
    }

    public function test_nni_nif_accepts_any_length(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'origine' => 'externe',
            'nni' => '12345',
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
        ])->assertSessionDoesntHaveErrors('nni');

        $this->assertSame('12345', Tabdepot::firstOrFail()->nni);
    }

    public function test_update_does_not_require_an_attachment(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $without = $this->makeDepot(['piece_jointe' => null]);
        $with = $this->makeDepot(['reference' => 'AUTRE']);

        $this->actingAs($user)->put("/depot/{$without->id}", ['origine' => 'externe'])
            ->assertSessionDoesntHaveErrors('piece_jointe');
        $this->actingAs($user)->put("/depot/{$with->id}", ['origine' => 'externe'])
            ->assertSessionDoesntHaveErrors('piece_jointe');
    }

    public function test_store_requires_an_origine(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),]);

        $response->assertSessionHasErrors('origine');
        $this->assertDatabaseCount('tabdepot', 0);
    }

    public function test_store_rejects_a_phone_number_with_the_wrong_length(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'tel' => '223344',
        ]);

        $response->assertSessionHasErrors('tel');
        $this->assertDatabaseCount('tabdepot', 0);
    }

    public function test_store_rejects_a_phone_number_not_starting_with_2_3_or_4(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'tel' => '12345678',
        ]);

        $response->assertSessionHasErrors('tel');
        $this->assertDatabaseCount('tabdepot', 0);
    }

    public function test_store_saves_nom_tel_and_nni_nif(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'nom' => 'Ahmed Cheikh',
            'tel' => '22334455',
            'nni' => '1234567890',
        ])->assertRedirect(route('depot.index'));

        $demande = Tabdepot::firstOrFail();
        $this->assertSame('Ahmed Cheikh', $demande->nom);
        $this->assertSame('22334455', $demande->tel);
        $this->assertSame('1234567890', $demande->nni);
    }

    public function test_update_can_change_nom_tel_and_nni_nif(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'nom' => 'Nouveau Nom',
            'tel' => '31223344',
            'nni' => '1111111111',
        ]);

        $demande->refresh();
        $this->assertSame('Nouveau Nom', $demande->nom);
        $this->assertSame('31223344', $demande->tel);
        $this->assertSame('1111111111', $demande->nni);
    }

    public function test_store_accepts_an_internal_demande_without_any_service_detail(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'interne',
        ])->assertRedirect(route('depot.index'));

        $demande = Tabdepot::firstOrFail();
        $this->assertSame('interne', $demande->origine);
        $this->assertNull($demande->origine_detail);
    }

    public function test_store_ignores_a_service_detail_sent_for_an_internal_demande(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'interne',
            'origine_detail' => 'Etat Civil',
        ]);

        $demande = Tabdepot::firstOrFail();
        $this->assertNull($demande->origine_detail);
    }

    public function test_store_ignores_a_service_detail_sent_for_an_external_demande(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'origine_detail' => 'Ceci ne devrait jamais être enregistré',
        ]);

        $demande = Tabdepot::firstOrFail();
        $this->assertNull($demande->origine_detail);
    }

    public function test_an_invalid_phone_error_reopens_the_edit_modal_for_the_right_demande(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $this->actingAs($user)->from('/depot')->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'tel' => '123',
            'form_source' => 'edit',
            'depot_id' => $demande->id,
        ]);

        $followUp = $this->actingAs($user)->get('/depot');

        $followUp->assertSee('Le téléphone doit contenir 8 chiffres et commencer par 2, 3 ou 4.');
        $followUp->assertSee(json_encode((string) $demande->id), false);
        $followUp->assertSee("$('#exampleModal-edit').modal('show');", false);
    }

    public function test_store_saves_objet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'objet' => 'Demande de raccordement eau',
        ])->assertRedirect(route('depot.index'));

        $demande = Tabdepot::firstOrFail();
        $this->assertSame('Demande de raccordement eau', $demande->objet);
    }

    public function test_store_objet_is_optional(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
        ]);

        $response->assertSessionDoesntHaveErrors('objet');
        $this->assertDatabaseCount('tabdepot', 1);
    }

    public function test_update_changes_the_objet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $response = $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'objet' => 'Nouvel objet',
        ]);

        $response->assertRedirect(route('depot.index'));
        $demande->refresh();
        $this->assertSame('Nouvel objet', $demande->objet);
    }

    public function test_destroy_soft_deletes_the_demande(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $response = $this->actingAs($user)->delete("/depot/{$demande->id}");

        $response->assertRedirect(route('depot.index'));
        // Soft delete : la ligne reste en base (récupérable) mais disparaît des listes normales.
        $this->assertSoftDeleted('tabdepot', ['id' => $demande->id]);
        $this->assertDatabaseHas('tabdepot', ['id' => $demande->id]);
    }

    public function test_export_respects_the_statut_filter(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'A-ACCUEIL']);
        $this->makeDepot(['reference' => 'B-FATOU', 'statut_circuit' => 'fatou']);

        $response = $this->actingAs($user)->get('/depot/export?statut=fatou');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('B-FATOU', $csv);
        $this->assertStringNotContainsString('A-ACCUEIL', $csv);
    }

    public function test_export_includes_nom_and_tel_columns(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['nom' => 'Ahmed Cheikh', 'tel' => '22334455']);

        $response = $this->actingAs($user)->get('/depot/export');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Ahmed Cheikh', $csv);
        $this->assertStringContainsString('22334455', $csv);
    }

    public function test_index_search_filters_by_code(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'MI/2026/245']);
        $this->makeDepot(['reference' => 'AUTRE/2026/999']);

        $response = $this->actingAs($user)->get('/depot?search=MI/2026/245');

        $response->assertOk();
        $response->assertSee('MI/2026/245');
        $response->assertDontSee('AUTRE/2026/999');
    }

    public function test_index_statut_filter_isolates_each_circuit_stage(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'A-ACCUEIL']);
        $this->makeDepot(['reference' => 'B-FATOU', 'statut_circuit' => 'fatou']);
        $this->makeDepot(['reference' => 'C-SERVICE', 'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Etat Civil']);
        $this->makeDepot(['reference' => 'D-ADJOINT', 'statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);
        $this->makeDepot(['reference' => 'E-CONSEILLER', 'statut_circuit' => 'service', 'destination_type' => 'conseiller', 'service_assigne' => 'Vall']);
        $this->makeDepot(['reference' => 'F-CLOTURE', 'statut_circuit' => 'cloture']);

        $cases = [
            'accueil' => 'A-ACCUEIL',
            'fatou' => 'B-FATOU',
            'service' => 'C-SERVICE',
            'maire_adjoint' => 'D-ADJOINT',
            'conseiller' => 'E-CONSEILLER',
            'cloture' => 'F-CLOTURE',
        ];

        foreach ($cases as $statut => $expectedReference) {
            $response = $this->actingAs($user)->get("/depot?statut={$statut}");

            $response->assertOk();
            $response->assertSee($expectedReference);
            foreach ($cases as $otherReference) {
                if ($otherReference !== $expectedReference) {
                    $response->assertDontSee($otherReference);
                }
            }
        }
    }

    public function test_index_service_statut_also_includes_divisions_and_chefs_de_service(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'DIV', 'statut_circuit' => 'service', 'destination_type' => 'division', 'service_assigne' => 'Guichet Unique']);
        $this->makeDepot(['reference' => 'CHEF', 'statut_circuit' => 'service', 'destination_type' => 'chef_service', 'service_assigne' => 'Chef Informatique']);
        $this->makeDepot(['reference' => 'ADJOINT', 'statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);

        $response = $this->actingAs($user)->get('/depot?statut=service');

        $response->assertOk();
        $response->assertSee('DIV');
        $response->assertSee('CHEF');
        $response->assertDontSee('ADJOINT');
    }

    public function test_statut_filter_also_includes_already_closed_items_of_the_same_category(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'SERVICE-OUVERT', 'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Etat Civil']);
        $this->makeDepot(['reference' => 'SERVICE-CLOS', 'statut_circuit' => 'cloture', 'destination_type' => 'service', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'traiter']);
        $this->makeDepot(['reference' => 'ADJOINT-CLOS', 'statut_circuit' => 'cloture', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug', 'resolution_service' => 'traiter']);
        // Clôturée sans jamais avoir été routée (Cabinet "classer directement") :
        // ne doit pas apparaître sous "Chez un service".
        $this->makeDepot(['reference' => 'CLOS-SANS-SERVICE', 'statut_circuit' => 'cloture']);

        $response = $this->actingAs($user)->get('/depot?statut=service');

        $response->assertOk();
        $response->assertSee('SERVICE-OUVERT');
        $response->assertSee('SERVICE-CLOS');
        $response->assertDontSee('ADJOINT-CLOS');
        $response->assertDontSee('CLOS-SANS-SERVICE');
    }

    public function test_statut_filter_for_maire_adjoint_also_includes_already_closed_items(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'ADJOINT-OUVERT', 'statut_circuit' => 'service', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug']);
        $this->makeDepot(['reference' => 'ADJOINT-CLOS', 'statut_circuit' => 'cloture', 'destination_type' => 'maire_adjoint', 'service_assigne' => 'Zeroug', 'resolution_service' => 'traiter']);
        $this->makeDepot(['reference' => 'SERVICE-CLOS', 'statut_circuit' => 'cloture', 'destination_type' => 'service', 'service_assigne' => 'Etat Civil', 'resolution_service' => 'traiter']);

        $response = $this->actingAs($user)->get('/depot?statut=maire_adjoint');

        $response->assertOk();
        $response->assertSee('ADJOINT-OUVERT');
        $response->assertSee('ADJOINT-CLOS');
        $response->assertDontSee('SERVICE-CLOS');
    }

    public function test_index_search_matches_tel(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'CODE-1', 'tel' => '22334455']);
        $this->makeDepot(['reference' => 'CODE-2', 'tel' => '33445566']);

        $response = $this->actingAs($user)->get('/depot?search=22334455');

        $response->assertOk();
        $response->assertSee('CODE-1');
        $response->assertDontSee('CODE-2');
    }

    public function test_index_search_matches_objet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'CODE-1', 'objet' => 'Raccordement eau']);
        $this->makeDepot(['reference' => 'CODE-2', 'objet' => 'Certificat de résidence']);

        $response = $this->actingAs($user)->get('/depot?search=Raccordement');

        $response->assertOk();
        $response->assertSee('CODE-1');
        $response->assertDontSee('CODE-2');
    }

    public function test_index_lists_the_most_recently_added_demande_first(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $older = $this->makeDepot(['reference' => 'CODE-1']);
        $newer = $this->makeDepot(['reference' => 'CODE-2']);

        $response = $this->actingAs($user)->get('/depot');

        $response->assertViewHas('tabdepot', function ($tabdepot) use ($older, $newer) {
            return $tabdepot->first()->id === $newer->id
                && $tabdepot->last()->id === $older->id;
        });
    }

    public function test_cabinet_and_service_users_cannot_access_depot(): void
    {
        $demande = $this->makeDepot();

        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);

        foreach ([$cabinet, $serviceUser] as $user) {
            $this->actingAs($user)->get('/depot')->assertForbidden();
            $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),'origine' => 'externe', 'reference' => 'X'])->assertForbidden();
            $this->actingAs($user)->put("/depot/{$demande->id}", ['origine' => 'externe', 'reference' => 'X'])->assertForbidden();
            $this->actingAs($user)->delete("/depot/{$demande->id}")->assertForbidden();
        }

        $this->assertDatabaseHas('tabdepot', ['id' => $demande->id]);
    }

    public function test_accueil_and_admin_can_access_depot(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User, 'service' => null]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($accueil)->get('/depot')->assertOk();
        $this->actingAs($admin)->get('/depot')->assertOk();
    }

    public function test_cannot_delete_a_demande_once_it_left_accueil(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot(['statut_circuit' => 'fatou']);

        $this->actingAs($user)->delete("/depot/{$demande->id}")->assertForbidden();

        $this->assertDatabaseHas('tabdepot', ['id' => $demande->id, 'deleted_at' => null]);
    }

    public function test_cannot_edit_a_demande_once_it_left_accueil(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot(['statut_circuit' => 'fatou', 'objet' => 'Objet initial']);

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'objet' => 'Objet modifié',
        ])->assertForbidden();

        $this->assertSame('Objet initial', $demande->fresh()->objet);
    }

    public function test_the_modifier_button_only_shows_for_demandes_still_at_accueil(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'A-ACCUEIL']);
        $this->makeDepot(['reference' => 'B-PARTIE', 'statut_circuit' => 'fatou']);

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        // Une seule des deux demandes est encore à l'accueil : un seul bouton Modifier attendu.
        $this->assertSame(1, substr_count($response->getContent(), 'data-target="#exampleModal-edit"'));
    }

    public function test_can_still_delete_a_demande_still_at_accueil(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $this->actingAs($user)->delete("/depot/{$demande->id}")->assertRedirect(route('depot.index'));

        $this->assertSoftDeleted('tabdepot', ['id' => $demande->id]);
    }

    public function test_update_logs_an_history_entry(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
        ]);

        $this->assertSame(1, $demande->historiques()->count());
    }

    public function test_sidebar_shows_count_of_demandes_not_yet_sent_to_cabinet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['reference' => 'CODE-1']);
        $this->makeDepot(['reference' => 'CODE-2']);
        $this->makeDepot(['reference' => 'CODE-3', 'statut_circuit' => 'fatou']);

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        $response->assertSee('title="En attente d\'envoi au Cabinet"', false);
        $response->assertSee('>2<', false);
    }

    public function test_trashed_demandes_can_be_restored(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot(['reference' => 'CODE-A-RESTAURER']);
        $demande->delete();

        $listResponse = $this->actingAs($user)->get('/depot-corbeille');
        $listResponse->assertOk();
        $listResponse->assertSee('CODE-A-RESTAURER');

        $this->actingAs($user)->post("/depot-corbeille/{$demande->id}/restaurer")
            ->assertRedirect(route('depot.trashed'));

        $this->assertDatabaseHas('tabdepot', ['id' => $demande->id, 'deleted_at' => null]);
    }

    public function test_trashed_search_filters_by_code_or_objet(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $a = $this->makeDepot(['reference' => 'CODE-A']);
        $a->delete();
        $b = $this->makeDepot(['reference' => 'CODE-B']);
        $b->delete();

        $response = $this->actingAs($user)->get('/depot-corbeille?search=CODE-A');

        $response->assertOk();
        $response->assertSee('CODE-A');
        $response->assertDontSee('CODE-B');
    }

    public function test_trashed_shows_an_empty_state_when_search_matches_nothing(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();
        $demande->delete();

        $response = $this->actingAs($user)->get('/depot-corbeille?search=Introuvable');

        $response->assertOk();
        $response->assertSee('Aucun courrier supprimé ne correspond');
    }

    public function test_non_admin_cannot_permanently_delete_a_trashed_demande(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();
        $demande->delete();

        $this->actingAs($user)->delete("/depot-corbeille/{$demande->id}")->assertForbidden();

        $this->assertSoftDeleted('tabdepot', ['id' => $demande->id]);
    }

    public function test_admin_can_permanently_delete_a_trashed_demande(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $demande = $this->makeDepot();
        $demande->delete();

        $this->actingAs($admin)->delete("/depot-corbeille/{$demande->id}")
            ->assertRedirect(route('depot.trashed'));

        $this->assertDatabaseMissing('tabdepot', ['id' => $demande->id]);
    }

    public function test_admin_can_empty_the_trash(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $path = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $trashed = $this->makeDepot(['reference' => 'T1', 'piece_jointe' => $path]);
        $trashed->delete();
        $this->makeDepot(['reference' => 'T2'])->delete();
        $kept = $this->makeDepot(['reference' => 'ACTIVE']);

        $this->actingAs($admin)->delete('/depot-corbeille')->assertRedirect(route('depot.trashed'));

        $this->assertSame(0, Tabdepot::onlyTrashed()->count());
        $this->assertDatabaseHas('tabdepot', ['id' => $kept->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_non_admin_cannot_empty_the_trash(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot()->delete();

        $this->actingAs($user)->delete('/depot-corbeille')->assertForbidden();

        $this->assertSame(1, Tabdepot::onlyTrashed()->count());
    }

    public function test_index_page_shows_the_attachment_field_in_the_create_and_edit_modals(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        $response->assertSee('name="piece_jointe"', false);
        $response->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_index_list_shows_a_link_to_the_attachment_when_one_exists(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);
        $path = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $depot = $this->makeDepot(['reference' => 'AVEC-SCAN', 'piece_jointe' => $path]);
        $this->makeDepot(['reference' => 'SANS-SCAN']);

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        $response->assertSee('title="Voir la pièce jointe"', false);
        $response->assertSee(route('depot.piece-jointe', $depot), false);
    }

    public function test_store_saves_the_scanned_attachment_as_a_path_not_the_file_itself(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);
        $file = UploadedFile::fake()->image('scan.jpg');

        $this->actingAs($user)->post('/depot', [
            'origine' => 'externe',
            'piece_jointe' => $file,
        ])->assertRedirect(route('depot.index'));

        $demande = Tabdepot::firstOrFail();
        $this->assertIsString($demande->piece_jointe);
        Storage::disk('local')->assertExists($demande->piece_jointe);
    }

    public function test_store_rejects_an_attachment_of_an_unsupported_type(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);
        $file = UploadedFile::fake()->create('malware.exe', 10);

        $response = $this->actingAs($user)->post('/depot', [
            'origine' => 'externe',
            'piece_jointe' => $file,
        ]);

        $response->assertSessionHasErrors('piece_jointe');
        $this->assertDatabaseCount('tabdepot', 0);
    }

    public function test_update_can_attach_a_scan_that_was_missing_at_intake(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();
        $file = UploadedFile::fake()->image('scan.png');

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'piece_jointe' => $file,
        ]);

        $demande->refresh();
        $this->assertIsString($demande->piece_jointe);
        Storage::disk('local')->assertExists($demande->piece_jointe);
    }

    public function test_update_replacing_the_attachment_deletes_the_old_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('pieces-jointes', 'local');
        $demande = $this->makeDepot(['piece_jointe' => $oldPath]);
        $newFile = UploadedFile::fake()->image('new.jpg');

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'piece_jointe' => $newFile,
        ]);

        $demande->refresh();
        $this->assertNotSame($oldPath, $demande->piece_jointe);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($demande->piece_jointe);
    }

    public function test_update_without_a_new_file_keeps_the_existing_attachment(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => UserRole::User]);
        $existingPath = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $demande = $this->makeDepot(['piece_jointe' => $existingPath]);

        $this->actingAs($user)->put("/depot/{$demande->id}", [
            'origine' => 'externe',
            'objet' => 'Objet mis à jour',
        ]);

        $this->assertSame($existingPath, $demande->fresh()->piece_jointe);
        Storage::disk('local')->assertExists($existingPath);
    }

    public function test_force_deleting_a_demande_removes_its_attachment_from_disk(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $path = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $demande = $this->makeDepot(['piece_jointe' => $path]);
        $demande->delete();

        $this->actingAs($admin)->delete("/depot-corbeille/{$demande->id}");

        Storage::disk('local')->assertMissing($path);
    }

    public function test_store_shows_a_clean_success_message(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
        ]);

        $demande = Tabdepot::firstOrFail();
        $response->assertSessionHas('success', "Courrier {$demande->reference} enregistré avec succès.");
        $response->assertSessionMissing('succes');
    }

    public function test_index_list_shows_nom_and_tel_columns(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot(['nom' => 'Ahmed Cheikh', 'tel' => '22334455']);

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        $response->assertSee('Ahmed Cheikh');
        $response->assertSee('22334455');
    }

    public function test_index_shows_an_empty_state_when_search_matches_nothing(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot();

        $response = $this->actingAs($user)->get('/depot?search=Introuvable');

        $response->assertOk();
        $response->assertSee('Aucun courrier ne correspond');
    }

    public function test_receipt_shows_code_objet_origine_and_a_localized_date(): void
    {
        $demande = $this->makeDepot([
            'daterecp' => '2026-08-30',
            'objet' => 'Raccordement eau',
            'reference' => 'MI/2026/245',
        ]);

        $html = view('depot.print_reçu', ['detailf' => $demande])->render();

        $this->assertStringContainsString('Raccordement eau', $html);
        $this->assertStringContainsString('MI/2026/245', $html);
        $this->assertStringContainsString('30/08/2026', $html);
        $this->assertStringNotContainsString('2026-08-30', $html);
    }

    public function test_receipt_shows_nom_tel_and_nni_when_present(): void
    {
        $demande = $this->makeDepot([
            'nom' => 'Ahmed Cheikh',
            'tel' => '22334455',
            'nni' => '1234567890',
        ]);

        $html = view('depot.print_reçu', ['detailf' => $demande])->render();

        $this->assertStringContainsString('Ahmed Cheikh', $html);
        $this->assertStringContainsString('22334455', $html);
        $this->assertStringContainsString('1234567890', $html);
    }

    public function test_receipt_hides_nom_tel_and_nni_rows_when_absent(): void
    {
        $demande = $this->makeDepot();

        $html = view('depot.print_reçu', ['detailf' => $demande])->render();

        $this->assertStringNotContainsString('Nom et Prénom', $html);
        $this->assertStringNotContainsString('Téléphone', $html);
        $this->assertStringNotContainsString('NNI/NIF', $html);
    }

    public function test_daterecp_formatted_does_not_crash_on_malformed_legacy_data(): void
    {
        $demande = $this->makeDepot(['daterecp' => 'valeur-invalide']);

        $this->assertSame('valeur-invalide', $demande->daterecpFormatted());
    }

    public function test_accueil_can_print_a_receipt(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $this->actingAs($user)->get("/depot/print_re%C3%A7u/{$demande->id}")->assertOk();
    }

    public function test_receipt_is_served_inline_for_direct_printing_not_downloaded(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot();

        $response = $this->actingAs($user)->get("/depot/print_re%C3%A7u/{$demande->id}");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_receipt_print_button_opens_the_print_dialog_directly(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->makeDepot();

        $response = $this->actingAs($user)->get('/depot');

        $response->assertOk();
        $response->assertSee('js-print', false);
        $response->assertSee('contentWindow.print()', false);
    }

    public function test_a_service_user_cannot_print_a_receipt_for_a_citizens_demande(): void
    {
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $demande = $this->makeDepot();

        $this->actingAs($serviceUser)->get("/depot/print_re%C3%A7u/{$demande->id}")->assertForbidden();
    }

    public function test_cabinet_can_print_a_receipt_to_carry_to_the_maire(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $demande = $this->makeDepot();

        $this->actingAs($cabinet)->get("/depot/print_re%C3%A7u/{$demande->id}")->assertOk();
    }

    public function test_check_tel_reports_no_previous_demande_for_an_unused_number(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->getJson('/depot/verifier-telephone?tel=22334455');

        $response->assertOk();
        $response->assertJson(['exists' => false]);
    }

    public function test_check_tel_reports_who_and_when_for_a_reused_number(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User, 'name' => 'Fatimetou Accueil']);

        $this->actingAs($accueil)->post('/depot', [
            'piece_jointe' => UploadedFile::fake()->image('scan.jpg'),
            'origine' => 'externe',
            'tel' => '22334455',
        ]);
        $demande = Tabdepot::firstOrFail();

        $response = $this->actingAs($accueil)->getJson('/depot/verifier-telephone?tel=22334455');

        $response->assertOk();
        $response->assertJson([
            'exists' => true,
            'reference' => $demande->reference,
            'agent' => 'Fatimetou Accueil',
        ]);
    }

    public function test_check_tel_excludes_the_demande_being_edited(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $demande = $this->makeDepot(['tel' => '22334455']);

        $response = $this->actingAs($user)->getJson('/depot/verifier-telephone?tel=22334455&exclude_id=' . $demande->id);

        $response->assertOk();
        $response->assertJson(['exists' => false]);
    }

    public function test_piece_jointe_is_not_publicly_accessible_without_logging_in(): void
    {
        $demande = $this->makeDepot();

        $this->get(route('depot.piece-jointe', $demande))->assertRedirect(route('login'));
    }

    public function test_piece_jointe_is_accessible_to_accueil(): void
    {
        Storage::fake('local');
        $accueil = User::factory()->create(['role' => UserRole::Admin]);
        $path = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $demande = $this->makeDepot(['piece_jointe' => $path]);

        $this->actingAs($accueil)->get(route('depot.piece-jointe', $demande))->assertOk();
    }

    public function test_piece_jointe_is_accessible_to_the_service_it_is_assigned_to(): void
    {
        Storage::fake('local');
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Etat Civil']);
        $path = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $demande = $this->makeDepot(['piece_jointe' => $path, 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $this->actingAs($serviceUser)->get(route('depot.piece-jointe', $demande))->assertOk();
    }

    public function test_piece_jointe_is_forbidden_to_an_unrelated_service(): void
    {
        Storage::fake('local');
        $serviceUser = User::factory()->create(['role' => UserRole::User, 'service' => 'Urbanisme']);
        $path = UploadedFile::fake()->image('scan.jpg')->store('pieces-jointes', 'local');
        $demande = $this->makeDepot(['piece_jointe' => $path, 'statut_circuit' => 'service', 'service_assigne' => 'Etat Civil']);

        $this->actingAs($serviceUser)->get(route('depot.piece-jointe', $demande))->assertForbidden();
    }

    public function test_piece_jointe_returns_404_when_the_file_is_missing(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::Admin]);
        $demande = $this->makeDepot(['piece_jointe' => null]);

        $this->actingAs($accueil)->get(route('depot.piece-jointe', $demande))->assertNotFound();
    }
}
