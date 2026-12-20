<?php

/*
| Platform support, customer side (Pagezo customer <-> Pagezo support agents).
| Required inside Route::prefix('app')->name('app.')->middleware('verified') in routes/web.php,
| so names start with "app." and URLs with /app. Fully-qualified class names on purpose.
*/

\Illuminate\Support\Facades\Route::get('support', [\App\Http\Controllers\App\PlatformSupportController::class, 'index'])->name('support.index');
\Illuminate\Support\Facades\Route::get('support/search', [\App\Http\Controllers\App\PlatformSupportController::class, 'search'])->middleware('throttle:60,1')->name('support.search');
\Illuminate\Support\Facades\Route::get('support/summary', [\App\Http\Controllers\App\PlatformSupportController::class, 'summary'])->middleware('throttle:60,1')->name('support.summary');
\Illuminate\Support\Facades\Route::get('support/chats', [\App\Http\Controllers\App\PlatformSupportController::class, 'chats'])->middleware('throttle:60,1')->name('support.chats');
\Illuminate\Support\Facades\Route::post('support/chats', [\App\Http\Controllers\App\PlatformSupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
\Illuminate\Support\Facades\Route::get('support/chats/{chat}', [\App\Http\Controllers\App\PlatformSupportController::class, 'poll'])->whereUuid('chat')->middleware('throttle:60,1')->name('support.thread');
\Illuminate\Support\Facades\Route::get('support/chats/{chat}/poll', [\App\Http\Controllers\App\PlatformSupportController::class, 'poll'])->whereUuid('chat')->middleware('throttle:60,1')->name('support.poll');
\Illuminate\Support\Facades\Route::post('support/chats/{chat}/messages', [\App\Http\Controllers\App\PlatformSupportController::class, 'send'])->whereUuid('chat')->middleware('throttle:30,1')->name('support.send');
\Illuminate\Support\Facades\Route::post('support/chats/{chat}/attachments/presign', [\App\Http\Controllers\App\PlatformSupportController::class, 'presign'])->whereUuid('chat')->middleware('throttle:40,1')->name('support.attachments.presign');
\Illuminate\Support\Facades\Route::post('support/chats/{chat}/attachments/complete', [\App\Http\Controllers\App\PlatformSupportController::class, 'complete'])->whereUuid('chat')->middleware('throttle:40,1')->name('support.attachments.complete');
\Illuminate\Support\Facades\Route::post('support/chats/{chat}/rating', [\App\Http\Controllers\App\PlatformSupportController::class, 'rate'])->whereUuid('chat')->middleware('throttle:10,1')->name('support.rate');
\Illuminate\Support\Facades\Route::post('support/chats/{chat}/reopen', [\App\Http\Controllers\App\PlatformSupportController::class, 'reopen'])->whereUuid('chat')->middleware('throttle:10,1')->name('support.reopen');
\Illuminate\Support\Facades\Route::get('support/{chat}', [\App\Http\Controllers\App\PlatformSupportController::class, 'show'])->whereUuid('chat')->name('support.show');
