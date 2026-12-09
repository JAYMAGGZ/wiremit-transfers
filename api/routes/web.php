<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'Wiremit Transfers API',
        'status'  => 'ok',
        'docs'    => 'See README.md for endpoints',
    ]);
});