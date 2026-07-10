<?php

use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', SearchController::class)->name('posts.search');
Route::get('/posts/{post}', function (\App\Models\Post $post) {
    return view('posts.show', ['post' => $post]);
})->name('posts.show');
