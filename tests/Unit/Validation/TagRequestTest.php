<?php

namespace Tests\Unit\Validation;

use App\Http\Requests\TagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Route;
use Tests\TestCase;

class TagRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validator(array $data, Tag $tag)
    {
        $request = new TagRequest();

        $route = new Route(
            ['PUT'],
            'admin/tags/{tag}',
            []
        );

        $route->bind($request);
        $route->setParameter('tag', $tag);

        $request->setRouteResolver(
            fn() => $route
        );

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    // 正しいタグ名への更新を許可する
    public function test_valid_tag_name_is_accepted(): void
    {
        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $validator = $this->validator([
            'name' => '対応済み',
        ], $tag);

        $this->assertTrue($validator->passes());
    }

    // 自分自身のタグ名を維持できる
    public function test_current_tag_name_is_accepted(): void
    {
        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        $validator = $this->validator([
            'name' => '重要',
        ], $tag);

        $this->assertTrue($validator->passes());
    }

    // 他のタグと同じ名前への更新を拒否する
    public function test_duplicate_tag_name_is_rejected(): void
    {
        $tag = Tag::factory()->create([
            'name' => '重要',
        ]);

        Tag::factory()->create([
            'name' => '対応済み',
        ]);

        $validator = $this->validator([
            'name' => '対応済み',
        ], $tag);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // タグ名の必須入力
    public function test_tag_name_is_required(): void
    {
        $tag = Tag::factory()->create();

        $validator = $this->validator([], $tag);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 空文字を拒否する
    public function test_empty_tag_name_is_rejected(): void
    {
        $tag = Tag::factory()->create();

        $validator = $this->validator([
            'name' => '',
        ], $tag);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 文字列以外の入力を拒否する
    public function test_tag_name_must_be_a_string(): void
    {
        $tag = Tag::factory()->create();

        $validator = $this->validator([
            'name' => 12345,
        ], $tag);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 50文字のタグ名を許可する
    public function test_tag_name_accepts_50_characters(): void
    {
        $tag = Tag::factory()->create();

        $validator = $this->validator([
            'name' => str_repeat('あ', 50),
        ], $tag);

        $this->assertTrue($validator->passes());
    }

    // 51文字以上のタグ名を拒否する
    public function test_tag_name_rejects_over_50_characters(): void
    {
        $tag = Tag::factory()->create();

        $validator = $this->validator([
            'name' => str_repeat('あ', 51),
        ], $tag);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }
}
