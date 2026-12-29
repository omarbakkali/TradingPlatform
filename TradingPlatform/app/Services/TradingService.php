<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Order;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class TradingService
{
    public function __construct(private BinanceService $binance) {}

    /**
     * Ordre à cours limité (simulation) : exécuté au prix du marché si la
     * limite le permet et si les fonds / quantités suffisent, sinon en attente.
     */
    public function createOrder(array $data): Order
    {
        $asset = Asset::findOrFail($data['asset_id']);
        $market = $this->marketPrice($asset);
        $userId = auth()->id();
        Wallet::firstOrCreate(['user_id' => $userId]);

        return DB::transaction(function () use ($data, $asset, $market, $userId) {
            // Verrou : empêche deux ordres simultanés de dépenser le même solde.
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $order = new Order([
                'user_id' => $userId,
                'asset_id' => $asset->id,
                'type' => $data['type'],
                'quantity' => $data['quantity'],
                'price' => $data['price'],
                'status' => 'pending',
            ]);

            $buy = $data['type'] === 'buy';

            if ($market !== null && ($buy ? $data['price'] >= $market : $data['price'] <= $market)) {
                $rate = $asset->exchange === 'Binance' ? config('trading.usdt_mad') : 1;
                $total = round($data['quantity'] * $market * $rate, 2);
                $held = Order::where(['user_id' => $userId, 'asset_id' => $asset->id, 'status' => 'executed'])
                    ->get()
                    ->sum(fn ($o) => $o->type === 'buy' ? (float) $o->quantity : -(float) $o->quantity);

                $possible = $buy
                    ? (float) $wallet->balance >= $total
                    : round($held, 4) >= (float) $data['quantity'];

                if ($possible && $total > 0) {
                    $buy ? $wallet->decrement('balance', $total) : $wallet->increment('balance', $total);
                    $order->price = round($market, 4);
                    $order->status = 'executed';
                }
            }

            $order->save();

            return $order;
        });
    }

    private function marketPrice(Asset $asset): ?float
    {
        if ($asset->exchange === 'Binance') {
            try {
                return $this->binance->getPrice($asset->symbol)['price'];
            } catch (\Throwable $e) {
                return null; // jamais d'exécution sur un prix crypto périmé
            }
        }

        $price = $asset->prices()->latest('captured_at')->value('price');

        return $price === null ? null : (float) $price;
    }
}
