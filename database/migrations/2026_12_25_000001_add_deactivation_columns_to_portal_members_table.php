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
            return;
        }

        Schema::table('portal_members', function (Blueprint $table): void {
            if (! Schema::hasColumn('portal_members', 'deactivation_reason')) {
                $table->text('deactivation_reason')->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('portal_members', 'deactivated_at')) {
                $table->timestamp('deactivated_at')->nullable()->after('deactivation_reason');
            }
            if (! Schema::hasColumn('portal_members', 'deactivated_by')) {
                $table->foreignId('deactivated_by')->nullable()->after('deactivated_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('portal_members')) {
            return;
        }

        Schema::table('portal_members', function (Blueprint $table): void {
            if (Schema::hasColumn('portal_members', 'deactivated_by')) {
                $table->dropConstrainedForeignId('deactivated_by');
            }
            if (Schema::hasColumn('portal_members', 'deactivated_at')) {
                $table->dropColumn('deactivated_at');
            }
            if (Schema::hasColumn('portal_members', 'deactivation_reason')) {
                $table->dropColumn('deactivation_reason');
            }
        });
    }
};
