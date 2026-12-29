<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function show(Request $request): View
    {
        $wallet = $request->user()->wallet()->firstOrCreate(
            [],
            ['currency' => 'MAD']
        );

        $positions = $request->user()->orders()->with('asset')
            ->where('status', 'executed')->get()
            ->groupBy('asset.symbol')
            ->map(fn ($orders) => round($orders->sum(
                fn ($o) => $o->type === 'buy' ? (float) $o->quantity : -(float) $o->quantity
            ), 4))
            ->filter();

        return view('wallet.show', compact('wallet', 'positions'));
    }

    public function deposit(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
        ]);

        $request->user()->wallet()->firstOrCreate([])->increment('balance', $data['amount']);

        return redirect()->route('wallet.show')->with('success', 'Deposit added (simulation).');
    }
}
