<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Orientation;
use App\Models\Tabdepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Interface en arabe : choix de la langue, traductions, sens de lecture, et
 * données enregistrées qui restent en français.
 */
class LangueArabeTest extends TestCase
{
    use RefreshDatabase;

    public function test_choosing_arabic_sets_a_lasting_cookie_and_comes_back(): void
    {
        $this->from('/login')->get('/langue/ar')
            ->assertRedirect('/login')
            ->assertCookie('langue', 'ar');
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->get('/langue/en')->assertNotFound();
    }

    public function test_the_interface_is_in_arabic_and_right_to_left(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $html = $this->actingAs($accueil)->withCookie('langue', 'ar')->get('/depot')->assertOk()->getContent();

        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('إيداع البريد', $html);   // menu
        $this->assertStringContainsString('تسيير الرسائل', $html);  // titre de page
        $this->assertStringContainsString('href="' . url('/langue/fr') . '"', $html);
    }

    public function test_french_remains_the_default(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $html = $this->actingAs($accueil)->get('/depot')->assertOk()->getContent();

        $this->assertStringContainsString('dir="ltr"', $html);
        $this->assertStringContainsString('Dépôt des Courriers', $html);
        $this->assertStringContainsString('href="' . url('/langue/ar') . '"', $html);
    }

    public function test_the_login_page_offers_arabic(): void
    {
        $this->withCookie('langue', 'ar')->get('/login')->assertOk()
            ->assertSee('تسجيل الدخول')
            ->assertSee('Français');
    }

    public function test_flash_messages_are_translated(): void
    {
        $accueil = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($accueil)->withCookie('langue', 'ar')
            ->post('/depot', ['origine' => 'externe', 'objet' => 'Test'])
            ->assertSessionHas('success', 'تم تسجيل الرسالة 001 بنجاح.');
    }

    public function test_statuses_are_shown_in_arabic_but_stored_in_french(): void
    {
        Orientation::create(['name' => 'Etat Civil']);
        User::factory()->create(['role' => UserRole::User, 'role_kind' => 'chef_service', 'division_of' => 'Etat Civil', 'service' => 'Chef de Service — Etat Civil']);
        $adjoint = User::factory()->create(['role' => UserRole::User, 'role_kind' => 'maire_adjoint', 'ordre' => 2, 'service' => '2e Adjoint au Maire']);
        $cabinet = User::factory()->create(['role' => UserRole::Fatou]);
        $courrier = Tabdepot::create(['reference' => '007', 'origine' => 'interne', 'daterecp' => now()->format('Y-m-d'), 'statut_circuit' => 'fatou']);

        $this->actingAs($cabinet)->withCookie('langue', 'ar')->post("/circuit/{$courrier->id}/decider", [
            'remarque_maire' => 'Vu.',
            'destination_category' => 'maire_adjoint',
            'destination_value' => '2e Adjoint au Maire',
        ])->assertSessionHasNoErrors();

        // L'identifiant de file et l'historique restent en français.
        $courrier->refresh();
        $this->assertSame('2e Adjoint au Maire', $courrier->service_assigne);
        $this->assertStringContainsString('Envoyée vers : 2e Adjoint au Maire', $courrier->historiques()->first()->commentaire);

        // Mais l'affichage est traduit.
        app()->setLocale('ar');
        $this->assertSame('لدى المساعد الثاني للعمدة', $courrier->statutLabelAffiche());
        app()->setLocale('fr');
        $this->assertSame('Chez le 2e Adjoint au Maire', $courrier->statutLabelAffiche());

        $this->actingAs($adjoint)->withCookie('langue', 'ar')->get('/circuit/service')->assertOk()->assertSee('رسائلي');
    }

    public function test_every_page_renders_in_arabic(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $courrier = Tabdepot::create(['reference' => '001', 'daterecp' => now()->format('Y-m-d')]);

        foreach (['/', '/depot', '/depot-corbeille', '/circuit/suivi', '/circuit/fatou', '/circuit/service', "/circuit/{$courrier->id}/historique",
            '/courrier-depart', '/rapports', '/orientation', '/utilisateurs', '/utilisateurs/journal', '/notifications', '/mon-compte'] as $url) {
            $this->actingAs($admin)->withCookie('langue', 'ar')->get($url)->assertOk();
        }

        $pdf = $this->actingAs($admin)->withCookie('langue', 'ar')->get('/rapports/pdf');
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
    }

    public function test_the_arabic_dictionary_is_valid_and_covers_every_literal_key(): void
    {
        $dict = json_decode(file_get_contents(lang_path('ar.json')), true);
        $this->assertIsArray($dict);

        $manquantes = [];
        foreach (['app', 'resources/views'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir)));
            foreach ($it as $f) {
                if (! str_ends_with((string) $f, '.php')) {
                    continue;
                }
                preg_match_all("#__\(\s*'((?:[^'\\\\]|\\\\.)*)'#", file_get_contents($f), $m);
                foreach ($m[1] as $cle) {
                    $cle = str_replace(["\\'", '\\\\'], ["'", '\\'], $cle);
                    if (! isset($dict[$cle])) {
                        $manquantes[] = $cle;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($manquantes)), 'Clés sans traduction arabe dans lang/ar.json');
    }
}
