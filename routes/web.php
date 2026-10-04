<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/auth/login'));
Route::get('/auth/{any}', fn () => view('index_login'))->where('any', '.*')->name('auth');
Route::get('/user/{any}', fn () => view('index'))->where('any', '.*')->name('user');
