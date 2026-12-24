<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->string('full_name', 150);
            $table->string('phone', 30);
            $table->string('phone_normalized', 30)->index();
            $table->string('preferred_city', 120)->nullable()->index();
            $table->string('budget_tier', 60)->nullable()->index();
            $table->unsignedBigInteger('calculator_budget_egp')->nullable();
            $table->unsignedBigInteger('calculator_estimated_saving_egp')->nullable();
            $table->string('property_type', 30)->default('unspecified')->index();
            $table->string('target_timeline', 30)->nullable()->index();
            $table->text('message')->nullable();

            // Attribution & Anti-Abuse Metadata (Admin Only — Never Public)
            $table->string('source_page', 50)->default('landing_form')->index();
            $table->string('locale', 10)->default('ar');
            $table->string('utm_source', 100)->nullable()->index();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 150)->nullable()->index();
            $table->string('utm_content', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('referrer_url', 500)->nullable();
            $table->string('ip_address', 45)->nullable();

            // Mini-CRM Pipeline
            $table->string('status', 30)->default('new')->index();
            $table->string('priority', 20)->default('warm')->index();
            $table->timestamp('next_followup_at')->nullable()->index();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['assigned_to', 'status']);
        });

        Schema::create('lead_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30)->default('note')->index(); // created | note | call | whatsapp | status_change | assignment
            $table->text('body');
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};
