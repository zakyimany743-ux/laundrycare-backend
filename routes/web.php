<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'LaundryCare API',
    'group' => 'Kelompok 7',
    'course' => 'Mobile Programming 2026',
    'docs' => '/api/health',
]));
