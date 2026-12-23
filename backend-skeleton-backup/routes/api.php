<?php

use App\Http\Controllers\PublicChatController;
use App\Http\Middleware\EnsurePublicChatEnabled;
use App\Http\Middleware\LimitPublicChatByIp;
use Illuminate\Support\Facades\Route;

Route::post('/public/chat', PublicChatController::class)
    ->middleware([
        LimitPublicChatByIp::class,
        EnsurePublicChatEnabled::class,
    ]);
