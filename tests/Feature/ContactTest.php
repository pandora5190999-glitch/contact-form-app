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

    // タグ付きお問い合わせの登録
    public function test_contact_can_be_created_with_tags(): void
    {
        $tag = Tag::factory()->create();

        $data = $this->contactData();
        $data['tags'] = [$tag->id];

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
            ->get('/admin/contacts/' . $contact->id);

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
            ->delete('/admin/contacts/' . $contact->id);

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
}