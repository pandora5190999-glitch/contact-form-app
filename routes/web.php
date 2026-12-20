<?php
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Http\Controllers\CategoryController;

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

});