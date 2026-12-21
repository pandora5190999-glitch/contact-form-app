<?php

namespace Tests\Unit\Validation\Api;

use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validator(array $data)
    {
        $request = new IndexContactRequest();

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
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-21',
            'page' => 1,
            'per_page' => 20,
        ]);

        $this->assertTrue($validator->passes());
    }

    // 検索条件がなくても受け付ける
    public function test_empty_search_conditions_are_accepted(): void
    {
        $this->assertTrue(
            $this->validator([])->passes()
        );
    }

    // 正しい性別の値を受け付ける
    public function test_valid_gender_values_are_accepted(): void
    {
        foreach ([1, 2, 3] as $gender) {
            $this->assertTrue(
                $this->validator([
                    'gender' => $gender,
                ])->passes()
            );
        }
    }

    // 不正な性別を拒否する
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

    // 存在しないカテゴリを拒否する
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
        foreach (['invalid', '2026-02-30'] as $date) {
            $validator = $this->validator([
                'date' => $date,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has('date')
            );
        }
    }

    // 255文字のキーワードを受け付ける
    public function test_keyword_accepts_255_characters(): void
    {
        $this->assertTrue(
            $this->validator([
                'keyword' => str_repeat('あ', 255),
            ])->passes()
        );
    }

    // 256文字以上のキーワードを拒否する
    public function test_keyword_rejects_over_255_characters(): void
    {
        $validator = $this->validator([
            'keyword' => str_repeat('あ', 256),
        ]);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('keyword')
        );
    }

    // キーワードが文字列でない場合は拒否する
    public function test_keyword_must_be_a_string(): void
    {
        $validator = $this->validator([
            'keyword' => ['山田'],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('keyword')
        );
    }

    // 正しいページ番号を受け付ける
    public function test_valid_page_numbers_are_accepted(): void
    {
        foreach ([1, 2, 10] as $page) {
            $this->assertTrue(
                $this->validator([
                    'page' => $page,
                ])->passes()
            );
        }
    }

    // 不正なページ番号を拒否する
    public function test_invalid_page_numbers_are_rejected(): void
    {
        foreach ([0, -1, 1.5, 'invalid'] as $page) {
            $validator = $this->validator([
                'page' => $page,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has('page')
            );
        }
    }

    // 1〜100件の表示件数を受け付ける
    public function test_valid_per_page_values_are_accepted(): void
    {
        foreach ([1, 20, 50, 100] as $perPage) {
            $this->assertTrue(
                $this->validator([
                    'per_page' => $perPage,
                ])->passes()
            );
        }
    }

    // 不正な表示件数を拒否する
    public function test_invalid_per_page_values_are_rejected(): void
    {
        foreach ([0, -1, 101, 1.5, 'invalid'] as $perPage) {
            $validator = $this->validator([
                'per_page' => $perPage,
            ]);

            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has('per_page')
            );
        }
    }
}
