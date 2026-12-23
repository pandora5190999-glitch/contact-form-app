<?php

namespace Tests\Unit\Validation;

use App\Http\Requests\SearchContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SearchContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validator(array $data)
    {
        $request = new SearchContactRequest;

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    // 正しい検索条件を受け付ける
    public function test_valid_search_conditions_are_accepted(): void
    {
        $category = Category::factory()->create();

        $validator = $this->validator([
            'name' => '山田',
            'email' => 'test@example.com',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-21',
        ]);

        $this->assertTrue($validator->passes());
    }

    // 検索条件が空でも受け付ける
    public function test_empty_search_conditions_are_accepted(): void
    {
        $validator = $this->validator([]);

        $this->assertTrue($validator->passes());
    }

    // 正しい性別の値を受け付ける
    public function test_valid_gender_values_are_accepted(): void
    {
        foreach ([1, 2, 3] as $gender) {
            $validator = $this->validator([
                'gender' => $gender,
            ]);

            $this->assertTrue($validator->passes());
        }
    }

    // 不正な性別の値を拒否する
    public function test_invalid_gender_values_are_rejected(): void
    {
        foreach ([0, 4, 99, 'invalid'] as $gender) {
            $validator = $this->validator([
                'gender' => $gender,
            ]);

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('gender')
            );
        }
    }

    // 存在しないカテゴリIDを拒否する
    public function test_nonexistent_category_is_rejected(): void
    {
        $validator = $this->validator([
            'category_id' => 999999,
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('category_id')
        );
    }

    // 不正な日付を拒否する
    public function test_invalid_date_is_rejected(): void
    {
        foreach ([
            'invalid',
            '2026-02-30',
            '2026/12/21',
        ] as $date) {
            $validator = $this->validator([
                'date' => $date,
            ]);

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('date')
            );
        }
    }

    // 名前に文字列以外の値を指定すると拒否する
    public function test_invalid_name_is_rejected(): void
    {
        $validator = $this->validator([
            'name' => ['山田'],
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }

    // メール検索条件に文字列以外の値を指定すると拒否する
    public function test_invalid_email_filter_is_rejected(): void
    {
        $validator = $this->validator([
            'email' => ['test@example.com'],
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('email')
        );
    }

    // 正しいキーワードを受け付ける
    public function test_valid_keyword_is_accepted(): void
    {
        foreach (['山田', 'test@example.com', 'example'] as $keyword) {
            $validator = $this->validator([
                'keyword' => $keyword,
            ]);

            $this->assertTrue($validator->passes());
        }
    }

    // 不正なキーワードを拒否する
    public function test_invalid_keyword_is_rejected(): void
    {
        $validator = $this->validator([
            'keyword' => ['山田'],
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('keyword')
        );
    }
}
