<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programmes', function (Blueprint $table) {
            if (!Schema::hasColumn('programmes', 'status'))
                $table->string('status')->default('draft');

            if (!Schema::hasColumn('programmes', 'is_featured'))
                $table->boolean('is_featured')->default(false);

            if (!Schema::hasColumn('programmes', 'comments_enabled'))
                $table->boolean('comments_enabled')->default(false);

            if (!Schema::hasColumn('programmes', 'messages_enabled'))
                $table->boolean('messages_enabled')->default(false);

            if (!Schema::hasColumn('programmes', 'cover_image_path'))
                $table->string('cover_image_path')->nullable();

            if (!Schema::hasColumn('programmes', 'artwork_path'))
                $table->string('artwork_path')->nullable();

            if (!Schema::hasColumn('programmes', 'playlist_url'))
                $table->text('playlist_url')->nullable();

            if (!Schema::hasColumn('programmes', 'podcast_url'))
                $table->text('podcast_url')->nullable();

            if (!Schema::hasColumn('programmes', 'rss_url'))
                $table->text('rss_url')->nullable();

            if (!Schema::hasColumn('programmes', 'deleted_at'))
                $table->softDeletes();
        });

        Schema::table('programme_translations', function (Blueprint $table) {
            if (!Schema::hasColumn('programme_translations', 'programme_id'))
                $table->foreignId('programme_id')
                    ->nullable()->constrained()->cascadeOnDelete();

            if (!Schema::hasColumn('programme_translations', 'locale'))
                $table->string('locale', 5)->default('ga');

            if (!Schema::hasColumn('programme_translations', 'title'))
                $table->string('title')->default('');

            if (!Schema::hasColumn('programme_translations', 'slug'))
                $table->string('slug')->nullable();

            if (!Schema::hasColumn('programme_translations', 'subtitle'))
                $table->string('subtitle')->nullable();

            if (!Schema::hasColumn('programme_translations', 'excerpt'))
                $table->text('excerpt')->nullable();

            if (!Schema::hasColumn('programme_translations', 'description'))
                $table->longText('description')->nullable();

            if (!Schema::hasColumn('programme_translations', 'meta_title'))
                $table->string('meta_title')->nullable();

            if (!Schema::hasColumn('programme_translations', 'meta_description'))
                $table->text('meta_description')->nullable();
        });

        Schema::table('schedule_slots', function (Blueprint $table) {
            if (!Schema::hasColumn('schedule_slots', 'programme_id'))
                $table->foreignId('programme_id')
                    ->nullable()->constrained()->cascadeOnDelete();

            if (!Schema::hasColumn('schedule_slots', 'day_of_week'))
                $table->unsignedTinyInteger('day_of_week')->default(1);

            if (!Schema::hasColumn('schedule_slots', 'starts_at'))
                $table->time('starts_at')->default('09:00:00');

            if (!Schema::hasColumn('schedule_slots', 'ends_at'))
                $table->time('ends_at')->default('10:00:00');

            if (!Schema::hasColumn('schedule_slots', 'frequency'))
                $table->string('frequency')->default('weekly');

            if (!Schema::hasColumn('schedule_slots', 'broadcast_type'))
                $table->string('broadcast_type')->default('live');

            if (!Schema::hasColumn('schedule_slots', 'effective_from'))
                $table->date('effective_from')->nullable();

            if (!Schema::hasColumn('schedule_slots', 'effective_until'))
                $table->date('effective_until')->nullable();

            if (!Schema::hasColumn('schedule_slots', 'is_active'))
                $table->boolean('is_active')->default(true);

            if (!Schema::hasColumn('schedule_slots', 'notes'))
                $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        // Intentionally non-destructive corrective migration.
    }
};
