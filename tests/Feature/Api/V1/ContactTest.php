<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/v1/contacts';

    // お問い合わせ一覧をJSON形式で取得できる
    public function test_contacts_can_be_retrieved(): void
    {
        Contact::factory()->count(3)->create();

        $response = $this->getJson(self::BASE_URL);

        $response->assertOk();

        $response->assertJsonCount(3, 'data');

        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'category' => [
                        'id',
                        'content',
                    ],
                    'tags',
                    'created_at',
                    'updated_at',
                ],
            ],
            'meta' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
            ],
        ]);

        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonPath('meta.per_page', 20);
    }

    // キーワードでお問い合わせを検索できる
    public function test_contacts_can_be_searched_by_keyword(): void
    {
        $contact = Contact::factory()->create([
            'last_name' => '山田',
            'first_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '次郎',
            'email' => 'sato@example.com',
        ]);

        foreach (['山田', '太郎', 'yamada'] as $keyword) {
            $response = $this->getJson(
                self::BASE_URL.'?'.http_build_query([
                    'keyword' => $keyword,
                ])
            );

            $response->assertOk();
            $response->assertJsonCount(1, 'data');

            $response->assertJsonPath(
                'data.0.id',
                $contact->id
            );
        }
    }

    // 性別・カテゴリ・日付で検索できる
    public function test_contacts_can_be_filtered(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        $contact = Contact::factory()->create([
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-20 10:00:00',
        ]);

        Contact::factory()->create([
            'gender' => 2,
            'category_id' => $category->id,
            'created_at' => '2026-12-20 10:00:00',
        ]);

        Contact::factory()->create([
            'gender' => 1,
            'category_id' => $otherCategory->id,
            'created_at' => '2026-12-20 10:00:00',
        ]);

        Contact::factory()->create([
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-19 10:00:00',
        ]);

        $filters = [
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-20',
        ];

        // 各検索条件を個別に検証
        foreach ($filters as $key => $value) {
            $response = $this->getJson(
                self::BASE_URL.'?'.http_build_query([
                    $key => $value,
                ])
            );

            $response->assertOk();
            $response->assertJsonCount(3, 'data');
        }

        // 複数の検索条件を組み合わせて検証
        $response = $this->getJson(
            self::BASE_URL.'?'.http_build_query($filters)
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $response->assertJsonPath(
            'data.0.id',
            $contact->id
        );
    }

    // ページネーションが正しく機能する
    public function test_contacts_are_paginated(): void
    {
        Contact::factory()->count(25)->create();

        $response = $this->getJson(
            self::BASE_URL.'?per_page=10&page=1'
        );

        $response->assertOk();
        $response->assertJsonCount(10, 'data');
        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.last_page', 3);
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 25);

        $secondPage = $this->getJson(
            self::BASE_URL.'?per_page=10&page=2'
        );

        $secondPage->assertOk();
        $secondPage->assertJsonCount(10, 'data');
        $secondPage->assertJsonPath('meta.current_page', 2);

        $thirdPage = $this->getJson(
            self::BASE_URL.'?per_page=10&page=3'
        );

        $thirdPage->assertOk();
        $thirdPage->assertJsonCount(5, 'data');
        $thirdPage->assertJsonPath('meta.current_page', 3);

        // 各ページで同じデータが重複していないこと
        $firstIds = collect(
            $response->json('data')
        )->pluck('id');

        $secondIds = collect(
            $secondPage->json('data')
        )->pluck('id');

        $thirdIds = collect(
            $thirdPage->json('data')
        )->pluck('id');

        $this->assertCount(
            25,
            $firstIds
                ->concat($secondIds)
                ->concat($thirdIds)
                ->unique()
        );
    }

    // 不正な検索条件の場合は422を返す
    public function test_invalid_search_conditions_return_422(): void
    {
        $invalidFilters = [
            'gender' => 4,
            'category_id' => 999999,
            'date' => 'invalid-date',
            'page' => 0,
            'per_page' => 101,
            'keyword' => str_repeat('あ', 256),
        ];

        foreach ($invalidFilters as $key => $value) {
            $response = $this->getJson(
                self::BASE_URL.'?'.http_build_query([
                    $key => $value,
                ])
            );

            $response->assertUnprocessable();

            $response->assertJsonValidationErrors([
                $key,
            ]);
        }
    }

    // お問い合わせ詳細をJSON形式で取得できる
    public function test_contact_details_can_be_retrieved(): void
    {
        $category = Category::factory()->create([
            'content' => '商品について',
        ]);

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '北海道札幌市',
            'building' => 'テストビル',
            'detail' => 'テスト用のお問い合わせです。',
        ]);

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $contact->tags()->attach($tag->id);

        $response = $this->getJson(
            self::BASE_URL.'/'.$contact->id
        );

        $response->assertOk();

        $response->assertJsonStructure([
            'data' => [
                'id',
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'building',
                'detail',
                'category' => [
                    'id',
                    'content',
                ],
                'tags' => [
                    '*' => [
                        'id',
                        'name',
                    ],
                ],
                'created_at',
                'updated_at',
            ],
        ]);

        $response->assertJsonPath(
            'data.id',
            $contact->id
        );

        $response->assertJsonPath(
            'data.last_name',
            '山田'
        );

        $response->assertJsonPath(
            'data.first_name',
            '太郎'
        );

        $response->assertJsonPath(
            'data.email',
            'yamada@example.com'
        );

        $response->assertJsonPath(
            'data.category.id',
            $category->id
        );

        $response->assertJsonPath(
            'data.category.content',
            '商品について'
        );

        $response->assertJsonCount(1, 'data.tags');

        $response->assertJsonPath(
            'data.tags.0.id',
            $tag->id
        );

        $response->assertJsonPath(
            'data.tags.0.name',
            '重要'
        );
    }

    // 存在しないお問い合わせIDの場合は404を返す
    public function test_nonexistent_contact_returns_404(): void
    {
        $response = $this->getJson(
            self::BASE_URL.'/999999'
        );

        $response->assertNotFound();

        $response->assertExactJson([
            'error' => 'お問い合わせが見つかりませんでした。',
        ]);
    }

    // 正しいお問い合わせデータを生成する
    private function validContactData(): array
    {
        $category = Category::factory()->create();

        $tags = Tag::factory()->count(2)->create();

        return [
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'api-test@example.com',
            'tel' => '09012345678',
            'address' => '北海道札幌市',
            'building' => 'テストビル',
            'category_id' => $category->id,
            'detail' => 'APIのお問い合わせ登録テストです。',
            'tag_ids' => $tags->pluck('id')->all(),
        ];
    }

    // お問い合わせ内容の境界値を生成する
    public static function detailLengthProvider(): array
    {
        return [
            '110文字' => [110],
            '111文字' => [111],
            '119文字' => [119],
            '120文字' => [120],
        ];
    }

    /**
     * @dataProvider detailLengthProvider
     */
    public function test_api_can_create_contact_with_valid_detail_length(int $length): void
    {
        $data = $this->validContactData();
        $data['detail'] = str_repeat('あ', $length);

        $response = $this->postJson(
            self::BASE_URL,
            $data
        );

        $response->assertCreated();

        $response->assertJsonPath(
            'data.detail',
            $data['detail']
        );

        $contactId = $response->json('data.id');

        $this->assertDatabaseHas('contacts', [
            'id' => $contactId,
            'detail' => $data['detail'],
        ]);

        $contact = Contact::findOrFail($contactId);

        $this->assertSame($data['detail'], $contact->detail);
        $this->assertSame($length, mb_strlen($contact->detail));
        $this->assertDatabaseCount('contacts', 1);
    }

    /**
     * @dataProvider detailLengthProvider
     */
    public function test_api_can_update_contact_with_valid_detail_length(int $length): void
    {
        $contact = Contact::factory()->create();

        $data = $this->validContactData();
        $data['detail'] = str_repeat('あ', $length);

        $response = $this->putJson(
            self::BASE_URL.'/'.$contact->id,
            $data
        );

        $response->assertOk();

        $response->assertJsonPath(
            'data.id',
            $contact->id
        );

        $response->assertJsonPath(
            'data.detail',
            $data['detail']
        );

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'detail' => $data['detail'],
        ]);

        $contact->refresh();

        $this->assertSame($data['detail'], $contact->detail);
        $this->assertSame($length, mb_strlen($contact->detail));
        $this->assertDatabaseCount('contacts', 1);
    }

    // お問い合わせとタグを登録できる
    public function test_contact_can_be_created(): void
    {
        $data = $this->validContactData();

        $response = $this->postJson(
            self::BASE_URL,
            $data
        );

        $response->assertCreated();

        $response->assertJsonPath(
            'data.last_name',
            $data['last_name']
        );

        $response->assertJsonPath(
            'data.first_name',
            $data['first_name']
        );

        $response->assertJsonPath(
            'data.email',
            $data['email']
        );

        $response->assertJsonPath(
            'data.category.id',
            $data['category_id']
        );

        $response->assertJsonCount(2, 'data.tags');

        $contactId = $response->json('data.id');

        // お問い合わせがDBに保存されていること
        $this->assertDatabaseHas('contacts', [
            'id' => $contactId,
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'gender' => $data['gender'],
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'category_id' => $data['category_id'],
            'detail' => $data['detail'],
        ]);

        // 中間テーブルにタグが登録されていること
        foreach ($data['tag_ids'] as $tagId) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contactId,
                'tag_id' => $tagId,
            ]);
        }

        // レスポンスのタグIDも一致すること
        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            collect($response->json('data.tags'))
                ->pluck('id')
                ->all()
        );

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
    }

    // 不正な入力データの場合は422を返す
    public function test_invalid_contact_data_returns_422(): void
    {
        // 必須項目が未入力の場合
        $response = $this->postJson(
            self::BASE_URL,
            []
        );

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'last_name',
            'first_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ]);

        // 入力形式が不正な場合
        $data = $this->validContactData();

        $data['gender'] = 4;
        $data['email'] = 'invalid-email';
        $data['tel'] = '090-1234-5678';
        $data['category_id'] = 999999;
        $data['detail'] = str_repeat('あ', 121);
        $data['tag_ids'] = [999999];

        $response = $this->postJson(
            self::BASE_URL,
            $data
        );

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'gender',
            'email',
            'tel',
            'category_id',
            'detail',
            'tag_ids.0',
        ]);

        // 不正なデータが保存されていないこと
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    // お問い合わせとタグを更新できる
    public function test_contact_can_be_updated(): void
    {
        $contact = Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '次郎',
            'email' => 'old@example.com',
        ]);

        $oldTag = Tag::factory()->create();

        $contact->tags()->attach($oldTag->id);

        $data = $this->validContactData();

        $data['last_name'] = '高橋';
        $data['first_name'] = '一郎';
        $data['gender'] = 2;
        $data['email'] = 'updated@example.com';
        $data['tel'] = '08012345678';
        $data['address'] = '北海道旭川市';
        $data['building'] = '更新後のビル';
        $data['detail'] = '更新後のお問い合わせ内容です。';

        $response = $this->putJson(
            self::BASE_URL.'/'.$contact->id,
            $data
        );

        $response->assertOk();

        $response->assertJsonPath(
            'data.id',
            $contact->id
        );

        $response->assertJsonPath(
            'data.last_name',
            $data['last_name']
        );

        $response->assertJsonPath(
            'data.first_name',
            $data['first_name']
        );

        $response->assertJsonPath(
            'data.email',
            $data['email']
        );

        $response->assertJsonPath(
            'data.detail',
            $data['detail']
        );

        $response->assertJsonPath(
            'data.category.id',
            $data['category_id']
        );

        $response->assertJsonCount(2, 'data.tags');

        // お問い合わせ情報が更新されていること
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'gender' => $data['gender'],
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'category_id' => $data['category_id'],
            'detail' => $data['detail'],
        ]);

        // 更新前の情報が残っていないこと
        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
            'email' => 'old@example.com',
        ]);

        // 古いタグとの関連付けが解除されていること
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $oldTag->id,
        ]);

        // 新しいタグとの関連付けが登録されていること
        foreach ($data['tag_ids'] as $tagId) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);
        }

        // レスポンスのタグIDが一致すること
        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            collect($response->json('data.tags'))
                ->pluck('id')
                ->all()
        );

        // 古いタグ自体は削除されていないこと
        $this->assertDatabaseHas('tags', [
            'id' => $oldTag->id,
        ]);

        // 新規登録ではなく更新されていること
        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
    }

    // 存在しないお問い合わせの更新は404を返す
    public function test_updating_nonexistent_contact_returns_404(): void
    {
        $data = $this->validContactData();

        $response = $this->putJson(
            self::BASE_URL.'/999999',
            $data
        );

        $response->assertNotFound();

        $response->assertExactJson([
            'error' => 'お問い合わせが見つかりませんでした。',
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    // 不正な更新データの場合は422を返す
    public function test_invalid_update_data_returns_422(): void
    {
        $contact = Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '次郎',
            'email' => 'original@example.com',
        ]);

        $oldTag = Tag::factory()->create();

        $contact->tags()->attach($oldTag->id);

        $originalData = $contact->getAttributes();

        // 必須項目が未入力の場合
        $response = $this->putJson(
            self::BASE_URL.'/'.$contact->id,
            []
        );

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'last_name',
            'first_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ]);

        // 入力形式が不正な場合
        $data = $this->validContactData();

        $data['gender'] = 4;
        $data['email'] = 'invalid-email';
        $data['tel'] = '090-1234-5678';
        $data['category_id'] = 999999;
        $data['detail'] = str_repeat('あ', 121);
        $data['tag_ids'] = [999999];

        $response = $this->putJson(
            self::BASE_URL.'/'.$contact->id,
            $data
        );

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'gender',
            'email',
            'tel',
            'category_id',
            'detail',
            'tag_ids.0',
        ]);

        // 更新前のデータが変更されていないこと
        $this->assertEquals(
            $originalData,
            $contact->fresh()->getAttributes()
        );

        // 更新前のタグとの関連付けが残っていること
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $oldTag->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 1);
    }

    // お問い合わせを削除できる
    public function test_contact_can_be_deleted(): void
    {
        $contact = Contact::factory()->create();

        $otherContact = Contact::factory()->create();

        $response = $this->deleteJson(
            self::BASE_URL.'/'.$contact->id
        );

        $response->assertNoContent();

        // 指定したお問い合わせが削除されていること
        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        // 他のお問い合わせは削除されていないこと
        $this->assertDatabaseHas('contacts', [
            'id' => $otherContact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
    }

    // 存在しないお問い合わせの削除は404を返す
    public function test_deleting_nonexistent_contact_returns_404(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->deleteJson(
            self::BASE_URL.'/999999'
        );

        $response->assertNotFound();

        $response->assertExactJson([
            'error' => 'お問い合わせが見つかりませんでした。',
        ]);

        // 既存のお問い合わせに影響がないこと
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
    }

    // お問い合わせ削除時に中間テーブルの関連データも削除される
    public function test_contact_tag_relations_are_deleted(): void
    {
        $contact = Contact::factory()->create();

        $otherContact = Contact::factory()->create();

        $tags = Tag::factory()->count(2)->create();

        $tagIds = $tags->pluck('id')->all();

        $contact->tags()->attach($tagIds);

        // 他のお問い合わせにも同じタグを関連付ける
        $otherContact->tags()->attach($tagIds);

        $this->assertDatabaseCount('contact_tag', 4);

        $response = $this->deleteJson(
            self::BASE_URL.'/'.$contact->id
        );

        $response->assertNoContent();

        // お問い合わせが削除されていること
        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        // 削除対象の関連データが残っていないこと
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
        ]);

        foreach ($tagIds as $tagId) {
            // タグ自体は削除されていないこと
            $this->assertDatabaseHas('tags', [
                'id' => $tagId,
            ]);

            // 他のお問い合わせの関連データは保持されること
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $otherContact->id,
                'tag_id' => $tagId,
            ]);
        }

        $this->assertDatabaseHas('contacts', [
            'id' => $otherContact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
        $this->assertDatabaseCount('tags', 2);
    }
}
