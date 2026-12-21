<?php

namespace Tests\Unit\Validation;

use App\Http\Requests\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTagRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validator(array $data)
    {
        $request = new StoreTagRequest();

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    // 正しいタグ名を受け付ける
    public function test_valid_tag_name_is_accepted(): void
    {
        $validator = $this->validator([
            'name' => '重要',
        ]);

        $this->assertTrue($validator->passes());
    }

    // タグ名の必須入力
    public function test_tag_name_is_required(): void
    {
        $validator = $this->validator([]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 空文字のタグ名を拒否する
    public function test_empty_tag_name_is_rejected(): void
    {
        $validator = $this->validator([
            'name' => '',
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 文字列以外のタグ名を拒否する
    public function test_tag_name_must_be_a_string(): void
    {
        $validator = $this->validator([
            'name' => 12345,
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 50文字のタグ名を受け付ける
    public function test_tag_name_accepts_50_characters(): void
    {
        $validator = $this->validator([
            'name' => str_repeat('あ', 50),
        ]);

        $this->assertTrue($validator->passes());
    }

    // 51文字以上のタグ名を拒否する
    public function test_tag_name_rejects_over_50_characters(): void
    {
        $validator = $this->validator([
            'name' => str_repeat('あ', 51),
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 既に登録されているタグ名を拒否する
    public function test_duplicate_tag_name_is_rejected(): void
    {
        Tag::factory()->create([
            'name' => '重要',
        ]);

        $validator = $this->validator([
            'name' => '重要',
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // 既存タグと異なる名前を受け付ける
    public function test_unique_tag_name_is_accepted(): void
    {
        Tag::factory()->create([
            'name' => '重要',
        ]);

        $validator = $this->validator([
            'name' => '対応済み',
        ]);

        $this->assertTrue($validator->passes());
    }
}