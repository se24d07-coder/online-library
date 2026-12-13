<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\Manager\BookController as ManagerBookController;
use App\Http\Controllers\Member\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Staff\DeskController;
use App\Http\Controllers\Staff\ExtensionController;
use Illuminate\Support\Facades\Route;

/* ---------- Нийтэд нээлттэй ---------- */
Route::get('/', [BookController::class, 'index'])->name('home');
Route::get('/books/search', [BookController::class, 'search'])->name('books.search')->middleware('throttle:60,1');
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');

/* ---------- Нэвтрэлт / бүртгэл ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showMember'])->name('login');
    Route::post('/login', [LoginController::class, 'member'])->middleware('throttle:10,1');
    Route::get('/staff/login', [LoginController::class, 'showStaff'])->name('staff.login');
    Route::post('/staff/login', [LoginController::class, 'staff'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Имэйл баталгаажуулалт
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:3,1')->name('verification.send');

    // Мэдэгдэл (бүх төрлийн хэрэглэгч)
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
});

/* ---------- Гишүүн ---------- */
Route::middleware(['auth', 'role:member', 'verified'])->prefix('member')->name('member.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/books/{book}/reserve', [DashboardController::class, 'reserve'])->name('reserve');
    Route::post('/reservations/{reservation}/cancel', [DashboardController::class, 'cancel'])->name('cancel');
    Route::post('/rentals/{rental}/extend', [DashboardController::class, 'extend'])->name('extend');
});

/* ---------- Ажилтан (менежер мөн хандана) ---------- */
Route::middleware(['auth', 'role:staff,manager'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [DeskController::class, 'index'])->name('desk');
    Route::get('/lookup', [DeskController::class, 'lookup'])->name('lookup');
    Route::post('/reservations/{reservation}/issue', [DeskController::class, 'issue'])->name('issue');
    Route::post('/rentals/{rental}/receive', [DeskController::class, 'receive'])->name('receive');
    Route::post('/members/{member}/deposit', [DeskController::class, 'deposit'])->name('deposit');
    Route::get('/extensions', [ExtensionController::class, 'index'])->name('extensions');
    Route::post('/extensions/{extension}', [ExtensionController::class, 'decide'])->name('extensions.decide');
});

/* ---------- Менежер ---------- */
Route::middleware(['auth', 'role:manager'])->prefix('manager')->name('manager.')->group(function () {
    Route::resource('books', ManagerBookController::class)->except('show');
    Route::post('/copies/{copy}/status', [ManagerBookController::class, 'copyStatus'])->name('copies.status');
    Route::post('/categories', [ManagerBookController::class, 'storeCategory'])->name('categories.store');
});
