<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // ログイン済みユーザーは管理画面にアクセスできる
    public function test_authenticated_user_can_access_admin(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/admin');

        $response->assertOk();
        $response->assertViewIs('admin.index');
    }

    // 未ログインユーザーは管理画面にアクセスできない
    public function test_guest_cannot_access_admin(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    // 未ログインユーザーはお問い合わせ詳細を閲覧できない
    public function test_guest_cannot_view_contact_details(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->get(
            '/admin/contacts/' . $contact->id
        );

        $response->assertRedirect('/login');
    }

    // 未ログインユーザーはお問い合わせを削除できない
    public function test_guest_cannot_delete_contact(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->delete(
            '/admin/contacts/' . $contact->id
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);
    }

    // 未ログインユーザーはCSVをダウンロードできない
    public function test_guest_cannot_export_csv(): void
    {
        $response = $this->get('/contacts/export');

        $response->assertRedirect('/login');
    }

    // 未ログインユーザーはタグを登録できない
    public function test_guest_cannot_create_tag(): void
    {
        $response = $this->post('/admin/tags', [
            'name' => '重要',
        ]);

        $response->assertRedirect('/login');

        $this->assertDatabaseMissing('tags', [
            'name' => '重要',
        ]);
    }

    // 未ログインユーザーはタグ編集画面にアクセスできない
    public function test_guest_cannot_access_tag_edit_page(): void
    {
        $tag = Tag::factory()->create();

        $response = $this->get(
            '/admin/tags/' . $tag->id . '/edit'
        );

        $response->assertRedirect('/login');
    }

    // 未ログインユーザーはタグを更新できない
    public function test_guest_cannot_update_tag(): void
    {
        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $response = $this->put(
            '/admin/tags/' . $tag->id,
            [
                'name' => '対応済み',
            ]
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '重要',
        ]);

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
            'name' => '対応済み',
        ]);
    }

    // 未ログインユーザーはタグを削除できない
    public function test_guest_cannot_delete_tag(): void
    {
        $tag = Tag::factory()->create();

        $response = $this->delete(
            '/admin/tags/' . $tag->id
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);
    }

    // 未ログインでもお問い合わせフォームを閲覧できる
    public function test_guest_can_access_contact_form(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('contact.index');
    }

    // 未ログインでもサンクスページを閲覧できる
    public function test_guest_can_access_thanks_page(): void
    {
        $response = $this->get('/thanks');

        $response->assertOk();
        $response->assertViewIs('contact.thanks');
    }
}