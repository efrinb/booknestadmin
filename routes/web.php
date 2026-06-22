<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController as AdminAuth;
use App\Http\Controllers\Admin\LibraryRegistrationController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BookController as AdminBook;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscription;
use App\Http\Controllers\Admin\TransactionController as AdminTransaction;
use App\Http\Controllers\Admin\FineController as AdminFine;
use App\Http\Controllers\Admin\PendingBookController;

Route::get('/', fn() => redirect()->route('admin.login'));

Route::get('/admin/login',  [AdminAuth::class, 'showLogin'])->name('admin.login');
Route::get('/login', fn() => redirect()->route('admin.login'))->name('login');
Route::post('/admin/login', [AdminAuth::class, 'login'])->name('admin.login.post');
Route::post('/admin/logout', [AdminAuth::class, 'logout'])->name('admin.logout');

Route::get('/register', [LibraryRegistrationController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [LibraryRegistrationController::class, 'register'])->name('register.post');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/books',                         [AdminBook::class, 'index'])->name('books.index');
    Route::get('/books/create',                  [AdminBook::class, 'create'])->name('books.create');
    Route::post('/books',                        [AdminBook::class, 'store'])->name('books.store');
    Route::get('/books/{book}',                  [AdminBook::class, 'show'])->name('books.show');
    Route::get('/books/{book}/edit',             [AdminBook::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}',                  [AdminBook::class, 'update'])->name('books.update');
    Route::post('/books/{book}/copies',          [AdminBook::class, 'storeCopy'])->name('books.copies.store');
    Route::delete('/books/{book}/copies/{copy}', [AdminBook::class, 'destroyCopy'])->name('books.copies.destroy');

    Route::get('pending-books/count', [PendingBookController::class, 'count'])->name('pending-books.count');
    Route::get('pending-books', [PendingBookController::class, 'index'])->name('pending-books.index');
    Route::delete('pending-books/{pendingBook}', [PendingBookController::class, 'destroy'])->name('pending-books.destroy');

    Route::resource('members', MemberController::class);
    Route::post('/members/{member}/subscription', [MemberController::class, 'assignSubscription'])->name('members.subscription.assign');

    Route::get('/subscriptions',  [AdminSubscription::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions', [AdminSubscription::class, 'store'])->name('subscriptions.store');

    Route::get('/transactions/scan',    [AdminTransaction::class, 'scan'])->name('transactions.scan');
    Route::get('/transactions',         [AdminTransaction::class, 'index'])->name('transactions.index');
    Route::post('/transactions/issue',  [AdminTransaction::class, 'issue'])->name('transactions.issue');
    Route::post('/transactions/return', [AdminTransaction::class, 'return'])->name('transactions.return');
    Route::post('/transactions/renew',  [AdminTransaction::class, 'renew'])->name('transactions.renew');

    Route::get('/fines',               [AdminFine::class, 'index'])->name('fines.index');
    Route::get('/fines/{fine}',        [AdminFine::class, 'show'])->name('fines.show');
    Route::post('/fines/{fine}/pay',   [AdminFine::class, 'pay'])->name('fines.pay');
    Route::post('/fines/{fine}/waive', [AdminFine::class, 'waive'])->name('fines.waive');

    Route::get('/api/lookup/book',   [AdminBook::class, 'lookupBarcode'])->name('api.lookup.book');
    Route::get('/api/lookup/member', [MemberController::class, 'lookupBarcode'])->name('api.lookup.member');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
