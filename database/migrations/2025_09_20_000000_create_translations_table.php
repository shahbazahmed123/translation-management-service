<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('t_key'); // translation key
            $table->string('locale', 10); // e.g., en, fr
            $table->text('content');
            $table->string('namespace')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();

            $table->unique(['t_key', 'locale']);
            $table->index(['locale']);
            // For content search, if MySQL version supports FULLTEXT on InnoDB
            // We'll create it in a raw statement in migration below for portability
        });

        // Add FULLTEXT index for content where supported
        try {
            Schema::getConnection()->statement('CREATE FULLTEXT INDEX translations_content_fulltext ON translations(content)');
        } catch (Throwable $e) {
            // ignore if not supported
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
