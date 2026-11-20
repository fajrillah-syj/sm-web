<?php

use App\Http\Controllers\Api\KpopApiController;
use App\Http\Middleware\CekAgenAktif;
use Illuminate\Support\Facades\Route;

Route::prefix('kpop')->middleware(CekAgenAktif::class)->group(function () {
    Route::get('/agencies', [KpopApiController::class, 'agencies']);
    Route::get('/groups', [KpopApiController::class, 'groups']);
    Route::get('/groups/{id}', [KpopApiController::class, 'showGroup']);
    Route::post('/groups', [KpopApiController::class, 'storeGroup']);
    Route::put('/groups/{id}', [KpopApiController::class, 'updateGroup']);
    Route::delete('/groups/{id}', [KpopApiController::class, 'destroyGroup']);
    Route::get('/artists', [KpopApiController::class, 'artists']);
    Route::get('/albums', [KpopApiController::class, 'albums']);
});