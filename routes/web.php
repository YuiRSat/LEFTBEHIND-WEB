<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
    Route::post('/signup', [AuthController::class, 'signup'])->middleware('throttle:5,1')->name('signup.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/items', [DashboardController::class, 'store'])->name('items.store');
    Route::put('/items/{item}', [DashboardController::class, 'update'])->name('items.update');
    Route::delete('/items/{item}', [DashboardController::class, 'destroy'])->name('items.destroy');
    Route::post('/members', [DashboardController::class, 'storeMember'])->name('members.store');
    Route::delete('/members/{member}', [DashboardController::class, 'destroyMember'])->name('members.destroy');
    Route::patch('/members/{member}/access', [DashboardController::class, 'toggleMemberAccess'])->name('members.access');
    Route::post('/members/{member}/accept', [DashboardController::class, 'acceptMemberInvitation'])->name('members.accept');
    Route::post('/reminders', [DashboardController::class, 'storeReminder'])->name('reminders.store');
    Route::patch('/reminders/{reminder}/toggle', [DashboardController::class, 'toggleReminder'])->name('reminders.toggle');
    Route::post('/reminders/{reminder}/send', [DashboardController::class, 'sendReminder'])->name('reminders.send');
    Route::post('/reminders/delivery', [DashboardController::class, 'toggleReminderDelivery'])->name('reminders.delivery');
    Route::patch('/items/{item}/status', [DashboardController::class, 'cycleStatus'])->name('items.status');
    Route::post('/departure-check', [DashboardController::class, 'departureCheck'])->name('departure');
    Route::post('/settings', [DashboardController::class, 'saveSettings'])->name('settings.save');
    Route::post('/access/scan', [DashboardController::class, 'scan'])->name('access.scan');
    Route::post('/access/lock', [DashboardController::class, 'lock'])->name('access.lock');
    Route::delete('/activity', [DashboardController::class, 'clearActivity'])->name('activity.clear');
    Route::get('/activity/export', [DashboardController::class, 'exportActivity'])->name('activity.export');
    Route::get('/access/export', [DashboardController::class, 'exportAccessHistory'])->name('access.export');
    Route::post('/data/reset', [DashboardController::class, 'resetDemo'])->name('data.reset');
    Route::delete('/data', [DashboardController::class, 'clearData'])->name('data.clear');
    Route::post('/sensors/map', [DashboardController::class, 'storeSensorDevice'])->name('sensors.map');
    Route::delete('/sensors/map/{sensorDevice}', [DashboardController::class, 'destroySensorDevice'])->name('sensors.destroy');
    Route::post('/sensors/simulate', [DashboardController::class, 'simulateSensor'])->name('sensors.simulate');
});
