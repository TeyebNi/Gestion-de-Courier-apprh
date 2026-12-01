<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CourrierCopie;
use App\Models\CourrierDepart;
use App\Models\DemandeHistorique;
use App\Models\Orientation;
use App\Models\PieceJointe;
use App\Models\ServiceNotification;
use App\Models\Tabdepot;
use App\Models\User;
use App\Models\UserAuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Courrier départ, suite donnée par le destinataire, copies pour information,
 * documents multiples, mon compte, rappels de retard et rapport mensuel.
 */
class BureauOrdreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function accueil(): User
    {
        return User::factory()->create(['role' => UserRole::User]);
    }

    private function cabinet(): User
    {
        return User::factory()->create(['role' => UserRole::Fatou]);
    }

    /** Service « Etat Civil » avec son Chef de Service (qui reçoit ses courriers). */
    private function chefEtatCivil(): User
    {
        Orientation::firstOrCreate(['name' => 'Etat Civil']);

        return User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Etat Civil', 'service' => 'Chef de Service — Etat Civil']);
    }

    private function courrierChezEtatCivil(array $attrs = []): Tabdepot
    {
        return Tabdepot::create($attrs + [
            'reference' => '001', 'origine' => 'interne', 'daterecp' => now()->format('Y-m-d'),
            'statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Etat Civil',
        ]);
    }

    // ---- Suite donnée et réponse jointe à la clôture ----

    public function test_closing_saves_the_note_the_closing_date_and_the_reply_documents(): void
    {
        $chef = $this->chefEtatCivil();
        $courrier = $this->courrierChezEtatCivil();

        $this->actingAs($chef)->post("/circuit/{$courrier->id}/cloturer", [
            'resolution' => 'traiter',
            'note_service' => 'Attestation délivrée au demandeur.',
            'reponses' => [UploadedFile::fake()->create('reponse.pdf', 50, 'application/pdf')],
        ])->assertRedirect();

        $courrier->refresh();
        $this->assertSame('cloture', $courrier->statut_circuit);
        $this->assertSame('Attestation délivrée au demandeur.', $courrier->note_service);
        $this->assertNotNull($courrier->cloture_le);

        $piece = $courrier->piecesJointes()->sole();
        $this->assertSame('reponse', $piece->categorie);
        $this->assertSame('reponse.pdf', $piece->nom_original);
        Storage::disk('local')->assertExists($piece->chemin);

        $this->assertStringContainsString('Suite donnée : Attestation délivrée', $courrier->historiques()->first()->commentaire);

        $this->actingAs($chef)->get("/circuit/{$courrier->id}/historique")
            ->assertOk()->assertSee('Attestation délivrée au demandeur.')->assertSee('reponse.pdf');
    }

    public function test_closing_without_a_note_still_works(): void
    {
        $chef = $this->chefEtatCivil();
        $courrier = $this->courrierChezEtatCivil();

        $this->actingAs($chef)->post("/circuit/{$courrier->id}/cloturer", ['resolution' => 'classer'])->assertRedirect();

        $this->assertSame('cloture', $courrier->fresh()->statut_circuit);
        $this->assertNull($courrier->fresh()->note_service);
    }

    public function test_a_reply_document_must_be_an_allowed_file_type(): void
    {
        $chef = $this->chefEtatCivil();
        $courrier = $this->courrierChezEtatCivil();

        $this->actingAs($chef)->post("/circuit/{$courrier->id}/cloturer", [
            'resolution' => 'traiter',
            'reponses' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertSessionHasErrors('reponses.0');

        $this->assertSame('service', $courrier->fresh()->statut_circuit);
    }

    // ---- Copies pour information ----

    public function test_cabinet_can_send_copies_for_information_which_notify_and_grant_read_access(): void
    {
        $this->chefEtatCivil();
        Orientation::create(['name' => 'Service Finances']);
        $chefFinances = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Finances', 'service' => 'Chef de Service — Service Finances']);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'ordre' => 1, 'service' => '1er Adjoint au Maire']);
        $courrier = Tabdepot::create(['reference' => '010', 'origine' => 'interne', 'daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);

        $this->actingAs($this->cabinet())->post("/circuit/{$courrier->id}/decider", [
            'remarque_maire' => 'À traiter.',
            'destination_category' => 'service',
            'destination_value' => 'Etat Civil',
            'copies' => ['Service Finances', '1er Adjoint au Maire', 'Etat Civil'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Le destinataire principal n'est pas doublé en copie.
        $this->assertEqualsCanonicalizing(['Service Finances', '1er Adjoint au Maire'], CourrierCopie::pluck('destinataire')->all());
        $this->assertTrue(ServiceNotification::where('service', '1er Adjoint au Maire')->where('message', 'like', '%copie%')->exists());

        // Lecture seule : consulter oui (annotations comprises), clôturer non.
        $this->actingAs($adjoint)->get("/circuit/{$courrier->id}/historique")->assertOk()->assertSee('À traiter.');
        $this->actingAs($chefFinances)->get('/circuit/service')->assertOk()->assertSee('Reçus en copie');
        $this->actingAs($adjoint)->post("/circuit/{$courrier->id}/cloturer", ['resolution' => 'traiter'])->assertForbidden();
    }

    public function test_copies_are_refused_for_an_external_courrier_or_an_unknown_recipient(): void
    {
        $this->chefEtatCivil();
        $cabinet = $this->cabinet();
        $externe = Tabdepot::create(['reference' => '011', 'origine' => 'externe', 'daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);
        $interne = Tabdepot::create(['reference' => '012', 'origine' => 'interne', 'daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);

        $this->actingAs($cabinet)->post("/circuit/{$externe->id}/decider", [
            'remarque_maire' => 'Vu.', 'copies' => ['Etat Civil'],
        ])->assertSessionHasErrors('copies');

        $this->actingAs($cabinet)->post("/circuit/{$interne->id}/decider", [
            'remarque_maire' => 'Vu.', 'copies' => ['Service Inventé'],
        ])->assertSessionHasErrors('copies');

        $this->assertSame(0, CourrierCopie::count());
        $this->assertSame('fatou', $interne->fresh()->statut_circuit);
    }

    public function test_an_unrelated_service_cannot_open_a_courrier_or_its_documents(): void
    {
        $this->chefEtatCivil();
        Orientation::create(['name' => 'Service Finances']);
        $autre = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Finances', 'service' => 'Chef de Service — Service Finances']);
        $courrier = $this->courrierChezEtatCivil();
        PieceJointe::enregistrer($courrier, [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')], 'original');
        $piece = $courrier->piecesJointes()->sole();

        $this->actingAs($autre)->get("/circuit/{$courrier->id}/historique")->assertForbidden();
        $this->actingAs($autre)->get("/pieces-jointes/{$piece->id}")->assertForbidden();
    }

    // ---- Documents multiples au dépôt ----

    public function test_accueil_can_attach_several_documents_and_remove_one_while_at_accueil(): void
    {
        $accueil = $this->accueil();

        $this->actingAs($accueil)->post('/depot', [
            'origine' => 'externe',
            'objet' => 'Dossier complet',
            'autres_pieces' => [
                UploadedFile::fake()->create('cni.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->image('plan.jpg'),
            ],
        ])->assertRedirect();

        $courrier = Tabdepot::where('objet', 'Dossier complet')->sole();
        $this->assertSame(2, $courrier->piecesJointes()->count());
        $this->assertSame(2, $courrier->nombreDocuments());

        $piece = $courrier->piecesJointes()->first();
        $this->actingAs($accueil)->get("/pieces-jointes/{$piece->id}")->assertOk();

        $this->actingAs($accueil)->delete("/pieces-jointes/{$piece->id}")->assertRedirect();
        $this->assertSame(1, $courrier->piecesJointes()->count());
        Storage::disk('local')->assertMissing($piece->chemin);

        // Une fois le courrier parti au Cabinet, ses documents ne se retirent plus.
        $courrier->update(['statut_circuit' => 'fatou']);
        $reste = $courrier->piecesJointes()->sole();
        $this->actingAs($accueil)->delete("/pieces-jointes/{$reste->id}")->assertForbidden();
    }

    public function test_too_many_documents_are_refused(): void
    {
        $fichiers = array_map(fn ($i) => UploadedFile::fake()->create("f{$i}.pdf", 1, 'application/pdf'), range(1, PieceJointe::NOMBRE_MAX + 1));

        $this->actingAs($this->accueil())->post('/depot', ['origine' => 'externe', 'autres_pieces' => $fichiers])
            ->assertSessionHasErrors('autres_pieces');
        $this->assertSame(0, Tabdepot::count());
    }

    // ---- Mon compte ----

    public function test_a_user_can_change_their_own_password(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'password' => Hash::make('ancien-mdp')]);

        $this->actingAs($user)->get('/mon-compte')->assertOk()->assertSee($user->email);

        $this->actingAs($user)->put('/mon-compte/mot-de-passe', [
            'current_password' => 'ancien-mdp',
            'password' => 'nouveau-mdp-2026',
            'password_confirmation' => 'nouveau-mdp-2026',
        ])->assertRedirect('/mon-compte')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveau-mdp-2026', $user->fresh()->password));
        $this->assertTrue(UserAuditLog::where('target_user_id', $user->id)->where('action', 'password_changed')->exists());
    }

    public function test_changing_the_password_requires_the_current_one_and_a_confirmation(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'password' => Hash::make('ancien-mdp')]);

        $this->actingAs($user)->put('/mon-compte/mot-de-passe', [
            'current_password' => 'mauvais',
            'password' => 'nouveau-mdp-2026',
            'password_confirmation' => 'nouveau-mdp-2026',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/mon-compte/mot-de-passe', [
            'current_password' => 'ancien-mdp',
            'password' => 'nouveau-mdp-2026',
            'password_confirmation' => 'autre-chose',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('ancien-mdp', $user->fresh()->password));
    }

    // ---- Courrier départ ----

    public function test_accueil_registers_an_outgoing_courrier_with_its_own_numbering_and_reply_link(): void
    {
        $accueil = $this->accueil();
        $arrivee = Tabdepot::create(['reference' => '045', 'daterecp' => now()->format('Y-m-d')]);

        $this->actingAs($accueil)->post('/courrier-depart', [
            'date_envoi' => now()->format('Y-m-d'),
            'destinataire' => 'Wali du Trarza',
            'objet' => 'Réponse à la demande de raccordement',
            'mode_envoi' => 'porteur',
            'reference_arrivee' => '045',
            'pieces' => [UploadedFile::fake()->create('lettre.pdf', 30, 'application/pdf')],
        ])->assertRedirect('/courrier-depart')->assertSessionHasNoErrors();

        $depart = CourrierDepart::sole();
        $this->assertSame('D-001', $depart->reference);
        $this->assertSame($arrivee->id, $depart->tabdepot_id);
        $this->assertSame(1, $depart->piecesJointes()->count());

        $this->actingAs($accueil)->get('/courrier-depart')->assertOk()->assertSee('D-001')->assertSee('Wali du Trarza');
        $this->actingAs($accueil)->get("/circuit/{$arrivee->id}/historique")->assertOk()->assertSee('D-001');
        $this->actingAs($accueil)->get('/courrier-depart/export')->assertOk();
    }

    public function test_an_outgoing_courrier_needs_a_recipient_an_object_and_a_known_arrival_code(): void
    {
        $accueil = $this->accueil();

        $this->actingAs($accueil)->post('/courrier-depart', ['date_envoi' => now()->format('Y-m-d')])
            ->assertSessionHasErrors(['destinataire', 'objet']);

        $this->actingAs($accueil)->post('/courrier-depart', [
            'date_envoi' => now()->format('Y-m-d'), 'destinataire' => 'X', 'objet' => 'Y', 'reference_arrivee' => '999',
        ])->assertSessionHasErrors('reference_arrivee');

        $this->actingAs($accueil)->post('/courrier-depart', [
            'date_envoi' => now()->addDay()->format('Y-m-d'), 'destinataire' => 'X', 'objet' => 'Y',
        ])->assertSessionHasErrors('date_envoi');

        $this->assertSame(0, CourrierDepart::count());
    }

    public function test_outgoing_register_access_and_deletion_rights(): void
    {
        $chef = $this->chefEtatCivil();
        $depart = CourrierDepart::create(['reference' => 'D-001', 'date_envoi' => now(), 'destinataire' => 'X', 'objet' => 'Y']);

        $this->actingAs($chef)->get('/courrier-depart')->assertForbidden();
        $this->actingAs($this->cabinet())->get('/courrier-depart')->assertOk();

        $this->actingAs($this->accueil())->delete("/courrier-depart/{$depart->id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->delete("/courrier-depart/{$depart->id}")->assertRedirect();
        $this->assertSoftDeleted($depart);
    }

    public function test_an_outgoing_courrier_can_be_edited(): void
    {
        $accueil = $this->accueil();
        $depart = CourrierDepart::create(['reference' => 'D-001', 'date_envoi' => now(), 'destinataire' => 'X', 'objet' => 'Y']);

        $this->actingAs($accueil)->put("/courrier-depart/{$depart->id}", [
            'date_envoi' => now()->format('Y-m-d'), 'destinataire' => 'Hakem', 'objet' => 'Objet corrigé',
        ])->assertRedirect();

        $this->assertSame('Hakem', $depart->fresh()->destinataire);
        $this->assertSame('D-001', $depart->fresh()->reference);
    }

    // ---- Rappels de retard ----

    private function vieillir(Tabdepot $courrier, int $jours): void
    {
        DB::table('tabdepot')->where('id', $courrier->id)->update(['created_at' => now()->subDays($jours)]);
        $h = DemandeHistorique::create(['tabdepot_id' => $courrier->id, 'de_statut' => 'fatou', 'vers_statut' => $courrier->statut_circuit]);
        DB::table('demande_historiques')->where('id', $h->id)->update(['created_at' => now()->subDays($jours)]);
    }

    public function test_overdue_courriers_trigger_one_reminder_per_week(): void
    {
        $enRetard = $this->courrierChezEtatCivil(['reference' => 'VIEUX']);
        $this->vieillir($enRetard, Tabdepot::JOURS_EN_RETARD + 3);
        $recent = $this->courrierChezEtatCivil(['reference' => 'RECENT']);
        $this->vieillir($recent, 2);

        $this->artisan('courrier:rappels-retard')->assertSuccessful();
        $this->artisan('courrier:rappels-retard')->assertSuccessful();

        $rappels = ServiceNotification::where('message', 'like', 'Rappel : %')->get();
        $this->assertCount(1, $rappels);
        $this->assertSame('Etat Civil', $rappels[0]->service);
        $this->assertStringContainsString('VIEUX', $rappels[0]->message);
    }

    public function test_the_overdue_scope_ignores_simple_notes(): void
    {
        $courrier = $this->courrierChezEtatCivil();
        $this->vieillir($courrier, Tabdepot::JOURS_EN_RETARD + 1);
        DemandeHistorique::create(['tabdepot_id' => $courrier->id, 'de_statut' => 'service', 'vers_statut' => 'service', 'commentaire' => 'Note']);

        $this->assertSame(1, Tabdepot::enRetard()->count());

        $courrier->update(['statut_circuit' => 'cloture']);
        $this->assertSame(0, Tabdepot::enRetard()->count());
    }

    public function test_the_reminder_task_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('courrier:rappels-retard')->assertSuccessful();
    }

    // ---- Rapport mensuel ----

    public function test_cabinet_sees_the_monthly_report_and_can_print_it_as_pdf(): void
    {
        $chef = $this->chefEtatCivil();
        $courrier = $this->courrierChezEtatCivil();
        $this->actingAs($chef)->post("/circuit/{$courrier->id}/cloturer", ['resolution' => 'traiter']);
        CourrierDepart::create(['reference' => 'D-001', 'date_envoi' => now(), 'destinataire' => 'X', 'objet' => 'Y']);

        $cabinet = $this->cabinet();
        $this->actingAs($cabinet)->get('/rapports')->assertOk()
            ->assertSee('Rapport d')
            ->assertSee('Chef de Service — Service Etat Civil')
            ->assertSee('Traitée');

        $pdf = $this->actingAs($cabinet)->get('/rapports/pdf?mois=' . now()->format('Y-m'));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
    }

    public function test_accueil_sees_the_report_but_services_do_not(): void
    {
        $this->actingAs($this->accueil())->get('/rapports')->assertOk();
        $this->actingAs($this->accueil())->get('/rapports/pdf')->assertOk();

        $chef = $this->chefEtatCivil();
        $this->actingAs($chef)->get('/rapports')->assertForbidden();
        $this->actingAs($chef)->get('/rapports/pdf')->assertForbidden();
    }

    public function test_the_report_pdf_has_the_official_header(): void
    {
        $html = view('rapports.pdf', (fn () => $this->donnees(now()->startOfMonth()))->call(new \App\Http\Controllers\RapportController))->render();

        $this->assertStringContainsString('République Islamique de Mauritanie', $html);
        $this->assertStringContainsString('الجمهورية الإسلامية الموريتانية', $html);
        $this->assertStringContainsString('logo-tvz.png', $html);
    }
}
