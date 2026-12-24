<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('code', 40)->nullable()->index();
            $table->string('type', 20)->default('current')->index(); // current | completed
            $table->string('status', 20)->default('draft')->index(); // draft | published | archived

            // Bilingual JSON columns (spatie/laravel-translatable)
            $table->json('title');
            $table->json('subtitle')->nullable();
            $table->json('initiative_badge')->nullable();
            $table->json('city')->nullable();
            $table->json('district')->nullable();
            $table->json('address')->nullable();
            $table->json('building_summary')->nullable();
            $table->json('apartments_summary')->nullable();
            $table->json('current_stage_title')->nullable();
            $table->json('current_stage_description')->nullable();
            $table->json('completion_period_label')->nullable(); // e.g., "2020–2024" for completed projects
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();

            // Numeric & Structured Specs
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->date('expected_delivery_date')->nullable();
            $table->unsignedSmallInteger('starting_area_sqm')->nullable();
            $table->unsignedSmallInteger('max_area_sqm')->nullable();
            $table->unsignedSmallInteger('total_units')->nullable();
            $table->unsignedSmallInteger('available_units')->nullable();

            // Media, Maps & Brochure
            $table->string('cover_image', 255)->nullable();
            $table->string('cover_webp', 255)->nullable();
            $table->string('youtube_url', 255)->nullable();
            $table->text('map_embed_url')->nullable();
            $table->string('map_link_url', 500)->nullable();
            $table->string('brochure_path', 255)->nullable();
            $table->unsignedInteger('brochure_downloads_count')->default(0);

            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status', 'sort_order']);
        });

        Schema::create('project_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('collection', 30)->default('gallery')->index(); // gallery | floor_plan | progress
            $table->string('file_path', 255);
            $table->string('webp_path', 255)->nullable();
            $table->json('caption')->nullable();
            $table->json('alt_text')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'collection', 'sort_order']);
        });

        Schema::create('project_units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->json('label');
            $table->json('floor_type')->nullable();
            $table->unsignedSmallInteger('area_sqm')->nullable();
            $table->unsignedSmallInteger('garden_area_sqm')->nullable();
            $table->unsignedTinyInteger('rooms_count')->nullable();
            $table->unsignedTinyInteger('bathrooms_count')->nullable();
            $table->json('specs_summary')->nullable();
            $table->string('availability_status', 20)->default('available')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('project_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->json('title');
            $table->json('description')->nullable();
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->date('milestone_date')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_updates');
        Schema::dropIfExists('project_units');
        Schema::dropIfExists('project_media');
        Schema::dropIfExists('projects');
    }
};
