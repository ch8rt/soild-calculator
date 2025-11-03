<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('ui');
});

Route::match(['get', 'post'], '/calc', function () {
    return view('calc');
});