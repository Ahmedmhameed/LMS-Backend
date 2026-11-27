<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->away((string) config('app.frontend_url')));
