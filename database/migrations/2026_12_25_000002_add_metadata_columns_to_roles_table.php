<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        Schema::table('roles', function (Blueprint $table): void {
            if (! Schema::hasColumn('roles', 'label_ar')) {
                $table->string('label_ar', 120)->nullable()->after('guard_name');
            }
            if (! Schema::hasColumn('roles', 'description_ar')) {
                $table->string('description_ar', 255)->nullable()->after('label_ar');
            }
            if (! Schema::hasColumn('roles', 'hierarchy_level')) {
                $table->unsignedSmallInteger('hierarchy_level')->default(40)->after('description_ar');
            }
            if (! Schema::hasColumn('roles', 'is_system')) {
                $table->boolean('is_system')->default(false)->after('hierarchy_level');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        Schema::table('roles', function (Blueprint $table): void {
            foreach (['is_system', 'hierarchy_level', 'description_ar', 'label_ar'] as $col) {
                if (Schema::hasColumn('roles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
