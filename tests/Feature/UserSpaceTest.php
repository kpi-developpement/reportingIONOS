<?php

namespace Tests\Feature;

use App\Models\ExportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSpaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(array $attrs = []): User
    {
        return User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'viewer',
            'is_active' => true,
            'can_kyntus' => true,
            'can_tesseo' => false,
            ...$attrs,
        ]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/exports/choix')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Se connecter');
    }

    public function test_login_then_home(): void
    {
        $this->user();
        $this->post('/login', ['email' => 'test@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));
        $this->get('/exports/choix')->assertOk();
    }

    public function test_inactive_account_is_refused(): void
    {
        $this->user(['is_active' => false]);
        $this->post('/login', ['email' => 'test@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_respects_societe_rights(): void
    {
        $user = $this->user();
        ExportBatch::create([
            'societe' => 'kyntus', 'type' => 'racc', 'original_filename' => 'RACC_M11_2026.csv',
            'row_count' => 10, 'total' => 1000, 'total_brut' => 1200, 'cq' => 100,
            'period_totals' => ['2026-11' => ['total' => 1000, 'total_brut' => 1200]],
        ]);

        \App\Models\SuiviValidation::create([
            'id' => 1, 'societe' => 'kyntus', 'type' => 'RACC', 'annee' => 2026, 'mois' => 11,
            'mt_attachement' => 1000, 'montant_facture' => 800, 'delta_vf' => 90, 'mt_valide_vf' => 890, 'etat' => 'Clos',
        ]);

        $this->actingAs($user)->get('/exports?societe=kyntus')->assertOk()->assertSee('Kyntus')
            ->assertSee('MT validé VF')->assertSee('B2B SAV')->assertSee('"val":890', false);
        $this->actingAs($user)->get('/exports?societe=tesseo')->assertForbidden();
        $this->actingAs($user)->get('/exports?societe=autre')->assertNotFound();
    }
}
