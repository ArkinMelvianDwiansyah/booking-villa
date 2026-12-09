<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villa_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villa_id')->constrained('villas')->cascadeOnDelete();
            $table->string('path', 255)->comment('Path WebP large di disk public');
            $table->string('thumb_path', 255)->comment('Path WebP thumbnail di disk public');
            $table->string('alt_text', 180)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->timestamps();

            $table->index(['villa_id', 'is_cover', 'urutan'], 'idx_villa_photos_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villa_photos');
    }
};
