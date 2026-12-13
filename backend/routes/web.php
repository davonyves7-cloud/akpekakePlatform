<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['name' => 'AKPEKAKA API', 'docs' => '/documentation/API.md', 'health' => '/up']));
