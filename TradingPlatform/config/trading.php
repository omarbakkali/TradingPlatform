<?php

return [
    // Taux fixe de simulation : 1 USDT = x MAD
    'usdt_mad' => (float) env('USDT_MAD_RATE', 10),
    // Certificats CA (utile sous XAMPP/Windows), vide = réglage de PHP
    'ca_file' => env('SCRAPER_CA_FILE'),
];
