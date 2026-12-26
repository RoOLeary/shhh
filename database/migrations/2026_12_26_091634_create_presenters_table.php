<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presenters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('role')->nullable();
            $table->text('short_bio')->nullable();
            $table->longText('bio')->nullable();
            $table->string('portrait_path')->nullable();
            $table->json('social_links')->nullable();
            $table->string('status')->default('draft')->index();
            $table->boolean('is_featured')->default(false);
            $table->boolean('messages_enabled')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('presenter_programme', function (Blueprint $table) {
            $table->foreignId('presenter_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('programme_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->primary(['presenter_id', 'programme_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presenter_programme');
        Schema::dropIfExists('presenters');
    }
};
