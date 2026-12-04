<?php

namespace Tests\Feature;

use App\Models\ExportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-test-secret-test-secret-1234';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sync.secret' => self::SECRET]);
    }

    private function payload(array $batches = null, array $users = null): array
    {
        return [
            'export_batches' => $batches ?? [[
                'id' => 7, 'societe' => 'kyntus', 'type' => 'racc', 'original_filename' => 'RACC_M11.csv',
                'row_count' => 3, 'total' => '100.50', 'total_brut' => '120.00', 'materiel' => null,
                'cq' => '98.00', 'mt_facture' => '90.00',
                'period_totals' => '{"2026-11":{"total":100.5,"total_brut":120}}',
                'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
            ]],
            'users' => $users ?? [[
                'id' => 3, 'name' => 'Sara', 'email' => 'sara@example.com', 'password' => Hash::make('secret123'),
                'role' => 'viewer', 'is_active' => true, 'can_kyntus' => true, 'can_tesseo' => false,
                'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
            ]],
        ];
    }

    private function send(array $payload, ?string $secret = null, ?int $time = null)
    {
        $body = json_encode($payload);
        $ts = (string) ($time ?? time());
        $sig = hash_hmac('sha256', $ts.'.'.$body, $secret ?? self::SECRET);

        return $this->call('POST', '/api/sync', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SYNC_TIMESTAMP' => $ts,
            'HTTP_X_SYNC_SIGNATURE' => $sig,
        ], $body);
    }

    public function test_sync_copies_data_and_user_can_log_in(): void
    {
        $this->send($this->payload())->assertOk()->assertJson(['ok' => true, 'export_batches' => 1, 'users' => 1]);

        $this->assertSame('98.00', ExportBatch::find(7)->cq);
        $this->assertSame(100.5, ExportBatch::find(7)->period_totals['2026-11']['total']);

        $this->post('/login', ['email' => 'sara@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_sync_is_a_mirror(): void
    {
        $this->send($this->payload())->assertOk();
        $this->send($this->payload())->assertOk(); // rejouer ne crée pas de doublon
        $this->assertSame(1, ExportBatch::count());

        // Lot supprimé côté interne → supprimé ici ; mise à jour du CQ.
        $p = $this->payload();
        $p['export_batches'][0]['id'] = 8;
        $p['export_batches'][0]['cq'] = '95.00';
        $this->send($p)->assertOk();
        $this->assertNull(ExportBatch::find(7));
        $this->assertSame('95.00', ExportBatch::find(8)->cq);
        $this->assertSame(1, User::count());
    }

    public function test_bad_signature_or_old_timestamp_is_refused(): void
    {
        $this->send($this->payload(), 'wrong-secret-wrong-secret-wrong-secret')->assertUnauthorized();
        $this->send($this->payload(), null, time() - 3600)->assertUnauthorized();
        $this->assertSame(0, ExportBatch::count());
    }

    public function test_empty_user_list_is_refused(): void
    {
        $this->send($this->payload(null, []))->assertUnprocessable();
    }
}
