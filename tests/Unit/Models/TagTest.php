<?php

namespace Tests\Unit\Models;

use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    // ContactとのリレーションがBelongsToManyであること
    public function test_tag_has_belongs_to_many_relationship(): void
    {
        $tag = Tag::factory()->create();

        $this->assertInstanceOf(
            BelongsToMany::class,
            $tag->contacts()
        );
    }

    // 1つのタグから複数のお問い合わせを取得できること
    public function test_tag_can_have_multiple_contacts(): void
    {
        $tag = Tag::factory()->create();

        $contacts = Contact::factory()->count(3)->create();

        $tag->contacts()->attach(
            $contacts->pluck('id')->all()
        );

        $this->assertCount(3, $tag->contacts);

        $this->assertEqualsCanonicalizing(
            $contacts->pluck('id')->all(),
            $tag->contacts->pluck('id')->all()
        );

        foreach ($contacts as $contact) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }
    }

    // 他のタグに紐づくお問い合わせは取得しない
    public function test_tag_only_returns_its_own_contacts(): void
    {
        $tag1 = Tag::factory()->create();
        $tag2 = Tag::factory()->create();

        $contact1 = Contact::factory()->create();
        $contact2 = Contact::factory()->create();

        $tag1->contacts()->attach($contact1->id);
        $tag2->contacts()->attach($contact2->id);

        $this->assertCount(1, $tag1->contacts);

        $this->assertTrue(
            $tag1->contacts->contains($contact1)
        );

        $this->assertFalse(
            $tag1->contacts->contains($contact2)
        );
    }

    // お問い合わせとの紐づけを解除できること
    public function test_tag_can_detach_contact(): void
    {
        $tag = Tag::factory()->create();
        $contact = Contact::factory()->create();

        $tag->contacts()->attach($contact->id);

        $tag->contacts()->detach($contact->id);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
        ]);

        $this->assertCount(0, $tag->fresh()->contacts);
    }

    // お問い合わせが紐づいていなくても正常に取得できること
    public function test_tag_can_have_no_contacts(): void
    {
        $tag = Tag::factory()->create();

        $this->assertCount(0, $tag->contacts);
    }
}
