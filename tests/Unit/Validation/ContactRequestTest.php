<?php

namespace Tests\Unit\Validation;

use App\Http\Requests\ContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validData(): array
    {
        $category = Category::factory()->create();
        $tag = Tag::factory()->create();

        return [
            'last_name' => '山田',
            'first_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '北海道札幌市',
            'building' => 'テストビル',
            'category_id' => $category->id,
            'detail' => 'テスト用のお問い合わせです。',
            'tag_ids' => [$tag->id],
        ];
    }

    private function validator(array $data)
    {
        $request = new ContactRequest;

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    // 正しい入力内容を受け付ける
    public function test_valid_contact_data_is_accepted(): void
    {
        $validator = $this->validator($this->validData());

        $this->assertTrue($validator->passes());
    }

    // 必須項目の未入力を拒否する
    public function test_required_fields_are_validated(): void
    {
        $fields = [
            'last_name',
            'first_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ];

        $validData = $this->validData();

        foreach ($fields as $field) {
            $data = $validData;

            unset($data[$field]);

            $validator = $this->validator($data);

            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has($field)
            );
        }
    }

    // 任意項目は未入力でも受け付ける
    public function test_optional_fields_can_be_omitted(): void
    {
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        $this->assertTrue(
            $this->validator($data)->passes()
        );
    }

    // 正しい電話番号を受け付ける
    public function test_valid_phone_numbers_are_accepted(): void
    {
        $data = $this->validData();

        foreach ([
            '0111234567',
            '09012345678',
        ] as $tel) {
            $data['tel'] = $tel;

            $this->assertTrue(
                $this->validator($data)->passes()
            );
        }
    }

    // 不正な電話番号を拒否する
    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $data = $this->validData();

        foreach ([
            '0901234',
            '090123456789',
            'abcdefghijk',
            '090-1234-5678',
            '０９０１２３４５６７８',
        ] as $tel) {
            $data['tel'] = $tel;

            $validator = $this->validator($data);

            $this->assertTrue($validator->fails());
            $this->assertTrue(
                $validator->errors()->has('tel')
            );
        }
    }

    // 不正なメールアドレスを拒否する
    public function test_invalid_email_is_rejected(): void
    {
        $data = $this->validData();
        $data['email'] = 'invalid-email';

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('email')
        );
    }

    // 不正な性別を拒否する
    public function test_invalid_gender_is_rejected(): void
    {
        $data = $this->validData();
        $data['gender'] = 4;

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('gender')
        );
    }

    // 存在しないカテゴリを拒否する
    public function test_nonexistent_category_is_rejected(): void
    {
        $data = $this->validData();
        $data['category_id'] = 999999;

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('category_id')
        );
    }

    // お問い合わせ内容は120文字まで許可する
    public function test_detail_accepts_120_characters(): void
    {
        $data = $this->validData();
        $data['detail'] = str_repeat('あ', 120);

        $this->assertTrue(
            $this->validator($data)->passes()
        );
    }

    // お問い合わせ内容が121文字以上なら拒否する
    public function test_detail_rejects_over_120_characters(): void
    {
        $data = $this->validData();
        $data['detail'] = str_repeat('あ', 121);

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('detail')
        );
    }

    // 複数のタグを受け付ける
    public function test_multiple_tags_are_accepted(): void
    {
        $data = $this->validData();

        $tags = Tag::factory()->count(3)->create();

        $data['tag_ids'] = $tags->pluck('id')->all();

        $this->assertTrue(
            $this->validator($data)->passes()
        );
    }

    // 存在しないタグを拒否する
    public function test_nonexistent_tag_is_rejected(): void
    {
        $data = $this->validData();
        $data['tag_ids'] = [999999];

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('tag_ids.0')
        );
    }

    // 重複したタグを拒否する
    public function test_duplicate_tags_are_rejected(): void
    {
        $data = $this->validData();

        $tagId = $data['tag_ids'][0];

        $data['tag_ids'] = [$tagId, $tagId];

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('tag_ids.0')
        );
    }

    // タグが配列でない場合は拒否する
    public function test_tags_must_be_an_array(): void
    {
        $data = $this->validData();
        $data['tag_ids'] = 'invalid';

        $validator = $this->validator($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue(
            $validator->errors()->has('tag_ids')
        );
    }
}
