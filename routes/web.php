<?php

use App\Http\Controllers\CustomerQuoteController;
use Illuminate\Support\Facades\Route;

Route::get('q/{token}', [CustomerQuoteController::class, 'show'])->name('customer-quote');
Route::post('q/{token}', [CustomerQuoteController::class, 'answer'])->middleware('throttle:20,1');

// Everything else is a screen in the React app.
Route::view('/{any?}', 'app')->where('any', '^(?!api/|up$|build/).*$');
