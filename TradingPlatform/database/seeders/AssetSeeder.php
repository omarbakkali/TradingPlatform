<?php

namespace Database\Seeders;

use App\Models\Asset;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        // Prix de DÉMONSTRATION (pas des cours réels). Casablanca en MAD, Binance en USDT.
        $assets = [
            ['IAM', 'Maroc Telecom', 'Casablanca', 'Télécommunications', 100],
            ['ATW', 'Attijariwafa Bank', 'Casablanca', 'Banques', 500],
            ['BCP', 'Banque Centrale Populaire', 'Casablanca', 'Banques', 300],
            ['BTCUSDT', 'Bitcoin', 'Binance', 'Cryptocurrency', 60000],
            ['ETHUSDT', 'Ethereum', 'Binance', 'Cryptocurrency', 3000],
            ['BNBUSDT', 'BNB', 'Binance', 'Cryptocurrency', 600],
            ['SOLUSDT', 'Solana', 'Binance', 'Cryptocurrency', 150],
        ];

        foreach ($assets as [$symbol, $name, $exchange, $sector, $price]) {
            $asset = Asset::firstOrCreate(
                ['symbol' => $symbol],
                compact('name', 'exchange', 'sector')
            );

            if (! $asset->prices()->exists()) {
                $asset->prices()->create(['price' => $price, 'captured_at' => now()]);
            }
        }
    }
}
