<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::controller(ChatController::class)->middleware(['auth'])->group(function () {
    Route::get('/message', 'message')->name('message');
    Route::get('/new_message', 'new_message')->name('new.message');
    Route::get('/chat/inbox/{reciver}/{product?}/', 'chat')->name('chat');

    Route::POST('/chat/save', 'chat_save')->name('chat.save');
});
