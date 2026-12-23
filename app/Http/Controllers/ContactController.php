<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    // お問い合わせ入力画面
    public function index()
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('contact.index', compact(
            'categories',
            'tags'
        ));
    }

    // お問い合わせ確認画面
    public function confirm(ContactRequest $request)
    {
        $contact = $request->validated();

        $request->flashOnly([
            'last_name',
            'first_name',
            'gender',
            'email',
            'tel',
            'tel1',
            'tel2',
            'tel3',
            'address',
            'building',
            'category_id',
            'tag_ids',
            'detail',
        ]);

        $category = Category::findOrFail(
            $contact['category_id']
        );

        $tags = Tag::whereIn(
            'id',
            $contact['tag_ids'] ?? []
        )->get();

        return view('contact.confirm', compact(
            'contact',
            'category',
            'tags'
        ));
    }

    // お問い合わせ登録処理
    public function store(ContactRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {

            $contact = Contact::create(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->sync(
                $validated['tag_ids'] ?? []
            );
        });

        return redirect()->route('contact.thanks');
    }

    // サンクスページ
    public function thanks()
    {
        return view('contact.thanks');
    }
}
