<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villa_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villa_id')->constrained('villas')->cascadeOnDelete();
            $table->string('nama_tamu', 120);
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('komentar');
            $table->string('sumber', 60)->default('Google');
            $table->date('tanggal_menginap')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['villa_id', 'is_published', 'urutan'], 'idx_reviews_public');
            $table->index(['is_published', 'is_featured'], 'idx_reviews_featured');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE villa_reviews ADD CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('villa_reviews');
    }
};
