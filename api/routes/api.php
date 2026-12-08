<?php

use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::select('SELECT 1');

        return response()->json(['status' => 'ok']);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Database unreachable',
        ], 503);
    }
});

Route::post('/transfers', [TransferController::class, 'store']);

Route::get('/transfers/{transfer}', [TransferController::class, 'show'])
    ->whereNumber('transfer');

Route::patch('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])
    ->whereNumber('transfer');

Route::get('/customers/{customer}/transfers', [TransferController::class, 'forCustomer'])
    ->whereNumber('customer');