<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('housing_models', function (Blueprint $table): void {
            $table->id();
            $table->json('badge')->nullable();
            $table->json('title');
            $table->json('description');
            $table->string('image_path', 255)->nullable();
            $table->string('webp_path', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('housing_models');
    }
};
