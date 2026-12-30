<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('shows/create', 'pages.programme-form')->name('shows.create');
    Route::livewire('shows/{programme}/edit', 'pages.programme-form')->name('shows.edit');
    Route::livewire('analytics', 'pages.analytics')->name('analytics');
    Route::livewire('news/create', 'pages.post-form')->name('news.create');
    Route::livewire('news/{post}/edit', 'pages.post-form')->name('news.edit');
    Route::livewire('pages/create', 'pages.page-form')->name('pages.create');
    Route::livewire('news-tags', 'pages.news-tags')->name('news-tags');
    Route::livewire('news-categories', 'pages.news-categories')->name('news-categories');
    Route::livewire('programme-categories', 'pages.programme-categories')->name('programme-categories');
    Route::livewire('admin', 'pages.admin')->name('admin');
    Route::livewire('pages', 'pages.pages')->name('pages');

    Route::livewire('schedule', 'pages.schedule')->name('schedule');
    Route::livewire('shows', 'pages.shows')->name('shows');
    Route::livewire('presenters', 'pages.presenters')->name('presenters');
    Route::livewire('presenters/create', 'pages.presenter-form')->name('presenters.create');
    Route::livewire('presenters/{presenter}/edit', 'pages.presenter-form')->name('presenters.edit');
    Route::livewire('podcasts', 'pages.podcasts')->name('podcasts');
    Route::livewire('news', 'pages.news')->name('news');
    Route::livewire('media', 'pages.media')->name('media');
    Route::livewire('advertising', 'pages.advertising')->name('advertising');
    Route::livewire('advertising/create', 'pages.advertising-form')->name('advertising.create');
    Route::livewire('advertising/placements', 'pages.advertising-placements')->name('advertising.placements');
    Route::livewire('advertising/creatives', 'pages.advertising-creatives')->name('advertising.creatives');

    Route::livewire('site-settings', 'pages.site-settings')
    ->middleware('can:manage-settings')
    ->name('site-settings');
    
    Route::livewire('users', 'pages.users')
    ->name('users');

    Route::livewire('users/create', 'pages.user-form')
        ->name('users.create');

    Route::livewire('users/groups', 'pages.user-groups')
        ->name('users.groups');

    Route::livewire('users/{user}/edit', 'pages.user-form')
        ->name('users.edit');
});

require __DIR__.'/settings.php';
