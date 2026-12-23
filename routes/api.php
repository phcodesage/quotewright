<?php

use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\EnquiryController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\SiteJobController;
use Illuminate\Support\Facades\Route;

// The React app is served from the same address, so the API uses Laravel's
// normal session and CSRF protection (see bootstrap/app.php).

Route::post('demo', [SessionController::class, 'startDemo'])->middleware('throttle:10,1');

Route::middleware('auth')->group(function () {
    Route::get('me', [SessionController::class, 'show']);
    Route::post('logout', [SessionController::class, 'destroy']);

    Route::get('board', BoardController::class);

    Route::apiResource('customers', CustomerController::class)->except('destroy');

    Route::apiResource('enquiries', EnquiryController::class)->only('index', 'store', 'show');
    Route::post('enquiries/{enquiry}/close', [EnquiryController::class, 'close']);

    Route::apiResource('quotes', QuoteController::class);
    Route::post('quotes/{quote}/send', [QuoteController::class, 'send']);

    Route::get('jobs', [SiteJobController::class, 'index']);
    Route::patch('jobs/{job}', [SiteJobController::class, 'update']);
});
