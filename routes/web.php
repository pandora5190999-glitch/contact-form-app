<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

// お問い合わせ画面（認証不要）
Route::get('/', [ContactController::class, 'index'])
    ->name('contact.index');

Route::post('/contacts/confirm', [ContactController::class, 'confirm'])
    ->name('contact.confirm');

Route::post('/contacts', [ContactController::class, 'store'])
    ->name('contact.store');

Route::get('/thanks', [ContactController::class, 'thanks'])
    ->name('contact.thanks');

// 管理画面（認証必須）
Route::middleware('auth')->group(function () {

    Route::get('/admin', [CategoryController::class, 'index'])
        ->name('admin');

    Route::get('/admin/contacts/{contact}', [CategoryController::class, 'show'])
        ->name('admin.show');

    Route::get('/contacts/export', [CategoryController::class, 'export'])
        ->name('contacts.export');

    Route::post('/admin/tags', [CategoryController::class, 'storeTag'])
        ->name('admin.tags.store');

    Route::get('/admin/tags/{tag}/edit', [CategoryController::class, 'editTag'])
        ->name('admin.tags.edit');

    Route::put('/admin/tags/{tag}', [TagController::class, 'update'])
        ->name('admin.tags.update');

    Route::delete('/admin/tags/{tag}', [TagController::class, 'destroy'])
        ->name('admin.tags.destroy');

    Route::delete('/admin/contacts/{contact}', [CategoryController::class, 'destroy'])
        ->name('admin.contacts.destroy');
});
