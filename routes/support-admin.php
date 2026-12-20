<?php

/*
| Platform support, agent side. Required inside the authenticated admin group in routes/web.php,
| so names start with "admin." and URLs with the admin prefix. Fully-qualified class names on purpose.
*/

use Illuminate\Support\Facades\Route;

$c = \App\Http\Controllers\Admin\AdminSupportController::class;

Route::get('/support', [$c, 'index'])->name('support.index');
Route::post('/support/settings', [$c, 'settings'])->name('support.settings');
Route::post('/support/canned', [$c, 'cannedStore'])->name('support.canned.store');
Route::delete('/support/canned/{reply}', [$c, 'cannedDestroy'])->whereUuid('reply')->name('support.canned.destroy');
Route::get('/support/{chat}', [$c, 'show'])->whereUuid('chat')->name('support.show');
Route::get('/support/{chat}/poll', [$c, 'poll'])->whereUuid('chat')->name('support.poll');
Route::post('/support/{chat}/send', [$c, 'send'])->whereUuid('chat')->middleware('throttle:60,1')->name('support.send');
Route::post('/support/{chat}/join', [$c, 'join'])->whereUuid('chat')->name('support.join');
Route::post('/support/{chat}/leave', [$c, 'leave'])->whereUuid('chat')->name('support.leave');
Route::post('/support/{chat}/assign', [$c, 'assign'])->whereUuid('chat')->name('support.assign');
Route::post('/support/{chat}/update', [$c, 'update'])->whereUuid('chat')->name('support.update');
Route::post('/support/{chat}/close', [$c, 'close'])->whereUuid('chat')->name('support.close');
Route::post('/support/{chat}/merge', [$c, 'merge'])->whereUuid('chat')->name('support.merge');
Route::post('/support/{chat}/reopen', [$c, 'reopen'])->whereUuid('chat')->name('support.reopen');
Route::post('/support/{chat}/attachments/presign', [$c, 'presign'])->whereUuid('chat')->name('support.attachments.presign');
Route::post('/support/{chat}/attachments/complete', [$c, 'complete'])->whereUuid('chat')->name('support.attachments.complete');
