<?php
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {

    Route::get('/admin', function () {
        $categories = Category::all();
        $contacts = Contact::paginate(7);
        $tags = Tag::all();

        return view('admin.index', compact(
            'categories',
            'contacts',
            'tags'
        ));
    })->name('admin');

});