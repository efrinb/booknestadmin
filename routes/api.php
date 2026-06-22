<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\FineController;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    /*
    |--------------------------------------------------------------------------
    | Admin-only routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('admin')->group(function () {

        // Books
        Route::post('/books/pending',         [BookController::class, 'storePending']);
        Route::get('/books/lookup/barcode',   [BookController::class, 'lookupBarcode']);
        Route::get('/books/lookup/external',  [BookController::class, 'lookupExternal']);
        Route::get('/books',                  [BookController::class, 'index']);
        Route::post('/books',                 [BookController::class, 'store']);
        Route::get('/books/{id}',             [BookController::class, 'show']);
        Route::put('/books/{id}',             [BookController::class, 'update']);
        Route::post('/books/{id}/copies',     [BookController::class, 'addCopy']);

        // Members
        Route::get('/members/lookup/barcode',               [UserController::class, 'lookupBarcode']);
        Route::get('/members',                              [UserController::class, 'index']);
        Route::post('/members',                             [UserController::class, 'store']);
        Route::get('/members/{id}',                         [UserController::class, 'show']);
        Route::put('/members/{id}',                         [UserController::class, 'update']);
        Route::get('/members/{userId}/fines',               [FineController::class, 'userFines']);
        Route::post('/members/{userId}/subscription',        [SubscriptionController::class, 'assign']);
        Route::get('/members/{userId}/subscription/history', [SubscriptionController::class, 'history']);

        // Transactions
        Route::get('/transactions/overdue',   [TransactionController::class, 'overdue']);
        Route::post('/transactions/issue',    [TransactionController::class, 'issue']);
        Route::post('/transactions/return',   [TransactionController::class, 'return']);
        Route::post('/transactions/renew',    [TransactionController::class, 'renew']);
        Route::get('/transactions',           [TransactionController::class, 'index']);
        Route::get('/transactions/{id}',      [TransactionController::class, 'show']);

        // Fines
        Route::get('/fines',                  [FineController::class, 'index']);
        Route::get('/fines/{id}',             [FineController::class, 'show']);
        Route::post('/fines/{id}/pay',        [FineController::class, 'pay']);
        Route::post('/fines/{id}/waive',      [FineController::class, 'waive']);
    });
});
