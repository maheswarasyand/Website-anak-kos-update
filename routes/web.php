<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::view('/recipes', 'pages.recipes')->name('recipes.index');
Route::view('/kamar-3d', 'pages.rooms')->name('rooms.index');
Route::view('/demo-kos-3d', 'pages.rooms-demo')->name('rooms.demo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
});

Route::get('/', LandingController::class)->name('home');
Route::get('/admin/login', function () {
    if (auth()->check()) {
        return redirect('/admin');
    }

    session(['url.intended' => url('/admin')]);

    return redirect()->route('login');
})->name('admin.login');
Route::view('/offline', 'offline')->name('offline');

Route::middleware('auth')->group(function () {
    Route::get('/sewa', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/sewa/ajukan/{room}', [RentalController::class, 'create'])->name('rentals.create');
    Route::post('/sewa/ajukan/{room}', [RentalController::class, 'store'])->middleware('throttle:10,1')->name('rentals.store');
    Route::post('/sewa/{rental}/batal', [RentalController::class, 'cancel'])->name('rentals.cancel');
    Route::post('/sewa/tagihan/{invoice}/lapor', [RentalController::class, 'report'])->middleware('throttle:10,1')->name('rentals.report');
    Route::get('/kelola-sewa', [RentalController::class, 'manage'])->name('rentals.manage');
    Route::post('/kelola-sewa/{rental}/status', [RentalController::class, 'decide'])->name('rentals.decide');
    Route::post('/kelola-sewa/{rental}/tagihan', [RentalController::class, 'issue'])->name('rentals.issue');
    Route::post('/kelola-sewa/tagihan/{invoice}/verifikasi/{report}', [RentalController::class, 'verify'])->name('rentals.verify');
    Route::view('/dashboard', 'dashboard-livewire')->name('dashboard');
    Route::view('/budgets', 'pages.budgets')->name('budgets.index');
    Route::view('/expenses', 'pages.expenses')->name('expenses.index');
    Route::view('/tasks', 'pages.tasks')->name('tasks.index');
    Route::view('/schedules', 'pages.schedules')->name('schedules.index');
    Route::view('/reminders', 'pages.reminders')->name('reminders.index');
    Route::view('/shopping', 'pages.shopping-lists')->name('shopping.index');
    Route::view('/inventory', 'pages.inventory')->name('inventory.index');
    Route::view('/chat', 'pages.chat')->name('chat.index');
    Route::view('/tagihan', 'pages.bills')->name('bills.index');
    Route::view('/laporan', 'pages.reports')->name('reports.index');
    Route::view('/menu-mingguan', 'pages.meals')->name('meals.index');
    Route::get('/laporan/unduh/{format}', [ReportController::class, 'download'])->whereIn('format', ['pdf', 'xlsx'])->name('reports.download');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/avatar/{user}', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
