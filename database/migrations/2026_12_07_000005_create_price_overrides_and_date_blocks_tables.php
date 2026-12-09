<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villa_id')->constrained('villas')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedBigInteger('harga');
            $table->unsignedTinyInteger('min_malam')->nullable()->comment('Override minimal malam periode ini jika diisi');
            $table->string('catatan', 180)->nullable();
            $table->timestamps();

            $table->index(['villa_id', 'tanggal_mulai', 'tanggal_selesai'], 'idx_po_lookup');
        });

        Schema::create('date_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villa_id')->constrained('villas')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('alasan', ['perawatan', 'pemilik', 'lainnya'])->default('perawatan');
            $table->string('catatan', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['villa_id', 'tanggal_mulai', 'tanggal_selesai'], 'idx_db_lookup');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE price_overrides ADD CONSTRAINT chk_po_dates CHECK (tanggal_selesai >= tanggal_mulai)');
            DB::statement('ALTER TABLE date_blocks ADD CONSTRAINT chk_db_dates CHECK (tanggal_selesai >= tanggal_mulai)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('date_blocks');
        Schema::dropIfExists('price_overrides');
    }
};
