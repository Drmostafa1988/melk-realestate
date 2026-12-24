<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['projects', 'blog_posts'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'meta_keywords')) {
                    $table->json('meta_keywords')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'og_title')) {
                    $table->json('og_title')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'og_description')) {
                    $table->json('og_description')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'og_image')) {
                    $table->string('og_image', 255)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'robots_index')) {
                    $table->boolean('robots_index')->default(true);
                }
                if (! Schema::hasColumn($tableName, 'robots_follow')) {
                    $table->boolean('robots_follow')->default(true);
                }
                if (! Schema::hasColumn($tableName, 'canonical_url')) {
                    $table->string('canonical_url', 500)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'custom_json_ld')) {
                    $table->text('custom_json_ld')->nullable();
                }
            });
        }

        if (! Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('source_url', 500);
                $table->string('source_url_normalized', 255)->unique();
                $table->string('destination_url', 500)->nullable();
                $table->string('redirect_type', 10)->default('301');
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('hits_count')->default(0);
                $table->string('notes', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seo_redirects')) {
            Schema::dropIfExists('seo_redirects');
        }

        foreach (['projects', 'blog_posts'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $cols = [
                    'meta_keywords',
                    'og_title',
                    'og_description',
                    'og_image',
                    'robots_index',
                    'robots_follow',
                    'canonical_url',
                    'custom_json_ld',
                ];
                $existing = array_values(array_filter($cols, static fn (string $c): bool => Schema::hasColumn($tableName, $c)));
                if ($existing !== []) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};
