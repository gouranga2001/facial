<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SuperAdmin\v1\OrganisationController;
use App\Http\Controllers\SuperAdmin\v1\StreamController;
use App\Http\Controllers\SuperAdmin\v1\SubjectController;
use App\Http\Controllers\SuperAdmin\v1\UserController;
use App\Http\Controllers\SuperAdmin\v1\RoutineController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\v1\UserClientController;

Route::redirect('/', '/login');

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Organisation setup (/setup kept as an alias so old links still work)
Route::get('/organisation/setup', [AuthController::class, 'showSetup'])->name('setup');
Route::post('/organisation/setup', [AuthController::class, 'register'])->name('setup.store');
Route::redirect('/setup', '/organisation/setup');

// Super admin
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->group(function () {
    // Users
    Route::get('/users', [UserController::class, 'listUser'])->name('superadmin.users.index');
    Route::get('/users/{uuid}', [UserController::class, 'getUser'])
        ->whereUuid('uuid')->name('superadmin.users.show');

    // Organisations
    Route::get('/organisations', [OrganisationController::class, 'listOrganisation'])
        ->name('superadmin.organisations.index');
    Route::get('/organisations/{uuid}', [OrganisationController::class, 'getOrganisation'])
        ->whereUuid('uuid')->name('superadmin.organisations.show');
    Route::match(['put', 'patch'], '/organisations/{uuid}', [OrganisationController::class, 'updateOrganisation'])
        ->whereUuid('uuid')->name('superadmin.organisations.update');
    Route::delete('/organisations/{uuid}', [OrganisationController::class, 'deleteOrganisation'])
        ->whereUuid('uuid')->name('superadmin.organisations.destroy');

    // Streams
    Route::get('/streams', [StreamController::class, 'listStream'])
        ->name('superadmin.streams.index');
    Route::post('/streams', [StreamController::class, 'createStream'])
        ->name('superadmin.streams.store');
    Route::get('/streams/{uuid}', [StreamController::class, 'getStream'])
        ->whereUuid('uuid')->name('superadmin.streams.show');
    Route::match(['put', 'patch'], '/streams/{uuid}', [StreamController::class, 'updateStream'])
        ->whereUuid('uuid')->name('superadmin.streams.update');
    Route::delete('/streams/{uuid}', [StreamController::class, 'deleteStream'])
        ->whereUuid('uuid')->name('superadmin.streams.destroy');
    Route::get('/streams/{uuid}/users', [StreamController::class, 'streamUsers'])
        ->whereUuid('uuid')->name('superadmin.streams.users.index');
    Route::post('/streams/{uuid}/users', [StreamController::class, 'addUsers'])
        ->whereUuid('uuid')->name('superadmin.streams.users.store');
    Route::delete('/streams/{uuid}/users/{userUuid}', [StreamController::class, 'removeUser'])
        ->whereUuid(['uuid', 'userUuid'])->name('superadmin.streams.users.destroy');

    // Subjects
    Route::get('/subjects', [SubjectController::class, 'listSubject'])
        ->name('superadmin.subjects.index');
    Route::post('/subjects', [SubjectController::class, 'createSubject'])
        ->name('superadmin.subjects.store');
    Route::get('/subjects/{id}', [SubjectController::class, 'getSubject'])
        ->whereNumber('id')->name('superadmin.subjects.show');
    Route::match(['put', 'patch'], '/subjects/{id}', [SubjectController::class, 'updateSubject'])
        ->whereNumber('id')->name('superadmin.subjects.update');
    Route::delete('/subjects/{id}', [SubjectController::class, 'deleteSubject'])
        ->whereNumber('id')->name('superadmin.subjects.destroy');
    Route::post('/subjects/{id}/restore', [SubjectController::class, 'restoreSubject'])
        ->whereNumber('id')->name('superadmin.subjects.restore');
    Route::delete('/subjects/{id}/force', [SubjectController::class, 'forceDeleteSubject'])
        ->whereNumber('id')->name('superadmin.subjects.force');
    
        // Routines
    Route::get('/routines', [RoutineController::class, 'listRoutine'])
        ->name('superadmin.routines.index');
    Route::post('/routines', [RoutineController::class, 'createRoutine'])
        ->name('superadmin.routines.store');
    Route::get('/routines/{id}', [RoutineController::class, 'getRoutine'])
        ->whereNumber('id')->name('superadmin.routines.show');
    Route::match(['put', 'patch'], '/routines/{id}', [RoutineController::class, 'updateRoutine'])
        ->whereNumber('id')->name('superadmin.routines.update');
    Route::patch('/routines/{id}/toggle', [RoutineController::class, 'toggleRoutine'])
        ->whereNumber('id')->name('superadmin.routines.toggle');
    Route::delete('/routines/{id}', [RoutineController::class, 'deleteRoutine'])
        ->whereNumber('id')->name('superadmin.routines.destroy');
});

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/home', [UserClientController::class, 'index'])->name('user.home');
    Route::get('/profile', [UserClientController::class, 'show'])->name('user.profile');
});