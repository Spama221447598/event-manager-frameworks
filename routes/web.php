<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
 HEAD

Route::get('/logged_in', function(){
    return view('logged_in.index');
    });

 f5fe564d49d9b915edf037349d39e4429fd556aa
