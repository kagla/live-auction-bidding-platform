<?php

use App\Http\Controllers\Admin\AuctionController as AdminAuctionController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\AutoBidController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\BuyNowController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\MyAuctionController;
use App\Http\Controllers\MyBidController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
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
        ->middleware('throttle:30,1')
        ->name('bids.store');

    Route::post('/auctions/{auction}/auto-bid', [AutoBidController::class, 'store'])->name('auto-bid.store');
    Route::delete('/auctions/{auction}/auto-bid', [AutoBidController::class, 'destroy'])->name('auto-bid.destroy');

    Route::post('/auctions/{auction}/buy-now', [BuyNowController::class, 'store'])->name('buy-now.store');

    Route::post('/auctions/{auction}/questions', [QuestionController::class, 'store'])->name('questions.store');
    Route::post('/questions/{auctionQuestion}/answer', [QuestionController::class, 'answer'])->name('questions.answer');

    Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
    Route::post('/inquiries', [InquiryController::class, 'store'])->name('inquiries.store');
    Route::get('/inquiries/{inquiry}', [InquiryController::class, 'show'])->name('inquiries.show');
    Route::post('/inquiries/{inquiry}/messages', [InquiryController::class, 'sendMessage'])->name('inquiries.messages');

    Route::get('/my/bids', [MyBidController::class, 'index'])->name('my.bids');
    Route::get('/my/auctions', [MyAuctionController::class, 'index'])->name('my.auctions');

    Route::get('/payments/{auction}/checkout', [PaymentController::class, 'checkout'])->name('payments.checkout');
    Route::get('/payments/{auction}/status', [PaymentController::class, 'status'])->name('payments.status');
    Route::get('/payments/{auction}/detail', [PaymentController::class, 'detail'])->name('payments.detail');
    Route::get('/my/payments', [PaymentController::class, 'myPayments'])->name('my.payments');
});

// 이니시스 returnUrl (GET/POST, CSRF+세션 미들웨어 제외 - 세션 쿠키를 건드리지 않음)
Route::match(['get', 'post'], '/payments/{auction}/return', [PaymentController::class, 'handleReturn'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('payments.return');

// Payment callback (no auth, no CSRF - server-to-server)
Route::post('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');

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

// Admin routes
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');

    Route::get('/auctions', [AdminAuctionController::class, 'index'])->name('admin.auctions.index');
    Route::patch('/auctions/{auction}/suspend', [AdminAuctionController::class, 'suspend'])->name('admin.auctions.suspend');
    Route::delete('/auctions/{auction}', [AdminAuctionController::class, 'destroy'])->name('admin.auctions.destroy');

    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/users/{user}/ban', [AdminUserController::class, 'ban'])->name('admin.users.ban');

    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('admin.payments.index');

    Route::get('/inquiries', [AdminInquiryController::class, 'index'])->name('admin.inquiries.index');
    Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show'])->name('admin.inquiries.show');
    Route::post('/inquiries/{inquiry}/messages', [AdminInquiryController::class, 'sendMessage'])->name('admin.inquiries.messages');
    Route::patch('/inquiries/{inquiry}/close', [AdminInquiryController::class, 'close'])->name('admin.inquiries.close');
});

require __DIR__.'/auth.php';
