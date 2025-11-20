<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BillingController;

// Simple root route to confirm the app is running
Route::get('/', function () {
    return 'Stripe Billing demo is running';
});

// Stripe Billing Portal (Manage Billing via Customer Portal)
Route::get('/billing-portal', [BillingController::class, 'openBillingPortal']);
Route::get('/billing-portal-return', function () {
    return 'Returned from billing portal!';
});

// Optional: Example backend endpoint to charge a customer later
Route::post('/charge-example', [BillingController::class, 'chargeExample']);