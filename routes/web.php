<?php

use App\Http\Controllers\Auth\GoogleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\Auth\RegistrationOtpController;


/*
|--------------------------------------------------------------------------
| Public Website
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('home');
})->name('home');


Route::get('/api', function () {
    return view('api.index');
})->name('api');


Route::get('/pricing', function () {
    return view('pricing.index');
})->name('pricing');


Route::get('/contact', function () {
    return view('contact.index');
})->name('contact');


Route::get('/about', function () {
    return view('about.index');
})->name('about');


Route::get('/terms', function () {
    return view('terms.index');
})->name('terms');


Route::get('/privacy', function () {
    return view('privacy.index');
})->name('privacy');




/*
|--------------------------------------------------------------------------
| Registration Email OTP Verification
|--------------------------------------------------------------------------
*/

Route::get('/register/verify-otp', [
    RegistrationOtpController::class,
    'show',
])->name('registration.otp.show');


Route::post('/register/verify-otp', [
    RegistrationOtpController::class,
    'verify',
])->name('registration.otp.verify');


Route::post('/register/verify-otp/resend', [
    RegistrationOtpController::class,
    'resend',
])->name('registration.otp.resend');





/*
|--------------------------------------------------------------------------
| Paystack Webhook
|--------------------------------------------------------------------------
*/

Route::post('/webhooks/paystack', [
    PaystackWebhookController::class,
    'handle',
])->name('webhooks.paystack');

/*
|--------------------------------------------------------------------------
| Google Authentication
|--------------------------------------------------------------------------
*/

Route::get('/auth/google', [
    GoogleController::class,
    'redirect',
])->name('google.redirect');


Route::get('/auth/google/callback', [
    GoogleController::class,
    'callback',
])->name('google.callback');


/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/customer.php';


/*
|--------------------------------------------------------------------------
| Agent Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/agent.php';


/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/admin.php';


/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';