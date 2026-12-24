<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leads') && ! Schema::hasColumn('leads', 'email')) {
            Schema::table('leads', function (Blueprint $table): void {
                $table->string('email', 150)->nullable()->index()->after('phone_normalized');
            });
        }

        if (! Schema::hasTable('email_templates')) {
            Schema::create('email_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 80)->unique();
                $table->string('name_ar', 160);
                $table->string('description_ar', 400)->nullable();
                $table->string('category', 20)->default('automated')->index(); // automated | manual
                $table->string('audience', 20)->default('client')->index(); // admin | client | team
                $table->boolean('is_active')->default(true)->index();

                $table->string('subject_ar', 220);
                $table->string('subject_en', 220)->nullable();
                $table->string('preheader_ar', 250)->nullable();
                $table->string('preheader_en', 250)->nullable();
                $table->text('body_ar');
                $table->text('body_en')->nullable();
                $table->string('cta_label_ar', 100)->nullable();
                $table->string('cta_label_en', 100)->nullable();
                $table->string('cta_url_placeholder', 200)->nullable();
                $table->json('available_variables')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('email_logs')) {
            Schema::create('email_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('template_key', 80)->nullable()->index();
                $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();

                $table->string('recipient_email', 150)->index();
                $table->string('recipient_name', 150)->nullable();
                $table->json('cc_emails')->nullable();
                $table->string('subject', 250);
                $table->longText('body_html')->nullable();
                $table->string('locale', 10)->default('ar');
                $table->string('trigger_type', 20)->default('automated')->index(); // automated | manual | test | campaign
                $table->string('status', 20)->default('sent')->index(); // sent | failed | skipped
                $table->string('mailer_used', 30)->nullable();
                $table->string('attachment_path', 300)->nullable();
                $table->string('attachment_name', 200)->nullable();
                $table->text('error_message')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index(['lead_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('admin_notifications')) {
            Schema::create('admin_notifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('type', 60)->index();
                $table->string('severity', 20)->default('info'); // info | success | warning | danger
                $table->string('title', 180);
                $table->string('body', 400);
                $table->string('action_url', 500)->nullable();
                $table->string('action_label', 80)->nullable();
                $table->string('entity_type', 40)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();

                $table->index(['user_id', 'read_at', 'id']);
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('email_templates');

        if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'email')) {
            Schema::table('leads', function (Blueprint $table): void {
                $table->dropIndex(['email']);
                $table->dropColumn('email');
            });
        }
    }
};
