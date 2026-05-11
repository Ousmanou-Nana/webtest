<?php


use Illuminate\Support\Facades\Route;

Route::prefix("api")
    ->group(function () {
       Route::prefix("v1")
           ->group(function () {
              require_once __DIR__.'/api.v1.php';});
    });
