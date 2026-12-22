<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('contact_tag', 'contacts_id')) {
            Schema::table('contact_tag', function (Blueprint $table) {
                $table->renameColumn('contacts_id', 'contact_id');
            });
        }

        if (Schema::hasColumn('contact_tag', 'tags_id')) {
            Schema::table('contact_tag', function (Blueprint $table) {
                $table->renameColumn('tags_id', 'tag_id');
            });
        }
    }

    public function down(): void
    {
        // 初期マイグレーションで正しいカラム名を
        // 定義しているため、名前は元に戻さない。
    }
};
