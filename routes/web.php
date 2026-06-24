<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\SessionManagerController;

// ==================== 1. PUBLIC ROUTES ====================

Route::view('/', 'landing')->name('landing');

// Authentication
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')
        ->middleware('throttle:5,1')
        ->name('login.post');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')
        ->middleware('throttle:3,1')
        ->name('register.post');
});


// ==================== 2. PROTECTED ROUTES (Auth Required) ====================

Route::middleware(['auth'])->group(function () {

    // --- LOGOUT (POST only for CSRF safety) ---
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // --- PROFILE MANAGEMENT ---
    Route::controller(ProfileController::class)->prefix('my-profile')->name('profile.')->group(function () {
        Route::get('/', 'showProfile')->name('show');
        Route::post('/', 'updateProfile')->name('update');
    });

    // --- SECURITY (First-Time Password) ---
    Route::controller(AuthController::class)->prefix('change-password-employee')->name('change.password.employee')->group(function () {
        Route::get('/', 'showChangePasswordEmployee')->name('');
        Route::post('/', 'changePasswordEmployee')->name('.post');
    });

    // --- TASK SYSTEM ---
    Route::prefix('tasks')->name('tasks.')->controller(TaskController::class)->group(function () {
        Route::get('/search/ajax', 'searchAjax')->name('search.ajax');
        Route::get('/filter/options', 'getFilterOptions')->name('filter.options');
    });

    Route::resource('tasks', TaskController::class);


    // ==================== 3. ADMIN PANEL ====================

    // A) MAIN ADMIN CONTROLLER ROUTES
    Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {

        // --- REPORTS (moved inside admin middleware) ---
        Route::match(['get', 'post'], '/employee-report',
            [ReportController::class, 'index'])
            ->name('reports.index');

        // --- 1. MANAGE ADMINS ---
        Route::controller(AdminController::class)->group(function () {

            Route::prefix('admins')->group(function () {
                Route::get('/', 'manageAdmin')->name('manage');
                Route::post('/', 'storeAdmin')->name('store.admin');
                Route::get('/{id}/edit', 'editAdmin')->name('edit');
                Route::put('/{id}', 'updateAdmin')->name('update');
                Route::get('/{id}/password', 'changePassword')->name('change_password');
                Route::post('/{id}/password', 'updatePassword')->name('update_password');
            });

            // --- 2. MANAGE USERS / EMPLOYEES ---
            Route::prefix('users')->group(function () {
                Route::get('/', 'manageUsers')->name('manage.users');
                Route::post('/', 'storeUser')->name('store.user');
                Route::get('/{id}/edit', 'editUser')->name('edit.user');
                Route::put('/{id}', 'updateUser')->name('update.user');
                Route::delete('/{id}', 'deleteUser')->name('delete.user'); // ✅ DELETE not GET
                Route::post('/{id}/password-update', 'updateUserPassword')->name('update.user.pwd');
            });

            // --- 3. PASSWORD RESET ---
            Route::post('/update-user-pwd/{id}', 'updateUserPassword')->name('update.user.pwd.direct');
            Route::post('/reset-any-password/{id}', 'resetAnyPassword')->name('reset.any.password');
        });
    });

    // B) SESSION MANAGER ROUTES
    Route::middleware(['admin'])->prefix('admin/sessions')->name('admin.sessions.')->controller(SessionManagerController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::delete('/{id}', 'revoke')->name('revoke');
        Route::delete('/user/{id}', 'revokeAll')->name('revoke-all');
    });

});