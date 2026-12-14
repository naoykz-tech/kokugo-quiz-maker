<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title')->comment('単元名');
            $table->unsignedTinyInteger('grade')->comment('学年');
            $table->string('textbook')->nullable()->comment('教材名');
            $table->longText('body_text')->nullable()->comment('本文テキスト');
            $table->timestamps();
        });

        Schema::create('unit_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 40)->comment('body_pdf / standard_questions');
            $table->string('original_name');
            $table->string('path')->comment('非公開ディスク上の保存先');
            $table->unsignedInteger('size')->comment('バイト数');
            $table->timestamps();
        });

        Schema::create('kanji_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('kanji', 20);
            $table->string('reading', 50);
            $table->timestamps();

            $table->unique(['unit_id', 'kanji', 'reading']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanji_items');
        Schema::dropIfExists('unit_files');
        Schema::dropIfExists('units');
    }
};
