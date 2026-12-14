<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('title')->comment('テスト名');
            $table->unsignedSmallInteger('total_points')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->string('question_type', 40)->comment('App\\Enums\\QuestionType');
            $table->unsignedTinyInteger('question_count');
            $table->unsignedTinyInteger('points_per_question');
            $table->json('options')->nullable()->comment('字数・選択肢の数など形式ごとの設定');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_section_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->text('prompt')->comment('問題文');
            $table->json('choices')->nullable()->comment('選択肢');
            $table->text('answer')->comment('正答');
            $table->text('explanation')->nullable()->comment('解説');
            $table->text('source_excerpt')->nullable()->comment('本文中の該当箇所');
            $table->timestamps();
        });

        Schema::create('ai_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_section_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('prompt')->comment('作成した指示文');
            $table->longText('response_json')->nullable()->comment('貼り戻した JSON');
            $table->string('status', 20)->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_requests');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('quiz_sections');
        Schema::dropIfExists('quizzes');
    }
};
