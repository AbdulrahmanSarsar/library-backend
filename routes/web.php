<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Readable API contract (built from docs/api/openapi.yaml by `npm run docs`).
Route::get('/docs', fn () => response()->file(public_path('docs/index.html')));
