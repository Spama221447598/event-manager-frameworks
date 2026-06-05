<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/logged_in', function(){
    return view('logged_in.index');
    });


