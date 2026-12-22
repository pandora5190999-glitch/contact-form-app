<?php

namespace App\Http\Controllers;

use App\Http\Requests\TagRequest;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    // タグの更新
    public function update(TagRequest $request, Tag $tag)
    {
        $tag->update($request->validated());

        return redirect()->route('admin');
    }

    // タグの削除
    public function destroy(Tag $tag)
    {
        DB::transaction(function () use ($tag) {
            $tag->contacts()->detach();
            $tag->delete();
        });

        return redirect()->route('admin');
    }
}
