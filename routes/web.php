<?php

use Illuminate\Support\Facades\Route;

// The React SPA owns every page; JSON endpoints live under /api (ADR-0001).
Route::view('/{path?}', 'app')->where('path', '^(?!(api|sanctum)(/|$)).*$');
