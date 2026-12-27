<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_featured')->default(false);
            $table->boolean('no_index')->default(false);

            $table->string('featured_image_path')->nullable();
            $table->string('image_credit')->nullable();
            $table->text('og_image_url')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('post_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')
                ->constrained()->cascadeOnDelete();

            $table->string('locale', 5);
            $table->string('title');
            $table->string('slug');
            $table->string('subtitle')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();

            $table->string('image_alt')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('canonical_url')->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();

            $table->unsignedBigInteger('wordpress_id')
                ->nullable()->unique();

            $table->timestamps();

            $table->unique(['post_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        foreach (['category', 'tag'] as $type) {
            $plural = $type === 'category' ? 'categories' : 'tags';
            $parent = "post_{$plural}";
            $foreignKey = "post_{$type}_id";

            Schema::create($parent, function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });

            Schema::create(
                "post_{$type}_translations",
                function (Blueprint $table) use ($parent, $foreignKey) {
                    $table->id();
                    $table->foreignId($foreignKey)
                        ->constrained($parent)->cascadeOnDelete();

                    $table->string('locale', 5);
                    $table->string('name');
                    $table->string('slug');
                    $table->text('description')->nullable();
                    $table->timestamps();

                    $table->unique([$foreignKey, 'locale']);
                    $table->unique(['locale', 'slug']);
                }
            );

            Schema::create(
                "post_{$type}",
                function (Blueprint $table) use ($parent, $foreignKey) {
                    $table->foreignId('post_id')
                        ->constrained()->cascadeOnDelete();

                    $table->foreignId($foreignKey)
                        ->constrained($parent)->cascadeOnDelete();

                    $table->primary(['post_id', $foreignKey]);
                }
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('post_category');
        Schema::dropIfExists('post_tag_translations');
        Schema::dropIfExists('post_category_translations');
        Schema::dropIfExists('post_tags');
        Schema::dropIfExists('post_categories');
        Schema::dropIfExists('post_translations');
        Schema::dropIfExists('posts');
    }
};
