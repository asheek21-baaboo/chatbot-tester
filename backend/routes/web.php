<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\ScenarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', RunController::class)->name('run');

Route::resource('connections', ConnectionController::class)->except('show');
Route::post('connections/{connection}/test', [ConnectionController::class, 'test'])->name('connections.test');

Route::resource('scenarios', ScenarioController::class)->except('show');

Route::controller(ChatController::class)->prefix('chats')->name('chats.')->group(function () {
    Route::post('/', 'store')->name('store');
    Route::get('{chat}', 'show')->name('show');
    Route::delete('{chat}', 'destroy')->name('destroy');
    Route::post('{chat}/message', 'message')->name('message');
    Route::post('{chat}/pick', 'pick')->name('pick');
    Route::post('{chat}/advance', 'advance')->name('advance');
    Route::post('{chat}/refresh', 'refresh')->name('refresh');
});
