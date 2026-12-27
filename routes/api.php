<?php


// Raidió na Life — Broadcasting API v1

\Illuminate\Support\Facades\Route::prefix('v1')->group(function () {
    $controller = \App\Http\Controllers\Api\V1\BroadcastController::class;

    \Illuminate\Support\Facades\Route::get('programmes', [$controller, 'programmesIndex']);
    \Illuminate\Support\Facades\Route::get('programmes/{id}', [$controller, 'programmeShow'])->whereNumber('id');
    \Illuminate\Support\Facades\Route::get('programmes/{id}/schedule', [$controller, 'programmeSchedule'])->whereNumber('id');
    \Illuminate\Support\Facades\Route::get('schedule', [$controller, 'scheduleIndex']);
    \Illuminate\Support\Facades\Route::get('schedule/{day}', [$controller, 'scheduleDay'])->whereNumber('day');
});


// Raidió na Life — Calendar API

\Illuminate\Support\Facades\Route::prefix('v1')->group(function () {
    $controller = \App\Http\Controllers\Api\V1\BroadcastCalendarController::class;

    \Illuminate\Support\Facades\Route::get('schedule/today', [$controller, 'today']);
    \Illuminate\Support\Facades\Route::get('schedule/week', [$controller, 'week']);
    \Illuminate\Support\Facades\Route::get('schedule/date', [$controller, 'date']);
    \Illuminate\Support\Facades\Route::get('broadcasts/now', [$controller, 'now']);
});

Route::get('/v1/ticker', \App\Http\Controllers\Api\V1\TickerController::class);


// Public presenter directory

Route::prefix('v1')->group(function () {
    Route::get('presenters', [
        \App\Http\Controllers\Api\V1\PresenterController::class,
        'index',
    ]);

    Route::get('presenters/{slug}', [
        \App\Http\Controllers\Api\V1\PresenterController::class,
        'show',
    ]);
});


// Raidió na Life — Public news API

Route::prefix('v1')->group(function () {
    Route::get('posts', [
        \App\Http\Controllers\Api\V1\PostController::class,
        'index',
    ]);

    Route::get('posts/{identifier}', [
        \App\Http\Controllers\Api\V1\PostController::class,
        'show',
    ]);
});
