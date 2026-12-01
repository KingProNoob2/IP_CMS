<?php

use Illuminate\Support\Facades\Route;

// All non-API routes render the Vue CMS application
Route::get('/{any}', function () {
    return view('app');
})->where('any', '^(?!api(?:/|$)).*');
