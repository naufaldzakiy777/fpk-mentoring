<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\FpkMemberController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SessionController as AdminSession;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Finance\CashDuesController;
use App\Http\Controllers\Finance\FinanceCategoryController;
use App\Http\Controllers\Finance\FinanceEntryController;
use App\Http\Controllers\Finance\FinanceImportController;
use App\Http\Controllers\Finance\FinanceReportController;
use App\Http\Controllers\Finance\FinanceTransparencyController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil/foto', [ProfileController::class, 'removePhoto'])->name('profile.photo.remove');

    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/dashboard', [AttendanceController::class, 'dashboard'])->name('dashboard');
        Route::get('/scan', [AttendanceController::class, 'scan'])->name('scan');
        Route::post('/scan', [AttendanceController::class, 'checkIn'])->name('scan.checkin');
        Route::post('/sessions/{session}/permission', [AttendanceController::class, 'requestPermission'])->name('permission');
        Route::get('/history', [AttendanceController::class, 'history'])->name('history');
        Route::get('/recap', [AttendanceController::class, 'recap'])->name('recap');
        Route::get('/sessions/{session}', [AttendanceController::class, 'sessionSummary'])->name('sessions.summary');
    });
});

Route::middleware(['auth', 'role:superadmin,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

    Route::get('/sessions', [AdminSession::class, 'index'])->name('sessions.index');
    Route::post('/sessions', [AdminSession::class, 'open'])->name('sessions.open');
    Route::get('/sessions/{session}', [AdminSession::class, 'show'])->name('sessions.show');
    Route::get('/sessions/{session}/token', [AdminSession::class, 'token'])->name('sessions.token');
    Route::get('/sessions/{session}/qr', [AdminSession::class, 'qrImage'])->name('sessions.qr');
    Route::patch('/sessions/{session}/attendances/{attendance}', [AdminSession::class, 'updateAttendance'])->name('sessions.attendance.update');
    Route::put('/sessions/{session}/members/{user}/attendance', [AdminSession::class, 'setMemberAttendance'])->name('sessions.member.attendance');
    Route::post('/sessions/{session}/attendances/{attendance}/decide', [AdminSession::class, 'decide'])->name('sessions.attendance.decide');
    Route::post('/sessions/{session}/close', [AdminSession::class, 'close'])->name('sessions.close');
    Route::get('/sessions/{session}/summary', [AdminSession::class, 'summary'])->name('sessions.summary');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
});

Route::middleware(['auth', 'role:superadmin'])->prefix('admin/fpk-members')->name('admin.fpk-members.')->group(function () {
    Route::get('/', [FpkMemberController::class, 'index'])->name('index');
    Route::post('/', [FpkMemberController::class, 'store'])->name('store');
    Route::put('/{fpkMember}', [FpkMemberController::class, 'update'])->name('update');
    Route::patch('/{fpkMember}/toggle', [FpkMemberController::class, 'toggle'])->name('toggle');
    Route::delete('/{fpkMember}', [FpkMemberController::class, 'destroy'])->name('destroy');
    Route::put('/{fpkMember}/account', [FpkMemberController::class, 'upsertAccount'])->name('account.upsert');
    Route::delete('/{fpkMember}/account', [FpkMemberController::class, 'destroyAccount'])->name('account.destroy');

    Route::post('/users', [FpkMemberController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [FpkMemberController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [FpkMemberController::class, 'destroyUser'])->name('users.destroy');
});

Route::middleware(['auth', 'role:superadmin,admin,bendahara,viewer'])->prefix('finance')->name('finance.')->group(function () {
    Route::redirect('/', '/finance/transparency')->name('index');
    Route::get('/transparency', [FinanceTransparencyController::class, 'index'])->name('transparency');

    Route::get('/entries', [FinanceEntryController::class, 'index'])->name('entries.index');
    Route::get('/entries/{entry}', [FinanceEntryController::class, 'show'])->name('entries.show');
    Route::get('/entries/{entry}/receipt', [FinanceEntryController::class, 'receipt'])->name('entries.receipt');

    Route::get('/categories', [FinanceCategoryController::class, 'index'])->name('categories.index');

    Route::get('/cash-dues', [CashDuesController::class, 'index'])->name('cash-dues.index');
    Route::get('/cash-dues/{period}', [CashDuesController::class, 'show'])->name('cash-dues.show');

    Route::get('/reports', [FinanceReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [FinanceReportController::class, 'export'])->name('reports.export');
});

Route::middleware(['auth', 'role:superadmin,bendahara'])->prefix('finance')->name('finance.')->group(function () {
    Route::post('/entries', [FinanceEntryController::class, 'store'])->name('entries.store');
    Route::post('/entries/{entry}/reverse', [FinanceEntryController::class, 'reverse'])->name('entries.reverse');
    Route::post('/import-xlsx', [FinanceImportController::class, 'store'])->name('import-xlsx.store');

    Route::post('/categories', [FinanceCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [FinanceCategoryController::class, 'update'])->name('categories.update');
    Route::patch('/categories/{category}/toggle', [FinanceCategoryController::class, 'toggle'])->name('categories.toggle');
    Route::delete('/categories/{category}', [FinanceCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::post('/cash-dues', [CashDuesController::class, 'store'])->name('cash-dues.store');
    Route::put('/cash-dues/{period}', [CashDuesController::class, 'update'])->name('cash-dues.update');
    Route::post('/cash-dues/{period}/close', [CashDuesController::class, 'close'])->name('cash-dues.close');
    Route::post('/cash-dues/{period}/reopen', [CashDuesController::class, 'reopen'])->name('cash-dues.reopen');
    Route::post('/cash-dues/{period}/members/{fpkMember}/pay', [CashDuesController::class, 'pay'])->name('cash-dues.pay');
    Route::post('/cash-dues/{period}/members/{fpkMember}/unpay', [CashDuesController::class, 'unpay'])->name('cash-dues.unpay');
    Route::patch('/cash-dues/{period}/members/{fpkMember}', [CashDuesController::class, 'toggle'])->name('cash-dues.toggle');
});
