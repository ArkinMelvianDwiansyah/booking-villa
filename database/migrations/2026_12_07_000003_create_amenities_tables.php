<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('ikon', 80)->comment('Nama icon SVG/Blade component');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('villa_amenity', function (Blueprint $table) {
            $table->foreignId('villa_id')->constrained('villas')->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained('amenities')->cascadeOnDelete();
            $table->primary(['villa_id', 'amenity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villa_amenity');
        Schema::dropIfExists('amenities');
    }
};
