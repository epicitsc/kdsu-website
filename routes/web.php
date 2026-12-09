<?php

use App\Http\Controllers\InterestController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{slug}', [NewsController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('news.show');

Route::post('/register-interest', [InterestController::class, 'store'])
    ->middleware('throttle:register-interest')
    ->name('register-interest');

// Catch-all for CMS pages – must stay last. Slugs are restricted to [a-z0-9-]
// and never shadow the admin panel or framework paths.
$reserved = implode('|', array_map('preg_quote', [config('kdsu.admin_path'), 'livewire', 'filament', 'storage', 'up']));
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '(?!(?:'.$reserved.')$)[a-z0-9-]+')
    ->name('page.show');
