<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->enum('jenis', ['dp', 'pelunasan', 'refund', 'deposit_masuk', 'deposit_kembali']);
            $table->unsignedBigInteger('nominal');
            $table->date('tanggal_bayar');
            $table->string('rekening_tujuan', 150)->nullable();
            $table->string('bukti_path', 255)->nullable()->comment('Path di storage/app/private terenkripsi');
            $table->string('catatan', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['booking_id', 'jenis'], 'idx_payments_booking_jenis');
        });

        Schema::create('guest_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->enum('jenis', ['ktp', 'lainnya'])->default('ktp');
            $table->string('path', 255)->comment('File terenkripsi AES-256 di storage/app/private/ktp');
            $table->string('original_name', 180)->nullable();
            $table->string('mime_type', 80);
            $table->unsignedInteger('file_size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['guest_id', 'jenis'], 'idx_gd_guest');
            $table->index('booking_id', 'idx_gd_booking');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_documents');
        Schema::dropIfExists('payments');
    }
};
