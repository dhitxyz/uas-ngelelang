<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuctionController;
use App\Http\Controllers\Api\BidController;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/auth/firebase', [AuthController::class, 'firebaseGoogle']);
Route::get('/auctions', [AuctionController::class, 'index']);
Route::get('/auctions/{auction}', [AuctionController::class, 'show']);
Route::get('/auctions/{auction}/bids', [BidController::class, 'index']);
Route::get('/auctions/{auction}/chat', [AuctionController::class, 'getChatMessages']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);

    Route::post('/auctions', [AuctionController::class, 'store']);
    Route::put('/auctions/{auction}', [AuctionController::class, 'update']);
    Route::delete('/auctions/{auction}', [AuctionController::class, 'destroy']);

    Route::get('/my-auctions', [AuctionController::class, 'myAuctions']);
    Route::get('/my-bids', [AuctionController::class, 'myBids']);

    Route::post('/auctions/{auction}/bid', [BidController::class, 'store']);
    Route::post('/auctions/{auction}/buy-now', [AuctionController::class, 'buyNow']);
    Route::post('/auctions/{auction}/end', [AuctionController::class, 'endAuctionManual']);
    Route::post('/auctions/{auction}/chat', [AuctionController::class, 'sendChatMessage']);
    Route::post('/auctions/{auction}/reaction', [AuctionController::class, 'sendReaction']);
    Route::post('/auctions/{auction}/archive', [AuctionController::class, 'archive']);
    Route::post('/auctions/{auction}/unarchive', [AuctionController::class, 'unarchive']);
});