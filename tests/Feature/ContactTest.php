<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    // テスト用のお問い合わせデータ
    private function contactData(): array
    {
        return [
            'category_id' => Category::factory()->create()->id,
            'first_name' => '太郎',
            'last_name' => '山田',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '北海道札幌市',
            'building' => 'テストビル',
            'detail' => 'テスト用のお問い合わせです。',
        ];
    }

    // お問い合わせフォームの表示
    public function test_contact_form_can_be_displayed(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('contact.index');
    }

    // お問い合わせ確認画面の表示
    public function test_contact_confirmation_can_be_displayed(): void
    {
        $data = $this->contactData();

        $response = $this->post('/contacts/confirm', $data);

        $response->assertStatus(200);
        $response->assertViewIs('contact.confirm');
        $response->assertViewHas('contact');
    }

    // お問い合わせの新規登録
    public function test_contact_can_be_created(): void
    {
        $data = $this->contactData();

        $response = $this->post('/contacts', $data);

        $response->assertRedirect('/thanks');

        $this->assertDatabaseHas('contacts', $data);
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
    public function test_contact_can_be_stored_with_valid_detail_length(int $length): void
    {
        $data = $this->contactData();
        $data['detail'] = str_repeat('あ', $length);

        $response = $this->post('/contacts', $data);

        $response->assertRedirect('/thanks');

        $this->assertDatabaseHas('contacts', $data);

        $contact = Contact::where('email', $data['email'])
            ->firstOrFail();

        $this->assertSame($data['detail'], $contact->detail);
        $this->assertSame($length, mb_strlen($contact->detail));
        $this->assertDatabaseCount('contacts', 1);
    }

    // タグ付きお問い合わせの登録
    public function test_contact_can_be_created_with_tags(): void
    {
        $tag = Tag::factory()->create();

        $data = $this->contactData();
        $data['tag_ids'] = [$tag->id];

        $response = $this->post('/contacts', $data);

        $response->assertRedirect('/thanks');

        $contact = Contact::where(
            'email',
            $data['email']
        )->firstOrFail();

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);
    }

    // 必須項目のバリデーション
    public function test_contact_requires_mandatory_fields(): void
    {
        $response = $this->from('/')
            ->post('/contacts/confirm', []);

        $response->assertRedirect('/');

        $response->assertSessionHasErrors([
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ]);
    }

    // お問い合わせ内容の文字数制限
    public function test_contact_detail_cannot_exceed_120_characters(): void
    {
        $data = $this->contactData();
        $data['detail'] = str_repeat('あ', 121);

        $response = $this->post(
            '/contacts/confirm',
            $data
        );

        $response->assertSessionHasErrors('detail');
    }

    // お問い合わせ詳細の表示
    public function test_contact_detail_can_be_displayed(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();

        $response = $this->actingAs($user)
            ->get('/admin/contacts/'.$contact->id);

        $response->assertStatus(200);
        $response->assertViewIs('admin.show');
        $response->assertViewHas('contact');
    }

    // お問い合わせの削除
    public function test_contact_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $tag = Tag::factory()->create();

        $contact->tags()->attach($tag->id);

        $response = $this->actingAs($user)
            ->delete('/admin/contacts/'.$contact->id);

        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);
    }

    // サンクスページの表示
    public function test_thanks_page_can_be_displayed(): void
    {
        $response = $this->get('/thanks');

        $response->assertStatus(200);
        $response->assertViewIs('contact.thanks');
    }

    // お問い合わせフォームにカテゴリとタグが渡されること
    public function test_contact_form_has_categories_and_tags(): void
    {
        $category = Category::factory()->create([
            'content' => '商品について',
        ]);

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('contact.index');
        $response->assertViewHas('categories');
        $response->assertViewHas('tags');

        $response->assertSee($category->contact);
        $response->assertSee($tag->name);
    }

    // 確認画面に入力内容が正しく表示されること
    public function test_confirm_page_displays_contact_data(): void
    {
        $data = $this->contactData();

        $category = Category::findOrFail(
            $data['category_id']
        );

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $data['tag_ids'] = [$tag->id];

        $response = $this->post(
            '/contacts/confirm',
            $data
        );

        $response->assertOk();
        $response->assertViewIs('contact.confirm');

        $response->assertViewHas('contact');
        $response->assertViewHas('category');
        $response->assertViewHas('tags');

        $response->assertSee($data['last_name']);
        $response->assertSee($data['first_name']);
        $response->assertSee($data['email']);
        $response->assertSee($category->contact);
        $response->assertSee($tag->name);

        $response->assertViewHas('contact', $data);

        $response->assertSee(
            'name="tag_ids[]" value="'.$tag->id.'"',
            false
        );

        $this->assertDatabaseCount('contacts', 0);
    }

    // 不正な入力ではお問い合わせが保存されないこと
    public function test_invalid_contact_data_is_not_stored(): void
    {
        $response = $this->from('/')
            ->post('/contacts', []);

        $response->assertRedirect('/');

        $response->assertSessionHasErrors([
            'last_name',
            'first_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    // 詳細画面にカテゴリとタグが表示されること
    public function test_contact_details_display_category_and_tags(): void
    {
        $user = User::factory()->create();

        $category = Category::factory()->create([
            'content' => '商品について',
        ]);

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $contact->tags()->attach($tag->id);

        $response = $this->actingAs($user)
            ->get('/admin/contacts/'.$contact->id);

        $response->assertOk();
        $response->assertViewIs('admin.show');
        $response->assertViewHas('contact');

        $response->assertSee($category->contact);
        $response->assertSee($tag->name);
        $response->assertSee($contact->email);
    }

    // 修正時に入力内容が保持されること
    public function test_contact_input_is_preserved_after_confirmation(): void
    {
        $data = $this->contactData();

        $data['tel1'] = '090';
        $data['tel2'] = '1234';
        $data['tel3'] = '5678';

        $tag = Tag::factory()->create();

        $data['tag_ids'] = [$tag->id];

        $response = $this->post('/contacts/confirm', $data);

        $response->assertOk();

        foreach ($data as $key => $value) {
            $response->assertSessionHasInput($key, $value);
        }

        $this->assertDatabaseCount('contacts', 0);
    }

    // 複数のタグが確認画面を経由して保存されること
    public function test_multiple_tags_are_stored_after_confirmation(): void
    {
        $data = $this->contactData();

        $tags = Tag::factory()->count(3)->create();

        $data['tag_ids'] = $tags->pluck('id')->all();

        $response = $this->post('/contacts/confirm', $data);

        $response->assertOk();

        foreach ($tags as $tag) {
            $response->assertSee($tag->name);

            $response->assertSee(
                'name="tag_ids[]" value="'.$tag->id.'"',
                false
            );
        }

        $this->assertDatabaseCount('contacts', 0);

        $response = $this->post(
            '/contacts',
            $response->viewData('contact')
        );

        $response->assertRedirect('/thanks');

        $contact = Contact::where('email', $data['email'])
            ->firstOrFail();

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 3);
    }
}
