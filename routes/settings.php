<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {

    Route::post('settings/language', function (
        \Illuminate\Http\Request $request
    ) {
        $validated = $request->validate([
            'locale' => [
                'required',
                \Illuminate\Validation\Rule::in(
                    array_keys(config('localisation.supported'))
                ),
            ],
        ]);

        $request->user()->update([
            'locale' => $validated['locale'],
        ]);

        $request->session()->put(
            'locale',
            $validated['locale']
        );

        return back();
    })->name('language.update');


    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
