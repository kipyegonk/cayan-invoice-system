
<?php

use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'showLogin']);
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');
Route::get('/login/code', [LoginController::class, 'showCode']);
Route::post('/login/code', [LoginController::class, 'verifyCode'])->middleware('throttle:10,1');
Route::post('/login/code/resend', [LoginController::class, 'resendCode'])->middleware('throttle:4,1');

Route::middleware('cayan.auth')->group(function () {
    Route::get('/change-password', [LoginController::class, 'showChangePassword']);
    Route::post('/change-password', [LoginController::class, 'changePassword']);
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::get('/', fn () => redirect('/invoices'));
    Route::get('/invoices', [InvoiceController::class, 'indexView']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'showView']);
    Route::get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf']);
    Route::post('/invoices/{id}/payments', [InvoiceController::class, 'recordPayment']);
    Route::post('/invoices/{id}/email', [InvoiceController::class, 'sendEmail']);
    Route::post('/invoices/{id}/due-date', [InvoiceController::class, 'setDueDate']);
});
