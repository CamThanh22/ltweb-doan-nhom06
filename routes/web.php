<?php
use App\Http\Controllers\{AccountController, CartController, DealController, FavoriteController, MarketController, ModerationController};
use Illuminate\Support\Facades\Route;

Route::get('/', [MarketController::class, 'index'])->name('market');
Route::get('/tin/{id}', [MarketController::class, 'show'])->whereNumber('id')->name('listing.show');
Route::get('/ho-so/{id}', [MarketController::class, 'profile'])->whereNumber('id');
Route::get('/api/tin', [MarketController::class, 'index']);
Route::get('/api/tin/{id}', [MarketController::class, 'show'])->whereNumber('id');

Route::middleware('guest')->group(function () {
    Route::view('/dang-nhap', 'account', ['mode' => 'login'])->name('login');
    Route::view('/dang-ky', 'account', ['mode' => 'register']);
    Route::post('/dang-nhap', [AccountController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/dang-ky', [AccountController::class, 'register'])->middleware('throttle:5,1');
});
Route::post('/dang-xuat', [AccountController::class, 'logout'])->middleware('auth');
Route::middleware(['auth', 'access'])->group(function () {
    Route::view('/mat-khau', 'account', ['mode' => 'password']);
    Route::post('/mat-khau', [AccountController::class, 'password'])->middleware('throttle:5,1');
    Route::middleware('access:member')->group(function () {
        Route::get('/yeu-thich', [FavoriteController::class, 'index'])->name('favorites.index');
        Route::post('/yeu-thich/{id}', [FavoriteController::class, 'store'])->whereNumber('id')->name('favorites.store');
        Route::delete('/yeu-thich/{id}', [FavoriteController::class, 'destroy'])->whereNumber('id')->name('favorites.destroy');
        Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
        Route::post('/gio-hang/{id}', [CartController::class, 'add'])->whereNumber('id')->name('cart.add')->block();
        Route::delete('/gio-hang/{id}', [CartController::class, 'remove'])->whereNumber('id')->name('cart.remove')->block();
        Route::get('/tin-cua-toi', [MarketController::class, 'mine']);
        Route::get('/dang-tin/{id?}', [MarketController::class, 'form'])->whereNumber('id');
        Route::post('/dang-tin/{id?}', [MarketController::class, 'save'])->whereNumber('id');
        Route::post('/tin/{id}/gia-han', [MarketController::class, 'renew'])->whereNumber('id');
        Route::post('/tin/{id}/bao-cao', [MarketController::class, 'report'])->whereNumber('id');
        Route::post('/tin/{id}/yeu-cau', [DealController::class, 'start'])->whereNumber('id');
        Route::post('/api/tin/{id}/yeu-cau', [DealController::class, 'start'])->whereNumber('id');
        Route::get('/giao-dich', [DealController::class, 'index']);
        Route::get('/giao-dich/{id}', [DealController::class, 'show'])->whereNumber('id')->name('deal.show');
        Route::post('/giao-dich/{id}/{action}', [DealController::class, 'change'])->whereNumber('id');
    });
    Route::prefix('quan-tri')->middleware('access:admin')->group(function () {
        Route::get('/', [ModerationController::class, 'index']);
        Route::get('/sua-tin/{id}', [MarketController::class, 'form'])->whereNumber('id');
        Route::post('/sua-tin/{id}', [MarketController::class, 'save'])->whereNumber('id');
        Route::post('/tin/{id}', [ModerationController::class, 'decide'])->whereNumber('id');
        Route::delete('/tin/{id}', [ModerationController::class, 'delete'])->whereNumber('id');
        Route::post('/bao-cao/{id}', [ModerationController::class, 'report'])->whereNumber('id');
        Route::match(['post', 'delete'], '/danh-muc/{id?}', [ModerationController::class, 'category'])->whereNumber('id');
    });
});
