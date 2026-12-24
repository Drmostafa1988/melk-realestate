<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tracking_sessions')) {
            Schema::create('tracking_sessions', function (Blueprint $table): void {
                $table->id();
                $table->string('visitor_hash', 64)->index();
                $table->string('session_key', 64)->unique();
                $table->string('landing_path', 255)->default('/');
                $table->string('locale', 5)->default('ar');
                $table->string('device_type', 20)->default('desktop');
                $table->string('referrer_host', 160)->nullable();
                $table->string('utm_source', 100)->nullable()->index();
                $table->string('utm_medium', 100)->nullable();
                $table->string('utm_campaign', 150)->nullable()->index();
                $table->string('utm_content', 150)->nullable();
                $table->string('utm_term', 150)->nullable();
                $table->unsignedTinyInteger('max_scroll_depth')->default(0);
                $table->unsignedSmallInteger('page_views_count')->default(0);
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->timestamps();

                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('tracking_events')) {
            Schema::create('tracking_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tracking_session_id')->constrained('tracking_sessions')->cascadeOnDelete();
                $table->string('event_name', 50)->index();
                $table->string('page_path', 255)->default('/');
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('target_label', 120)->nullable()->index();
                $table->json('meta_json')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['event_name', 'created_at']);
            });
        }

        if (! Schema::hasTable('pixel_delivery_logs')) {
            Schema::create('pixel_delivery_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->string('pixel_id', 40)->nullable();
                $table->string('event_name', 50)->index();
                $table->string('event_id', 80)->index();
                $table->string('channel', 20)->default('capi');
                $table->string('delivery_status', 20)->default('pending')->index(); // sent | failed | test_mode | skipped
                $table->unsignedSmallInteger('http_status')->nullable();
                $table->unsignedTinyInteger('attempt_count')->default(1);
                $table->text('error_message')->nullable();
                $table->json('payload_summary')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['delivery_status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pixel_delivery_logs');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('tracking_sessions');
    }
};
