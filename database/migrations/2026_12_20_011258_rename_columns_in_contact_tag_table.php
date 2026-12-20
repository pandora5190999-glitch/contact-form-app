<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('contact_tag', function (Blueprint $table) {
            $table->renameColumn('contacts_id', 'contact_id');
            $table->renameColumn('tags_id', 'tag_id');
        });
    }

    public function down(): void
    {
        Schema::table('contact_tag', function (Blueprint $table) {
            $table->renameColumn('contact_id', 'contacts_id');
            $table->renameColumn('tag_id', 'tags_id');
        });
    }
};
