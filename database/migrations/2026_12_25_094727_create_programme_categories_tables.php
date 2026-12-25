<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programme_categories', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('programme_category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_category_id')
                ->constrained()->cascadeOnDelete();

            $table->string('locale', 5);
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['programme_category_id', 'locale'], 'pct_category_locale_unique');
            $table->unique(['locale', 'slug']);
        });

        Schema::create('programme_category', function (Blueprint $table) {
            $table->foreignId('programme_id')
                ->constrained()->cascadeOnDelete();

            $table->foreignId('programme_category_id')
                ->constrained()->cascadeOnDelete();

            $table->primary(['programme_id', 'programme_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_category');
        Schema::dropIfExists('programme_category_translations');
        Schema::dropIfExists('programme_categories');
    }
};
