<?php

use App\Http\Controllers\ProductSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/search/catalogue', ProductSearchController::class)
    ->middleware('throttle:storefront-search')
    ->name('api.search.catalogue');
