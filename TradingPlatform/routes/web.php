<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\TradingController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TRADING PLATFORM - DASHBOARD
|--------------------------------------------------------------------------
*/

Route::get('/', [TradingController::class, 'dashboard'])
    ->name('trading.dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/wallet', [WalletController::class, 'show'])
        ->name('wallet.show');
    Route::post('/wallet/deposit', [WalletController::class, 'deposit'])
        ->name('wallet.deposit');
    Route::patch('/trading/orders/{order}/cancel', [TradingController::class, 'cancelOrder'])
        ->name('trading.orders.cancel');
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});

/*
|--------------------------------------------------------------------------
| MARKET DATA ROUTES
|--------------------------------------------------------------------------
*/

// Display market assets
Route::get('/market/assets', [MarketController::class, 'index'])
    ->name('market.assets');

// Retrieve candlestick data from external API
Route::get('/market/klines', [MarketController::class, 'klines'])
    ->name('market.klines');

Route::get('/market/price', [MarketController::class, 'price'])
    ->name('market.price');
// Scrape financial market data
Route::post('/market/scrape', [MarketController::class, 'scrape'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('market.scrape');

/*
|--------------------------------------------------------------------------
| TRADING ORDERS ROUTES
|--------------------------------------------------------------------------
*/

// Create a buy or sell order
Route::post('/trading/orders', [TradingController::class, 'storeOrder'])
    ->middleware('auth')
    ->name('trading.orders.store');

