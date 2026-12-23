<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    // 管理画面の表示
    public function test_admin_page_can_be_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/admin');

        $response->assertStatus(200);
        $response->assertViewIs('admin.index');
        $response->assertViewHas('contacts');
    }

    // お問い合わせ一覧の表示
    public function test_contacts_can_be_displayed(): void
    {
        $user = User::factory()->create();

        $contact = Contact::factory()->create([
            'first_name' => '太郎',
            'last_name' => '山田',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertSee('太郎');
    }

    // 名前による検索
    public function test_contacts_can_be_searched_by_name(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'last_name' => '山田',
        ]);

        Contact::factory()->create([
            'last_name' => '佐藤',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?'.http_build_query([
                'name' => '山田',
            ]));

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertDontSee('佐藤');
    }

    // メールアドレスによる検索
    public function test_contacts_can_be_searched_by_email(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'email' => 'sato@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?email=yamada');

        $response->assertStatus(200);
        $response->assertSee('yamada@example.com');
        $response->assertDontSee('sato@example.com');
    }

    // 性別による検索
    public function test_contacts_can_be_searched_by_gender(): void
    {
        $user = User::factory()->create();

        $male = Contact::factory()->create([
            'gender' => 1,
        ]);

        $female = Contact::factory()->create([
            'gender' => 2,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?gender=1');

        $response->assertStatus(200);
        $response->assertSee($male->email);
        $response->assertDontSee($female->email);
    }

    // カテゴリによる検索
    public function test_contacts_can_be_searched_by_category(): void
    {
        $user = User::factory()->create();

        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        $contact1 = Contact::factory()->create([
            'category_id' => $category1->id,
        ]);

        $contact2 = Contact::factory()->create([
            'category_id' => $category2->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?category_id='.$category1->id);

        $response->assertStatus(200);
        $response->assertSee($contact1->email);
        $response->assertDontSee($contact2->email);
    }

    // 日付による検索
    public function test_contacts_can_be_searched_by_date(): void
    {
        $user = User::factory()->create();

        $contact1 = Contact::factory()->create([
            'created_at' => '2026-12-19 10:00:00',
        ]);

        $contact2 = Contact::factory()->create([
            'created_at' => '2026-12-20 10:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?date=2026-12-19');

        $response->assertStatus(200);
        $response->assertSee($contact1->email);
        $response->assertDontSee($contact2->email);
    }

    // ページネーション（1ページ7件）
    public function test_contacts_are_paginated(): void
    {
        $user = User::factory()->create();

        Contact::factory()->count(10)->create();

        $response = $this->actingAs($user)
            ->get('/admin');

        $response->assertStatus(200);

        $contacts = $response->viewData('contacts');

        $this->assertCount(7, $contacts);
        $this->assertEquals(10, $contacts->total());
        $this->assertEquals(2, $contacts->lastPage());

        $response = $this->actingAs($user)
            ->get('/admin?page=2');

        $response->assertStatus(200);

        $this->assertCount(
            3,
            $response->viewData('contacts')
        );
    }

    // 検索条件のリセット
    public function test_search_conditions_can_be_reset(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'last_name' => '山田',
        ]);

        Contact::factory()->create([
            'last_name' => '佐藤',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?'.http_build_query([
                'name' => '山田',
            ]));

        $response->assertDontSee('佐藤');

        $response = $this->actingAs($user)
            ->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertSee('佐藤');
    }

    // CSVエクスポート
    public function test_contacts_can_be_exported(): void
    {
        $user = User::factory()->create();

        $contact = Contact::factory()->create();

        $response = $this->actingAs($user)
            ->get('/contacts/export');

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $this->assertStringContainsString(
            $contact->email,
            $response->streamedContent()
        );
    }

    // 検索結果のみCSVエクスポート
    public function test_filtered_contacts_can_be_exported(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'email' => 'sato@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get('/contacts/export?email=yamada');

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString(
            'yamada@example.com',
            $content
        );

        $this->assertStringNotContainsString(
            'sato@example.com',
            $content
        );
    }

    // CSVは検索条件がない場合に新しい順で出力される
    public function test_csv_exports_contacts_in_latest_order(): void
    {
        $user = User::factory()->create();

        $oldContact = Contact::factory()->create([
            'email' => 'old@example.com',
            'created_at' => '2026-12-19 10:00:00',
        ]);

        $newContact = Contact::factory()->create([
            'email' => 'new@example.com',
            'created_at' => '2026-12-20 10:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/contacts/export');

        $response->assertOk();
        $response->assertDownload('contacts.csv');

        $csv = $response->streamedContent();

        $oldPosition = strpos(
            $csv,
            $oldContact->email
        );

        $newPosition = strpos(
            $csv,
            $newContact->email
        );

        $this->assertNotFalse($oldPosition);
        $this->assertNotFalse($newPosition);

        $this->assertTrue(
            $newPosition < $oldPosition
        );
    }

    // CSV出力時に不正な性別を拒否する
    public function test_csv_export_rejects_invalid_gender(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/admin')
            ->get('/contacts/export?gender=4');

        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors('gender');
    }

    // CSV出力時に存在しないカテゴリを拒否する
    public function test_csv_export_rejects_nonexistent_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/admin')
            ->get('/contacts/export?category_id=999999');

        $response->assertRedirect('/admin');

        $response->assertSessionHasErrors(
            'category_id'
        );
    }

    // 管理画面の検索時に不正な性別を拒否する
    public function test_admin_search_rejects_invalid_gender(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/admin')
            ->get('/admin?gender=4');

        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors('gender');
    }

    // キーワードで氏名を検索できる
    public function test_contacts_can_be_searched_by_name_keyword(): void
    {
        $user = User::factory()->create();

        $contact1 = Contact::factory()->create([
            'last_name' => '山田',
            'first_name' => '太郎',
        ]);

        $contact2 = Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '花子',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?'.http_build_query([
                'keyword' => '山田太郎',
                'gender' => 0,
            ]));

        $response->assertOk();
        $response->assertSee($contact1->email);
        $response->assertDontSee($contact2->email);
    }

    // キーワードでメールアドレスを検索できる
    public function test_contacts_can_be_searched_by_email_keyword(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'email' => 'sato@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?'.http_build_query([
                'keyword' => 'yamada@example.com',
                'gender' => 0,
            ]));

        $response->assertOk();
        $response->assertSee('yamada@example.com');
        $response->assertDontSee('sato@example.com');
    }

    // キーワードでメールアドレスの部分一致検索ができる
    public function test_contacts_can_be_searched_by_partial_email_keyword(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'last_name' => '山田',
            'first_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?'.http_build_query([
                'keyword' => 'yamada',
                'gender' => 0,
            ]));

        $response->assertOk();
        $response->assertSee('yamada@example.com');
        $response->assertDontSee('sato@example.com');
    }

    // 性別が未選択の場合は全性別を表示する
    public function test_gender_zero_displays_all_genders(): void
    {
        $user = User::factory()->create();

        $male = Contact::factory()->create([
            'gender' => 1,
        ]);

        $female = Contact::factory()->create([
            'gender' => 2,
        ]);

        $other = Contact::factory()->create([
            'gender' => 3,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?gender=0');

        $response->assertOk();
        $response->assertSee($male->email);
        $response->assertSee($female->email);
        $response->assertSee($other->email);
    }

    // キーワード・性別・カテゴリを組み合わせて検索できる
    public function test_contacts_can_be_searched_by_combined_conditions(): void
    {
        $user = User::factory()->create();

        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        $target = Contact::factory()->create([
            'last_name' => '山田',
            'gender' => 1,
            'category_id' => $category1->id,
        ]);

        $differentName = Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '花子',
            'email' => 'sato@example.com',
            'gender' => 1,
            'category_id' => $category1->id,
        ]);

        $differentGender = Contact::factory()->create([
            'last_name' => '山田',
            'gender' => 2,
            'category_id' => $category1->id,
        ]);

        $differentCategory = Contact::factory()->create([
            'last_name' => '山田',
            'gender' => 1,
            'category_id' => $category2->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin?'.http_build_query([
                'keyword' => '山田',
                'gender' => 1,
                'category_id' => $category1->id,
            ]));

        $response->assertOk();
        $response->assertSee($target->email);
        $response->assertDontSee($differentName->email);
        $response->assertDontSee($differentGender->email);
        $response->assertDontSee($differentCategory->email);

        $this->assertSame(
            [$target->id],
            $response->viewData('contacts')->pluck('id')->all()
        );
    }

    // お問い合わせ一覧にカテゴリ名が表示される
    public function test_contact_category_name_is_displayed(): void
    {
        $user = User::factory()->create();

        $category = Category::factory()->create([
            'content' => '商品のお届けについて',
        ]);

        Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin');

        $response->assertOk();

        $this->assertGreaterThanOrEqual(
            2,
            substr_count(
                $response->getContent(),
                '商品のお届けについて'
            )
        );
    }

    // キーワードで絞り込んだお問い合わせをCSV出力できる
    public function test_keyword_filtered_contacts_can_be_exported(): void
    {
        $user = User::factory()->create();

        Contact::factory()->create([
            'last_name' => '山田',
            'first_name' => '太郎',
            'email' => 'yamada@example.com',
        ]);

        Contact::factory()->create([
            'last_name' => '佐藤',
            'first_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get('/contacts/export?'.http_build_query([
                'keyword' => 'yamada',
                'gender' => 0,
            ]));

        $response->assertOk();
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString(
            'yamada@example.com',
            $content
        );

        $this->assertStringNotContainsString(
            'sato@example.com',
            $content
        );
    }

    // 管理画面の検索時に不正なキーワードを拒否する
    public function test_admin_search_rejects_invalid_keyword(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/admin')
            ->get('/admin?'.http_build_query([
                'keyword' => ['山田'],
            ]));

        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors('keyword');
    }
}
