<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchContactRequest;
use App\Http\Requests\StoreTagRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    // 管理画面・検索結果の表示
    public function index(SearchContactRequest $request)
    {
        Gate::authorize('viewAny', Contact::class);

        $contacts = $this->searchQuery($request->validated())
            ->paginate(7)
            ->withQueryString();

        $categories = Category::all();
        $tags = Tag::all();

        return view('admin.index', compact(
            'contacts',
            'categories',
            'tags'
        ));
    }

    // 検索条件の共通処理
    private function searchQuery(array $filters)
    {
        $query = Contact::with(['category', 'tags']);

        if (! empty($filters['name'])) {
            $name = $filters['name'];

            $query->where(function ($q) use ($name) {
                $q->where('last_name', 'like', "%{$name}%")
                    ->orWhere('first_name', 'like', "%{$name}%")
                    ->orWhere('email', 'like', "%{$name}%")
                    ->orWhereRaw(
                        'CONCAT(last_name, first_name) LIKE ?',
                        ["%{$name}%"]
                    )
                    ->orWhereRaw(
                        "CONCAT(last_name, ' ', first_name) LIKE ?",
                        ["%{$name}%"]
                    );
            });
        }

        if (! empty($filters['email'])) {
            $query->where(
                'email',
                'like',
                '%'.$filters['email'].'%'
            );
        }

        if (! empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }

        return $query->latest()->orderByDesc('id');
    }

    // お問い合わせ詳細
    public function show(Contact $contact)
    {
        Gate::authorize('view', $contact);

        $contact->load(['category', 'tags']);

        return view('admin.show', compact('contact'));
    }

    // CSVエクスポート
    public function export(SearchContactRequest $request)
    {
        Gate::authorize('export', Contact::class);

        $query = $this->searchQuery($request->validated());

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');

            // UTF-8 BOM
            fwrite($stream, "\xEF\xBB\xBF");

            // ヘッダー行
            fputcsv($stream, [
                'ID',
                '氏名',
                '性別',
                'メール',
                '電話',
                '住所',
                '建物',
                'カテゴリ',
                '内容',
                '作成日時',
            ], ',', '"', '');

            foreach ($query->lazy(500) as $contact) {
                $gender = match ((int) $contact->gender) {
                    1 => '男性',
                    2 => '女性',
                    3 => 'その他',
                    default => '',
                };

                fputcsv($stream, [
                    $contact->id,
                    $contact->last_name.' '.$contact->first_name,
                    $gender,
                    $contact->email,
                    $contact->tel,
                    $contact->address,
                    $contact->building,
                    $contact->category?->content,
                    $contact->detail,
                    $contact->created_at->format('Y-m-d H:i:s'),
                ], ',', '"', '');
            }

            fclose($stream);

        }, 'contacts.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // タグ追加
    public function storeTag(StoreTagRequest $request)
    {
        Tag::create($request->validated());

        return redirect()->route('admin');
    }

    // タグ編集画面
    public function editTag(Tag $tag)
    {
        return view('admin.tags.edit', compact('tag'));
    }

    public function destroy(Contact $contact)
    {
        Gate::authorize('delete', $contact);

        DB::transaction(function () use ($contact) {
            $contact->tags()->detach();
            $contact->delete();
        });

        return redirect()->route('admin');
    }
}
