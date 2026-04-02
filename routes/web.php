<?php

use App\Http\Controllers\AuctionController;
use App\Http\Controllers\AutoBidController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\BuyNowController;
use App\Http\Controllers\MyAuctionController;
use App\Http\Controllers\MyBidController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public auction routes
Route::get('/', [AuctionController::class, 'index'])->name('home');
Route::get('/auctions', [AuctionController::class, 'index'])->name('auctions.index');

// Auth-required auction routes (create MUST be before {auction} wildcard)
Route::middleware('auth')->group(function () {
    Route::get('/auctions/create', [AuctionController::class, 'create'])->name('auctions.create');
    Route::post('/auctions', [AuctionController::class, 'store'])->name('auctions.store');
    Route::get('/auctions/{auction}/edit', [AuctionController::class, 'edit'])->name('auctions.edit');
    Route::put('/auctions/{auction}', [AuctionController::class, 'update'])->name('auctions.update');

    Route::post('/auctions/{auction}/bids', [BidController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('bids.store');

    Route::post('/auctions/{auction}/auto-bid', [AutoBidController::class, 'store'])->name('auto-bid.store');
    Route::delete('/auctions/{auction}/auto-bid', [AutoBidController::class, 'destroy'])->name('auto-bid.destroy');

    Route::post('/auctions/{auction}/buy-now', [BuyNowController::class, 'store'])->name('buy-now.store');

    Route::get('/my/bids', [MyBidController::class, 'index'])->name('my.bids');
    Route::get('/my/auctions', [MyAuctionController::class, 'index'])->name('my.auctions');
});

// Public show route (after /auctions/create to avoid wildcard conflict)
Route::get('/auctions/{auction}', [AuctionController::class, 'show'])->name('auctions.show');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

require __DIR__.'/auth.php';
