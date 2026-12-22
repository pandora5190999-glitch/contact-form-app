<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContactSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('ja_JP');

        $categoryIds = Category::pluck('id');
        $tagIds = Tag::pluck('id');

        DB::transaction(function () use ($faker, $categoryIds, $tagIds) {
            for ($i = 0; $i < 20; $i++) {
                $contact = Contact::create([
                    'category_id' => $categoryIds->random(),
                    'first_name' => $faker->firstName(),
                    'last_name' => $faker->lastName(),
                    'gender' => $faker->numberBetween(1, 3),
                    'email' => $faker->unique()->safeEmail(),
                    'tel' => '090'.$faker->numerify('########'),
                    'address' => $faker->address(),
                    'building' => $faker->optional()->secondaryAddress(),
                    'detail' => $faker->randomElement([
                        '商品の配送状況を確認したいです。',
                        '購入した商品の交換をお願いします。',
                        '商品に不具合がありました。',
                        '商品の在庫について教えてください。',
                        '商品の使用方法について質問があります。',
                    ]),
                ]);

                $contact->tags()->attach(
                    $tagIds->random(
                        $faker->numberBetween(1, 3)
                    )->all()
                );
            }
        });
    }
}
