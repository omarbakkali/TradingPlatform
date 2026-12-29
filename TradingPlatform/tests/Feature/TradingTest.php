<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_import_and_wallet_page(): void
    {
        $this->seed();
        $this->artisan('market:import-casablanca', ['file' => database_path('casablanca_exemple.csv')])->assertSuccessful();
        $this->assertEquals(101.5, Asset::where('symbol', 'IAM')->first()->prices()->latest('id')->value('price'));
        $this->actingAs(User::factory()->create())->get('/wallet')->assertOk()->assertSee('My positions');
    }

    public function test_deposit_buy_sell_and_cancel(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $id = Asset::where('symbol', 'IAM')->value('id');
        $order = fn ($type, $qty, $price) => $this->actingAs($user)->post('/trading/orders', [
            'asset_id' => $id, 'type' => $type, 'quantity' => $qty, 'price' => $price,
        ])->assertRedirect();

        $this->actingAs($user)->post('/wallet/deposit', ['amount' => 1000]);
        $order('sell', 1, 100);  // rien à vendre : en attente
        $order('buy', 5, 120);   // exécuté à 100
        $order('buy', 50, 100);  // solde insuffisant : en attente
        $order('sell', 2, 90);   // exécuté à 100

        $this->assertEquals(700, $user->wallet()->first()->balance);
        $this->assertSame(['pending', 'executed', 'pending', 'executed'], Order::orderBy('id')->pluck('status')->all());

        $pending = Order::where('status', 'pending')->first();
        $this->actingAs(User::factory()->create())->patch("/trading/orders/{$pending->id}/cancel")->assertForbidden();
        $this->actingAs($user)->patch("/trading/orders/{$pending->id}/cancel");
        $this->assertSame('cancelled', $pending->fresh()->status);
    }
}
