<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_testimonials', function (Blueprint $table): void {
            $table->id();
            $table->json('client_name');
            $table->json('client_subtitle')->nullable();
            $table->json('quote')->nullable();
            $table->string('video_provider', 20)->default('youtube'); // youtube | vimeo | mp4
            $table->string('video_url', 500);
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('thumbnail_webp', 255)->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->json('category')->nullable();
            $table->json('question');
            $table->json('answer');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 140)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('blog_categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug', 180)->unique();
            $table->json('title');
            $table->json('excerpt')->nullable();
            $table->json('content');
            $table->string('featured_image', 255)->nullable();
            $table->string('featured_webp', 255)->nullable();
            $table->unsignedTinyInteger('reading_time_minutes')->default(3);
            $table->string('status', 20)->default('draft')->index(); // draft | published | scheduled
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('views_count')->default(0);
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_categories');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('video_testimonials');
    }
};
