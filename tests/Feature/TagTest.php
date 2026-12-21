<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    // タグの新規登録
    public function test_tag_can_be_created(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/admin/tags', [
                'name' => '重要',
            ]);

        $response->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', [
            'name' => '重要',
        ]);
    }

    // タグ名の必須入力
    public function test_tag_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/admin/tags', [
                'name' => '',
            ]);

        $response->assertSessionHasErrors('name');
    }

    // タグ名の重複禁止
    public function test_duplicate_tag_cannot_be_created(): void
    {
        $user = User::factory()->create();

        Tag::factory()->create([
            'name' => '重要',
        ]);

        $response = $this->actingAs($user)
            ->post('/admin/tags', [
                'name' => '重要',
            ]);

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseCount('tags', 1);
    }

    // タグ名の文字数制限
    public function test_tag_name_cannot_exceed_50_characters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/admin/tags', [
                'name' => str_repeat('あ', 51),
            ]);

        $response->assertSessionHasErrors('name');
    }

    // タグ編集画面の表示
    public function test_tag_edit_page_can_be_displayed(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $response = $this->actingAs($user)
            ->get('/admin/tags/' . $tag->id . '/edit');

        $response->assertStatus(200);
        $response->assertViewIs('admin.tags.edit');
        $response->assertViewHas('tag');
    }

    // タグの更新
    public function test_tag_can_be_updated(): void
    {
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $response = $this->actingAs($user)
            ->put('/admin/tags/' . $tag->id, [
                'name' => '対応済み',
            ]);

        $response->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '対応済み',
        ]);

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
            'name' => '重要',
        ]);
    }

    // 自分自身のタグ名で更新できる
    public function test_tag_can_keep_its_current_name(): void
    {
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $response = $this->actingAs($user)
            ->put('/admin/tags/' . $tag->id, [
                'name' => '重要',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/admin');
    }

    // 他のタグと同じ名前には更新できない
    public function test_tag_cannot_be_updated_to_duplicate_name(): void
    {
        $user = User::factory()->create();

        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        Tag::factory()->create([
            'name' => '対応済み',
        ]);

        $response = $this->actingAs($user)
            ->put('/admin/tags/' . $tag->id, [
                'name' => '対応済み',
            ]);

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '重要',
        ]);
    }

    // タグの削除
    public function test_tag_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $response = $this->actingAs($user)
            ->delete('/admin/tags/' . $tag->id);

        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);
    }

    // タグ削除時に中間テーブルの紐付けも削除
    public function test_tag_relationships_are_removed_when_deleted(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $tag = Tag::factory()->create();

        $contact->tags()->attach($tag->id);

        $response = $this->actingAs($user)
            ->delete('/admin/tags/' . $tag->id);

        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);
    }
}