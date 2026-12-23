<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    // CategoryとのリレーションがBelongsToであること
    public function test_contact_has_belongs_to_relationship(): void
    {
        $contact = Contact::factory()->create();

        $this->assertInstanceOf(
            BelongsTo::class,
            $contact->category()
        );
    }

    // 紐づくカテゴリを正しく取得できること
    public function test_contact_belongs_to_category(): void
    {
        $category = Category::factory()->create();

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $this->assertInstanceOf(
            Category::class,
            $contact->category
        );

        $this->assertEquals(
            $category->id,
            $contact->category->id
        );
    }

    // TagとのリレーションがBelongsToManyであること
    public function test_contact_has_belongs_to_many_relationship(): void
    {
        $contact = Contact::factory()->create();

        $this->assertInstanceOf(
            BelongsToMany::class,
            $contact->tags()
        );
    }

    // 複数のタグを紐づけて取得できること
    public function test_contact_can_have_multiple_tags(): void
    {
        $contact = Contact::factory()->create();

        $tags = Tag::factory()->count(3)->create();

        $contact->tags()->sync(
            $tags->pluck('id')->all()
        );

        $this->assertCount(3, $contact->tags);

        $this->assertEqualsCanonicalizing(
            $tags->pluck('id')->all(),
            $contact->tags->pluck('id')->all()
        );

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }
    }

    // syncでタグの紐づけを更新できること
    public function test_contact_can_sync_tags(): void
    {
        $contact = Contact::factory()->create();

        $tag1 = Tag::factory()->create();
        $tag2 = Tag::factory()->create();
        $tag3 = Tag::factory()->create();

        $contact->tags()->sync([
            $tag1->id,
            $tag2->id,
        ]);

        $contact->tags()->sync([
            $tag2->id,
            $tag3->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag1->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag2->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag3->id,
        ]);

        $this->assertCount(2, $contact->fresh()->tags);
    }

    // すべてのタグの紐づけを解除できること
    public function test_contact_can_remove_all_tags(): void
    {
        $contact = Contact::factory()->create();

        $tags = Tag::factory()->count(3)->create();

        $contact->tags()->sync(
            $tags->pluck('id')->all()
        );

        $contact->tags()->sync([]);

        $this->assertCount(0, $contact->fresh()->tags);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
        ]);

        $this->assertDatabaseCount('tags', 3);
    }

    // タグが登録されていなくても正常に取得できること
    public function test_contact_can_have_no_tags(): void
    {
        $contact = Contact::factory()->create();

        $this->assertCount(0, $contact->tags);
    }
}
