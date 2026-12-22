<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(IndexContactRequest $request)
    {
        $validated = $request->validated();

        $query = Contact::with(['category', 'tags']);

        // キーワード検索
        if ($request->filled('keyword')) {
            $keyword = $validated['keyword'];

            $query->where(function ($q) use ($keyword) {
                $q->where('first_name', 'like', "%{$keyword}%")
                    ->orWhere('last_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        // 性別検索
        if ($request->filled('gender')) {
            $query->where('gender', $validated['gender']);
        }

        // カテゴリ検索
        if ($request->filled('category_id')) {
            $query->where(
                'category_id',
                $validated['category_id']
            );
        }

        // 日付検索
        if ($request->filled('date')) {
            $query->whereDate(
                'created_at',
                $validated['date']
            );
        }

        // ページネーション
        $perPage = $validated['per_page'] ?? 20;

        $contacts = $query->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return ContactResource::collection($contacts);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreContactRequest $request)
    {
        $validated = $request->validated();

        $contact = DB::transaction(function () use ($validated) {

            $tagIds = $validated['tag_ids'] ?? [];

            $contact = Contact::create(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->attach(
                array_unique($tagIds)
            );

            return $contact;
        });

        $contact->load(['category', 'tags']);

        return (new ContactResource($contact))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Contact $contact)
    {
        $contact->load(['category', 'tags']);

        return new ContactResource($contact);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateContactRequest $request,
        Contact $contact
    ) {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $contact) {

            $tagIds = $validated['tag_ids'] ?? [];

            $contact->update(
                Arr::except($validated, ['tag_ids'])
            );

            $contact->tags()->sync($tagIds);
        });

        $contact->load(['category', 'tags']);

        return new ContactResource($contact);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Contact $contact)
    {
        $contact->delete();

        return response()->json(null, 204);
    }
}
