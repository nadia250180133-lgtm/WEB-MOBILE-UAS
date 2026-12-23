<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetsPaySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_access_all_dashboard_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/admin/login', [
            'email' => 'admin@letspay.com',
            'password' => 'admin123',
        ]);

        $response->assertRedirect('/admin/dashboard');

        $this->get('/admin/dashboard')->assertStatus(200)->assertSee("LET'S PAY");
        $this->get('/admin/users')->assertStatus(200)->assertSee('Nadia');
        $this->get('/admin/transactions')->assertStatus(200)->assertSee('FT262GP1001');
        $this->get('/admin/notifications')->assertStatus(200)->assertSee('Cashback/Reward');
        $this->get('/admin/api-docs')->assertStatus(200)->assertSee('/api/transactions/transfer');
    }

    public function test_flutter_api_auth_profile_balance_and_admin_sync(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Register from Flutter
        $reg = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'nik' => '3273011234567890',
            'email' => 'budi@gmail.com',
            'phone' => '081998877665',
            'password' => 'rahasia123',
            'pin' => '54321',
        ]);
        $reg->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.pin')
            ->assertJsonPath('user.hasPin', true);

        $token = $reg->json('token');
        $this->assertNotEmpty($token);

        // 2. Login via email & verify password never exposed
        $login = $this->postJson('/api/auth/login', [
            'identifier' => 'budi@gmail.com',
            'password' => 'rahasia123',
        ]);
        $login->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.pin');

        // 3. Get Profile & Update Profile
        $this->withToken($token)->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('user.name', 'Budi Santoso')
            ->assertJsonPath('user.nik', '3273011234567890');

        $this->withToken($token)->putJson('/api/profile', [
            'name' => 'Budi Santoso Updated',
            'nik' => '3273019999999999',
            'phone' => '081998877000',
        ])->assertStatus(200)
            ->assertJsonPath('user.name', 'Budi Santoso Updated')
            ->assertJsonPath('user.nik', '3273019999999999')
            ->assertJsonPath('user.phone', '081998877000');

        // 4. Get Balance
        $this->withToken($token)->getJson('/api/balance')
            ->assertStatus(200)
            ->assertJsonPath('balance', 12500000);

        // 5. Verify PIN & Update PIN
        $this->withToken($token)->postJson('/api/auth/verify-pin', ['pin' => '54321'])
            ->assertStatus(200)
            ->assertJsonPath('valid', true);

        $this->withToken($token)->putJson('/api/auth/pin', ['pin' => '99999'])
            ->assertStatus(200)
            ->assertJsonPath('user.hasPin', true);

        $this->withToken($token)->postJson('/api/auth/verify-pin', ['pin' => '99999'])
            ->assertStatus(200)
            ->assertJsonPath('valid', true);

        // 6. Admin tops up Budi's balance & sends broadcast promo
        $admin = User::where('email', 'admin@letspay.com')->firstOrFail();
        $budi = User::where('email', 'budi@gmail.com')->firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/users/{$budi->id}/adjust-balance", [
                'type' => 'topup',
                'amount' => 500000,
                'notes' => 'Bonus UAS',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/admin/notifications', [
                'title' => 'Promo Akhir Tahun',
                'description' => 'Gratis biaya admin transfer hari ini!',
                'category' => 'promo',
            ])
            ->assertRedirect();

        // 7. Flutter fetches /api/auth/me & /api/notifications -> sees Admin updates!
        $this->app['auth']->forgetGuards();
        $me = $this->withToken($token)->getJson('/api/auth/me');
        $me->assertStatus(200)->assertJsonPath('user.balance', 13000000);

        $notifs = $this->withToken($token)->getJson('/api/notifications');
        $notifs->assertStatus(200)
            ->assertSee('Top Up Saldo Berhasil')
            ->assertSee('Promo Akhir Tahun');
    }

    public function test_all_feature_transactions_idempotency_and_user_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $nadia = User::where('email', 'nadia@gmail.com')->firstOrFail();
        $raffi = User::where('email', 'raffiahmad@gmail.com')->firstOrFail();
        $nadiaInitial = (int) $nadia->balance;
        $raffiInitial = (int) $raffi->balance;

        $nadiaToken = $this->postJson('/api/auth/login', [
            'identifier' => 'nadia@gmail.com',
            'password' => 'password',
        ])->assertStatus(200)->json('token');

        $raffiToken = $this->postJson('/api/auth/login', [
            'identifier' => 'raffiahmad@gmail.com',
            'password' => 'password',
        ])->assertStatus(200)->json('token');

        // 1. Transfer Sesama (Nadia -> Raffi)
        $trf = $this->withToken($nadiaToken)->postJson('/api/transactions/transfer', [
            'transferMode' => 'sesama',
            'provider' => "LET'S PAY",
            'recipientName' => 'Raffi Ahmad',
            'accountNumber' => $raffi->account_number,
            'amount' => 100000,
            'adminFee' => 0,
            'transactionNumber' => 'FT262IDEMPOTENT1',
            'pin' => '12345',
        ]);
        $trf->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('balance', $nadiaInitial - 100000);

        $this->assertEquals($raffiInitial + 100000, (float) $raffi->fresh()->balance);

        // 2. Duplicate transactionNumber must NOT deduct balance again
        $dup = $this->withToken($nadiaToken)->postJson('/api/transactions/transfer', [
            'transferMode' => 'sesama',
            'provider' => "LET'S PAY",
            'recipientName' => 'Raffi Ahmad',
            'accountNumber' => $raffi->account_number,
            'amount' => 100000,
            'adminFee' => 0,
            'transactionNumber' => 'FT262IDEMPOTENT1',
            'pin' => '12345',
        ]);
        $dup->assertStatus(200)
            ->assertJsonPath('balance', $nadiaInitial - 100000);
        $this->assertEquals($raffiInitial + 100000, (float) $raffi->fresh()->balance);

        // 3. Top Up E-Wallet
        $this->withToken($nadiaToken)->postJson('/api/transactions/topup', [
            'provider' => 'GoPay',
            'phoneNumber' => '085678901234',
            'amount' => 50000,
        ])->assertStatus(201)
            ->assertJsonPath('balance', $nadiaInitial - 150000);

        // 4. Virtual Account
        $this->withToken($nadiaToken)->postJson('/api/transactions/virtual-account', [
            'provider' => 'Shopee VA',
            'institutionName' => 'Shopee Indonesia',
            'vaNumber' => '8808085678901234',
            'amount' => 75000,
        ])->assertStatus(201)
            ->assertJsonPath('balance', $nadiaInitial - 225000);

        // 5. Pulsa & Paket Data
        $this->withToken($nadiaToken)->postJson('/api/transactions/pulsa-data', [
            'serviceType' => 'pulsa',
            'provider' => 'Telkomsel',
            'phoneNumber' => '081234567890',
            'amount' => 25000,
        ])->assertStatus(201)
            ->assertJsonPath('balance', $nadiaInitial - 250000);

        // 6. PLN Token (must generate 20-digit token in details)
        $pln = $this->withToken($nadiaToken)->postJson('/api/transactions/pln', [
            'serviceType' => 'token',
            'meterNumber' => '531234567890',
            'amount' => 100000,
        ]);
        $pln->assertStatus(201)
            ->assertJsonPath('balance', $nadiaInitial - 350000);
        $this->assertNotEmpty($pln->json('transaction.details.tokenNumber'));

        // 7. BPJS Kesehatan (default adminFee 2500)
        $this->withToken($nadiaToken)->postJson('/api/transactions/bpjs', [
            'participantNumber' => '0001234567890',
            'programName' => 'BPJS Kesehatan',
            'amount' => 150000,
            'adminFee' => 2500,
        ])->assertStatus(201)
            ->assertJsonPath('balance', $nadiaInitial - 502500);

        // 8. Insufficient balance must fail with 422 and NOT alter balance
        $this->withToken($nadiaToken)->postJson('/api/transactions/transfer', [
            'transferMode' => 'bank',
            'bankName' => 'Bank BCA',
            'recipientName' => 'Test',
            'accountNumber' => '9999999999',
            'amount' => 999999999,
        ])->assertStatus(422);
        $this->assertEquals($nadiaInitial - 502500, (float) $nadia->fresh()->balance);

        // 9. User isolation: Raffi cannot access Nadia's PLN transaction
        $nadiaPlnId = $pln->json('transaction.id');
        $this->app['auth']->forgetGuards();
        $this->withToken($raffiToken)->getJson("/api/transactions/{$nadiaPlnId}")
            ->assertStatus(403);
    }
}
