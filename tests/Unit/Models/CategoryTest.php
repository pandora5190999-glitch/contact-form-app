<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    // リレーションがHasManyであることを確認
    public function test_category_has_many_relationship(): void
    {
        $category = Category::factory()->create();

        $this->assertInstanceOf(
            HasMany::class,
            $category->contacts()
        );
    }

    // 1つのカテゴリから複数のお問い合わせを取得
    public function test_category_has_many_contacts(): void
    {
        $category = Category::factory()->create();

        $contacts = Contact::factory()
            ->count(3)
            ->create([
                'category_id' => $category->id,
            ]);

        $this->assertCount(3, $category->contacts);

        $this->assertEqualsCanonicalizing(
            $contacts->pluck('id')->all(),
            $category->contacts->pluck('id')->all()
        );
    }

    // 他のカテゴリのお問い合わせは取得しない
    public function test_category_only_returns_its_own_contacts(): void
    {
        $category1 = Category::factory()->create();
        $category2 = Category::factory()->create();

        $contact1 = Contact::factory()->create([
            'category_id' => $category1->id,
        ]);

        $contact2 = Contact::factory()->create([
            'category_id' => $category2->id,
        ]);

        $this->assertCount(1, $category1->contacts);

        $this->assertTrue(
            $category1->contacts->contains($contact1)
        );

        $this->assertFalse(
            $category1->contacts->contains($contact2)
        );
    }

    // お問い合わせが存在しない場合は空になる
    public function test_category_can_have_no_contacts(): void
    {
        $category = Category::factory()->create();

        $this->assertCount(0, $category->contacts);
    }

    // contentアクセサでカテゴリ名を取得できる
    public function test_category_contact_returns_content_value(): void
    {
        $category = Category::factory()->create([
            'content' => '商品のお届けについて',
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'content' => '商品のお届けについて',
        ]);

        $this->assertSame(
            '商品のお届けについて',
            $category->content
        );

        $this->assertSame(
            '商品のお届けについて',
            $category->contact
        );
    }
}
