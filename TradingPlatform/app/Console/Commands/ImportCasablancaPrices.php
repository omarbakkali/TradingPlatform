<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Services\MarketDataService;
use Illuminate\Console\Command;

class ImportCasablancaPrices extends Command
{
    protected $signature = 'market:import-casablanca {file : CSV symbol;price;variation;variation_percent;volume}';

    protected $description = 'Import Casablanca prices from a CSV file';

    public function handle(MarketDataService $marketData): int
    {
        $path = $this->argument('file');

        if (! is_readable($path)) {
            $this->error('File not found.');

            return self::FAILURE;
        }

        $count = 0;

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $number => $line) {
            $row = array_pad(array_map('trim', explode(';', $line)), 5, '0');
            [$symbol, $price, $variation, $percent, $volume] = $row;
            $asset = Asset::where('exchange', 'Casablanca')->where('symbol', $symbol)->first();

            if (! $asset || ! is_numeric($price) || $price <= 0) {
                if ($number > 0) {
                    $this->warn('Line ' . ($number + 1) . ' ignored.');
                }

                continue;
            }

            $marketData->savePrice($asset, (float) $price, (float) $variation, (float) $percent, (float) $volume);
            $count++;
        }

        $this->info("$count price(s) imported.");

        return $count > 0 ? self::SUCCESS : self::FAILURE;
    }
}
