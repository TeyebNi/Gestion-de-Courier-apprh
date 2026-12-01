<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CourrierDepart;
use App\Models\DemandeHistorique;
use App\Models\Orientation;
use App\Models\Tabdepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tableau de bord : chaque élément cliquable mène à la liste exacte qu'il
 * compte (filtrée), et la liste dit quel filtre est appliqué.
 */
class TableauDeBordTest extends TestCase
{
    use RefreshDatabase;

    private function courrier(string $ref, array $attrs = []): Tabdepot
    {
        return Tabdepot::create($attrs + ['reference' => $ref, 'origine' => 'interne', 'daterecp' => now()->format('Y-m-d')]);
    }

    private function vieillir(Tabdepot $c, int $jours): void
    {
        DB::table('tabdepot')->where('id', $c->id)->update(['created_at' => now()->subDays($jours), 'daterecp' => now()->subDays($jours)->format('Y-m-d')]);
        $h = DemandeHistorique::create(['tabdepot_id' => $c->id, 'vers_statut' => $c->statut_circuit ?? 'accueil']);
        DB::table('demande_historiques')->where('id', $h->id)->update(['created_at' => now()->subDays($jours)]);
    }

    public function test_the_dashboard_shows_the_current_time(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::User]))->get('/')
            ->assertOk()->assertSee('id="dashClock"', false);
    }

    public function test_accueil_tiles_link_to_exactly_what_they_count(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $html = $this->actingAs($accueil)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString(e(route('depot.index', ['periode' => 'jour'])), $html);
        $this->assertStringContainsString(e(route('depot.index', ['periode' => 'semaine'])), $html);
        $this->assertStringContainsString(e(route('depot.index', ['statut' => 'accueil'])), $html);
        $this->assertStringContainsString(e(route('depart.index', ['mois' => now()->format('Y-m')])), $html);
    }

    public function test_en_attente_d_envoi_shows_only_the_courriers_still_at_accueil(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $this->courrier('ICI-ACCUEIL');
        $this->courrier('DEJA-PARTI', ['statut_circuit' => 'fatou']);

        $this->actingAs($accueil)->get(route('depot.index', ['statut' => 'accueil']))
            ->assertOk()->assertSee('ICI-ACCUEIL')->assertDontSee('DEJA-PARTI');
    }

    public function test_today_and_week_filters(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $this->courrier('AUJOURDHUI');
        $vieux = $this->courrier('IL-Y-A-UN-MOIS');
        $this->vieillir($vieux, 30);

        $this->actingAs($accueil)->get(route('depot.index', ['periode' => 'jour']))
            ->assertOk()->assertSee('AUJOURDHUI')->assertDontSee('IL-Y-A-UN-MOIS')
            ->assertSee("Déposés aujourd'hui")->assertSee('Tout afficher');
        $this->actingAs($accueil)->get(route('depot.index', ['periode' => 'semaine']))
            ->assertOk()->assertSee('AUJOURDHUI')->assertDontSee('IL-Y-A-UN-MOIS');
    }

    public function test_overdue_filter_lists_only_overdue_courriers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $retard = $this->courrier('EN-RETARD', ['statut_circuit' => 'fatou']);
        $this->vieillir($retard, Tabdepot::JOURS_EN_RETARD + 2);
        $this->courrier('RECENT', ['statut_circuit' => 'fatou']);

        $this->actingAs($admin)->get(route('depot.index', ['retard' => 1]))
            ->assertOk()->assertSee('EN-RETARD')->assertDontSee('RECENT');
        $this->actingAs($admin)->get('/')->assertSee(e(route('depot.index', ['retard' => 1])), false);
    }

    public function test_workload_bars_open_the_courriers_of_that_recipient(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        Orientation::create(['name' => 'Service Foncier']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Service Foncier', 'service' => 'Chef de Service — Service Foncier']);
        $this->courrier('CHEZ-FONCIER', ['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Service Foncier']);
        $this->courrier('CHEZ-AUTRE', ['statut_circuit' => 'service', 'destination_type' => 'service', 'service_assigne' => 'Service Technique']);

        $url = route('depot.index', ['statut' => 'en_cours', 'destinataire' => 'Service Foncier']);
        $this->actingAs($admin)->get('/')->assertSee(e($url), false);
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('CHEZ-FONCIER')->assertDontSee('CHEZ-AUTRE');
    }

    public function test_resolution_and_month_filters(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->courrier('TRAITE', ['statut_circuit' => 'cloture', 'resolution_service' => 'traiter']);
        $this->courrier('CLASSE', ['statut_circuit' => 'cloture', 'resolution_service' => 'classer']);
        $ancien = $this->courrier('MOIS-DERNIER');
        $this->vieillir($ancien, 40);

        $this->actingAs($admin)->get(route('depot.index', ['statut' => 'cloture', 'resolution' => 'traiter']))
            ->assertOk()->assertSee('TRAITE')->assertDontSee('CLASSE');
        $this->actingAs($admin)->get(route('depot.index', ['mois' => now()->format('Y-m')]))
            ->assertOk()->assertSee('TRAITE')->assertDontSee('MOIS-DERNIER');
    }

    public function test_service_overdue_and_closed_this_month_filters(): void
    {
        Orientation::create(['name' => 'Etat Civil']);
        $chef = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Etat Civil', 'service' => 'Chef de Service — Etat Civil']);
        $base = ['destination_type' => 'service', 'service_assigne' => 'Etat Civil'];
        $retard = $this->courrier('SVC-RETARD', $base + ['statut_circuit' => 'service']);
        $this->vieillir($retard, Tabdepot::JOURS_EN_RETARD + 1);
        $this->courrier('SVC-RECENT', $base + ['statut_circuit' => 'service']);
        $this->courrier('SVC-CLOS', $base + ['statut_circuit' => 'cloture', 'resolution_service' => 'traiter', 'cloture_le' => now()]);

        $this->actingAs($chef)->get(route('circuit.service.index', ['retard' => 1]))
            ->assertOk()->assertSee('SVC-RETARD')->assertDontSee('SVC-RECENT')->assertDontSee('SVC-CLOS');
        $this->actingAs($chef)->get(route('circuit.service.index', ['cloture' => 'mois']))
            ->assertOk()->assertSee('SVC-CLOS')->assertDontSee('SVC-RETARD')->assertDontSee('SVC-RECENT');
        $this->actingAs($chef)->get('/')->assertSee(e(route('circuit.service.index', ['retard' => 1])), false);
    }

    public function test_cabinet_overdue_tile_opens_only_overdue_waiting_courriers(): void
    {
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $vieux = $this->courrier('CAB-RETARD', ['statut_circuit' => 'fatou']);
        $this->vieillir($vieux, Tabdepot::JOURS_EN_RETARD + 1);
        $this->courrier('CAB-RECENT', ['statut_circuit' => 'fatou']);

        $this->actingAs($cabinet)->get(route('circuit.fatou.index', ['retard' => 1]))
            ->assertOk()->assertSee('CAB-RETARD')->assertDontSee('CAB-RECENT');
    }

    public function test_departure_tile_opens_this_month_departures(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        CourrierDepart::create(['reference' => 'D-001', 'date_envoi' => now(), 'destinataire' => 'Wali', 'objet' => 'Ce mois']);
        CourrierDepart::create(['reference' => 'D-002', 'date_envoi' => now()->subMonths(2), 'destinataire' => 'Hakem', 'objet' => 'Ancien']);

        $this->actingAs($accueil)->get(route('depart.index', ['mois' => now()->format('Y-m')]))
            ->assertOk()->assertSee('D-001')->assertDontSee('D-002');
    }

    public function test_excel_export_keeps_the_dashboard_filter(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);
        $this->courrier('EXPORT-ACCUEIL');
        $this->courrier('EXPORT-CABINET', ['statut_circuit' => 'fatou']);

        $csv = $this->actingAs($accueil)->get(route('depot.export', ['statut' => 'accueil']))->streamedContent();
        $this->assertStringContainsString('EXPORT-ACCUEIL', $csv);
        $this->assertStringNotContainsString('EXPORT-CABINET', $csv);
    }
}
