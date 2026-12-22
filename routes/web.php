<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SuggestedEditController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\BorrowRequestController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReadingClubController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\ReviewInteractionController;
use App\Http\Controllers\SocialProfileController;

// Página Inicial (redireciona para dashboard se autenticado, ou exibe página institucional se visitante)
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return view('home');
})->name('home');

// Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
Route::get('/register-library', [AuthController::class, 'showRegisterLibrary'])->name('register-library');
Route::post('/register-library', [AuthController::class, 'registerLibrary'])->middleware('throttle:10,1')->name('register-library.post');

// Language Switcher Route
Route::get('/language/{locale}', [\App\Http\Controllers\LanguageController::class, 'switchLocale'])->name('language.switch');

// Password Reset Routes
Route::get('/forgot-password', [AuthController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->middleware('throttle:10,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');

// Protected Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/transactions', [DashboardController::class, 'transactions'])->name('transactions.index');

    // Catalog Routes (Fase 3 & 6)
    Route::get('/catalog/suggested-edits', [SuggestedEditController::class, 'index'])->name('catalog.suggested_edits');
    Route::post('/catalog/suggested-edits/{id}/approve', [SuggestedEditController::class, 'approve'])->name('catalog.suggested_edits.approve');
    Route::post('/catalog/suggested-edits/{id}/reject', [SuggestedEditController::class, 'reject'])->name('catalog.suggested_edits.reject');

    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalog/create', [CatalogController::class, 'create'])->name('catalog.create');
    Route::post('/catalog', [CatalogController::class, 'store'])->name('catalog.store');
    Route::get('/catalog/lookup', [CatalogController::class, 'lookup'])->middleware('throttle:30,1')->name('catalog.lookup');
    Route::get('/catalog/check-duplicates', [CatalogController::class, 'checkDuplicates'])->middleware('throttle:60,1')->name('catalog.check_duplicates');
    Route::get('/catalog/{id}/edit', [CatalogController::class, 'edit'])->name('catalog.edit');
    Route::put('/catalog/{id}', [CatalogController::class, 'update'])->name('catalog.update');
    Route::delete('/catalog/{id}/library', [CatalogController::class, 'removeFromLibrary'])->name('catalog.remove_from_library');
    Route::delete('/catalog/{id}', [CatalogController::class, 'destroy'])->name('catalog.destroy');
    Route::get('/catalog/{id}', [CatalogController::class, 'show'])->name('catalog.show');
    Route::post('/catalog/{id}/reviews', [CatalogController::class, 'storeReview'])->name('catalog.reviews.store');
    Route::post('/catalog/{id}/reading-status', [ReadingController::class, 'upsertStatus'])->name('readings.upsert');
    Route::delete('/reviews/{id}', [CatalogController::class, 'destroyReview'])->name('catalog.reviews.destroy');

    // Reading Shelf Routes
    Route::get('/readings', [ReadingController::class, 'index'])->name('readings.index');
    Route::get('/readings/create', [ReadingController::class, 'create'])->name('readings.create');
    Route::post('/readings', [ReadingController::class, 'store'])->name('readings.store');
    Route::put('/readings/settings', [ReadingController::class, 'updateSettings'])->name('readings.settings');

    // Reader Network Routes (Wave 1, 2 & 3)
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
    Route::get('/explorar', [ExploreController::class, 'index'])->name('explore.index');
    Route::post('/follow/{user}', [FollowController::class, 'toggle'])->name('follow.toggle');
    Route::post('/reviews/{review}/like', [ReviewInteractionController::class, 'toggleLike'])->name('reviews.like');
    Route::post('/reviews/{review}/comments', [ReviewInteractionController::class, 'storeComment'])->name('reviews.comments.store');
    Route::delete('/review-comments/{comment}', [ReviewInteractionController::class, 'destroyComment'])->name('reviews.comments.destroy');

    // Borrow Requests
    Route::get('/pedidos', [BorrowRequestController::class, 'index'])->name('borrow_requests.index');
    Route::post('/pedidos', [BorrowRequestController::class, 'store'])->name('borrow_requests.store');
    Route::post('/pedidos/{borrowRequest}/approve', [BorrowRequestController::class, 'approve'])->name('borrow_requests.approve');
    Route::post('/pedidos/{borrowRequest}/reject', [BorrowRequestController::class, 'reject'])->name('borrow_requests.reject');
    Route::post('/pedidos/{borrowRequest}/cancel', [BorrowRequestController::class, 'cancel'])->name('borrow_requests.cancel');

    // Notifications Inbox
    Route::get('/notificacoes', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notificacoes/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notificacoes/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');

    // Reading Clubs
    Route::get('/clubes', [ReadingClubController::class, 'index'])->name('clubs.index');
    Route::get('/clubes/create', [ReadingClubController::class, 'create'])->name('clubs.create');
    Route::post('/clubes', [ReadingClubController::class, 'store'])->name('clubs.store');
    Route::get('/clubes/{slug}', [ReadingClubController::class, 'show'])->name('clubs.show');
    Route::post('/clubes/{slug}/join', [ReadingClubController::class, 'join'])->name('clubs.join');
    Route::post('/clubes/{slug}/leave', [ReadingClubController::class, 'leave'])->name('clubs.leave');
    Route::put('/clubes/{slug}/book', [ReadingClubController::class, 'updateBook'])->name('clubs.update_book');
    Route::post('/clubes/{slug}/posts', [ReadingClubController::class, 'storePost'])->name('clubs.posts.store');
    Route::delete('/clubes/{slug}/posts/{post}', [ReadingClubController::class, 'destroyPost'])->name('clubs.posts.destroy');

    // Circulation Routes (Fase 4)
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/loans/create', [LoanController::class, 'create'])->name('loans.create');
    Route::post('/loans/quick-reader', [LoanController::class, 'quickCreateReader'])->name('loans.quick_reader');
    Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
    Route::post('/loans/{id}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
    Route::post('/loans/{id}/renew', [LoanController::class, 'renewLoan'])->name('loans.renew');
    Route::post('/loans/{id}/reopen', [LoanController::class, 'reopenLoan'])->name('loans.reopen');
    Route::delete('/loans/{id}', [LoanController::class, 'destroy'])->name('loans.destroy');

    // Profile Routes
    Route::get('/profile', [UserController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [UserController::class, 'updateProfilePassword'])->name('profile.update-password');
    Route::post('/profile/request-library', [UserController::class, 'requestLibraryLink'])->name('profile.request-library');

    // Users Routes (Fase 4)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{id}/password', [UserController::class, 'updatePassword'])->name('users.update-password');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/requests/{id}/approve', [UserController::class, 'approveRequest'])->name('users.requests.approve');
    Route::post('/users/requests/{id}/reject', [UserController::class, 'rejectRequest'])->name('users.requests.reject');

    // Libraries Routes (Fase 8)
    Route::get('/libraries', [LibraryController::class, 'index'])->name('libraries.index');
    Route::get('/libraries/create', [LibraryController::class, 'create'])->name('libraries.create');
    Route::post('/libraries', [LibraryController::class, 'store'])->name('libraries.store');
    Route::get('/libraries/{id}/edit', [LibraryController::class, 'edit'])->name('libraries.edit');
    Route::put('/libraries/{id}', [LibraryController::class, 'update'])->name('libraries.update');
    Route::delete('/libraries/{id}', [LibraryController::class, 'destroy'])->name('libraries.destroy');
    Route::get('/libraries/{id}/custom-fields', [LibraryController::class, 'getCustomFieldsAndFormat'])->name('libraries.custom_fields');
    Route::post('/libraries/{id}/recalculate-call-numbers', [LibraryController::class, 'recalculateCallNumbers'])->name('libraries.recalculate_call_numbers');
});

// Public unified reader profile routes (before catch-all /{code})
Route::get('/@{username}/seguidores', [SocialProfileController::class, 'connections'])
    ->defaults('type', 'followers')
    ->name('profile.followers')
    ->where('username', '^[A-Za-z0-9_.-]{3,32}$');
Route::get('/@{username}/seguindo', [SocialProfileController::class, 'connections'])
    ->defaults('type', 'following')
    ->name('profile.following')
    ->where('username', '^[A-Za-z0-9_.-]{3,32}$');
Route::get('/@{username}', [SocialProfileController::class, 'show'])
    ->name('profile.public')
    ->where('username', '^[A-Za-z0-9_.-]{3,32}$');

// Public reading shelf route
Route::get('/leituras/{code}', [ReadingController::class, 'publicShelf'])
    ->name('readings.public')
    ->where('code', '^[A-Za-z0-9_-]{3,16}$');

// Shared short URL route (public)
Route::get('/{code}', [CatalogController::class, 'sharedView'])
    ->name('catalog.shared')
    ->where('code', '^[A-Za-z0-9]{3,12}$');



