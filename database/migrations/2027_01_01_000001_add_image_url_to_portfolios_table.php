<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 作品のOGP画像のURL（投稿・編集のときに取得して保存する）
     */
    public function up(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            $table->text('image_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropColumn('image_url');
        });
    }
};
