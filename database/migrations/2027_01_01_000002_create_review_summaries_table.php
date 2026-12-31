<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 自分で文章を入力する「AI相談」をやめ、届いたレビューを AI でまとめる形に変える
     */
    public function up(): void
    {
        Schema::create('review_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->unique()->constrained()->cascadeOnDelete(); // 1つの作品に1件
            $table->json('content'); // 強み・弱み・改善点・AI からのアドバイス
            $table->json('scores'); // まとめたときの、項目ごとの平均点と人数
            $table->unsignedInteger('review_count'); // まとめたときのレビューの件数
            $table->char('reviews_hash', 64); // レビューが変わったかを見分けるための値
            $table->timestamps();
        });

        Schema::dropIfExists('advices');
    }

    public function down(): void
    {
        Schema::create('advices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('service_name');
            $table->text('service_description');
            $table->text('target_users');
            $table->text('service_issues')->nullable();
            $table->longText('ai_advice');
            $table->timestamps();
        });

        Schema::dropIfExists('review_summaries');
    }
};
