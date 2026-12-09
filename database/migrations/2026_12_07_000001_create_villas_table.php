<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('slug', 170)->unique('uk_villas_slug');
            $table->longText('deskripsi')->nullable();
            $table->text('alamat')->nullable();
            $table->string('plus_code', 32)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('kapasitas_tamu')->default(2);
            $table->unsignedTinyInteger('jumlah_kamar')->default(1);
            $table->unsignedTinyInteger('jumlah_kamar_mandi')->default(1);
            $table->time('jam_checkin')->default('14:00:00');
            $table->time('jam_checkout')->default('12:00:00');
            $table->longText('aturan')->nullable();
            $table->json('faq')->nullable();
            $table->unsignedBigInteger('harga_weekday');
            $table->unsignedBigInteger('harga_weekend');
            $table->json('hari_weekend')->comment('ISO day numbers 1-7, contoh [5,6] = Jumat & Sabtu');
            $table->unsignedTinyInteger('min_malam')->default(1);
            $table->unsignedBigInteger('deposit_nominal')->nullable()->comment('Jaminan kerusakan opsional per stay');
            $table->text('deposit_catatan')->nullable();
            $table->string('wa_number', 25)->nullable()->comment('Fallback ke settings.wa_global jika NULL');
            $table->string('kode_prefix', 10)->default('DNG');
            $table->enum('status', ['draft', 'aktif', 'arsip'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_featured', 'urutan'], 'idx_villas_status_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villas');
    }
};
