<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portal_members')) {
            Schema::create('portal_members', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
                $table->string('name', 150);
                $table->string('email', 160)->nullable()->unique();
                $table->string('phone', 35);
                $table->string('phone_normalized', 35)->unique();
                $table->string('national_id_masked', 30)->nullable();
                $table->string('preferred_locale', 5)->default('ar');
                $table->string('password');
                $table->boolean('must_change_password')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_login_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['is_active', 'created_at']);
            });
        }

        if (! Schema::hasTable('project_unions')) {
            Schema::create('project_unions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->unique()->constrained('projects')->cascadeOnDelete();
                $table->string('union_name_ar', 180);
                $table->string('union_name_en', 180)->nullable();
                $table->string('bank_name', 150)->nullable();
                $table->string('bank_account_masked', 80)->nullable();
                $table->string('auditor_name', 150)->nullable();
                $table->decimal('supervision_fee_percent', 5, 2)->default(10.00);
                $table->decimal('withdrawal_penalty_percent', 5, 2)->default(20.00);
                $table->unsignedBigInteger('total_pool_egp')->default(0);
                $table->unsignedSmallInteger('target_members_count')->default(10);
                $table->string('whatsapp_group_url', 300)->nullable();
                $table->string('site_location_url', 400)->nullable();
                $table->text('governance_notes_ar')->nullable();
                $table->text('governance_notes_en')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_memberships')) {
            Schema::create('project_memberships', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_union_id')->constrained('project_unions')->cascadeOnDelete();
                $table->foreignId('portal_member_id')->constrained('portal_members')->cascadeOnDelete();
                $table->string('unit_label', 120);
                $table->string('floor_label', 60)->nullable();
                $table->unsignedSmallInteger('area_sqm')->nullable();
                $table->unsignedBigInteger('total_share_egp')->default(0);
                $table->date('joined_at')->nullable();
                $table->date('next_payment_due_date')->nullable();
                $table->unsignedBigInteger('next_payment_amount_egp')->nullable();
                $table->string('status', 20)->default('active'); // active | completed | suspended
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['project_union_id', 'status']);
                $table->index(['portal_member_id', 'status']);
            });
        }

        if (! Schema::hasTable('project_stages')) {
            Schema::create('project_stages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_union_id')->constrained('project_unions')->cascadeOnDelete();
                $table->string('title_ar', 160);
                $table->string('title_en', 160)->nullable();
                $table->text('description_ar')->nullable();
                $table->text('description_en')->nullable();
                $table->string('status', 20)->default('upcoming'); // upcoming | in_progress | completed
                $table->unsignedTinyInteger('completion_percent')->default(0);
                $table->unsignedBigInteger('planned_cost_egp')->default(0);
                $table->unsignedBigInteger('actual_cost_egp')->default(0);
                $table->date('started_at')->nullable();
                $table->date('completed_at')->nullable();
                $table->string('video_url', 300)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['project_union_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('project_stage_media')) {
            Schema::create('project_stage_media', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_stage_id')->constrained('project_stages')->cascadeOnDelete();
                $table->string('path', 255);
                $table->string('webp_path', 255)->nullable();
                $table->string('caption_ar', 200)->nullable();
                $table->string('caption_en', 200)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('member_payments')) {
            Schema::create('member_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_membership_id')->constrained('project_memberships')->cascadeOnDelete();
                $table->foreignId('project_stage_id')->nullable()->constrained('project_stages')->nullOnDelete();
                $table->string('title_ar', 180);
                $table->string('title_en', 180)->nullable();
                $table->unsignedBigInteger('amount_egp');
                $table->date('paid_at');
                $table->string('payment_method', 30)->default('bank_transfer'); // bank_transfer | cheque | cash | instapay
                $table->string('reference_no', 80)->nullable();
                $table->string('receipt_path', 255)->nullable(); // Stored on private local disk
                $table->string('status', 20)->default('confirmed'); // confirmed | pending | rejected
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['project_membership_id', 'paid_at']);
            });
        }

        if (! Schema::hasTable('project_ledger_entries')) {
            Schema::create('project_ledger_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_union_id')->constrained('project_unions')->cascadeOnDelete();
                $table->foreignId('project_stage_id')->nullable()->constrained('project_stages')->nullOnDelete();
                $table->string('entry_type', 25)->default('disbursement'); // disbursement | deposit | fee
                $table->string('title_ar', 200);
                $table->string('title_en', 200)->nullable();
                $table->string('vendor_or_party', 160)->nullable();
                $table->unsignedBigInteger('amount_egp');
                $table->date('entry_date');
                $table->string('reference_no', 80)->nullable();
                $table->boolean('approved_by_auditor')->default(true);
                $table->string('attachment_path', 255)->nullable(); // Stored on private local disk
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['project_union_id', 'entry_date']);
            });
        }

        if (! Schema::hasTable('project_issues')) {
            Schema::create('project_issues', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_union_id')->constrained('project_unions')->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by_member_id')->nullable()->constrained('portal_members')->nullOnDelete();
                $table->string('title_ar', 200);
                $table->string('title_en', 200)->nullable();
                $table->text('description_ar');
                $table->text('description_en')->nullable();
                $table->text('proposed_solution_ar')->nullable();
                $table->text('proposed_solution_en')->nullable();
                $table->string('category', 30)->default('engineering'); // engineering | financial | legal | procurement | general
                $table->string('priority', 20)->default('normal'); // normal | important | urgent
                $table->string('status', 20)->default('discussing'); // open | discussing | agreed | resolved
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['project_union_id', 'status']);
            });
        }

        if (! Schema::hasTable('project_issue_comments')) {
            Schema::create('project_issue_comments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_issue_id')->constrained('project_issues')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('portal_member_id')->nullable()->constrained('portal_members')->nullOnDelete();
                $table->text('body');
                $table->boolean('is_official_decision')->default(false);
                $table->timestamps();

                $table->index(['project_issue_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('project_union_documents')) {
            Schema::create('project_union_documents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_union_id')->constrained('project_unions')->cascadeOnDelete();
                $table->string('title_ar', 180);
                $table->string('title_en', 180)->nullable();
                $table->string('category', 30)->default('contract'); // contract | permit | financial_report | engineering | bylaws
                $table->string('file_path', 255); // Stored on private local disk
                $table->unsignedInteger('file_size_kb')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['project_union_id', 'category']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_union_documents');
        Schema::dropIfExists('project_issue_comments');
        Schema::dropIfExists('project_issues');
        Schema::dropIfExists('project_ledger_entries');
        Schema::dropIfExists('member_payments');
        Schema::dropIfExists('project_stage_media');
        Schema::dropIfExists('project_stages');
        Schema::dropIfExists('project_memberships');
        Schema::dropIfExists('project_unions');
        Schema::dropIfExists('portal_members');
    }
};
