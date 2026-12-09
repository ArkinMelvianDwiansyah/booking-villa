<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('draft_token', 20)->unique('uk_bookings_draft_token');
            $table->string('kode_booking', 30)->nullable()->unique('uk_bookings_kode');
            $table->foreignId('villa_id')->constrained('villas')->restrictOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('guests')->nullOnDelete()
                ->comment('NULL saat masih draft; diisi/upsert saat diproses admin');
            $table->string('guest_name_draft', 120)->nullable();
            $table->string('guest_wa_draft', 25)->nullable();
            $table->date('checkin_date');
            $table->date('checkout_date');
            $table->unsignedSmallInteger('malam');
            $table->unsignedSmallInteger('jumlah_tamu');
            $table->enum('status', [
                'draft',
                'menunggu_pembayaran',
                'terkonfirmasi',
                'check_in',
                'selesai',
                'dibatalkan',
                'kedaluwarsa',
            ])->default('draft');
            $table->enum('status_pembayaran', ['belum', 'dp', 'lunas', 'refund'])->default('belum');
            $table->enum('sumber', ['web', 'wa', 'manual'])->default('web');
            $table->unsignedBigInteger('harga_sewa_snapshot');
            $table->unsignedBigInteger('biaya_tambahan')->default(0);
            $table->text('catatan_biaya_tambahan')->nullable();
            $table->unsignedBigInteger('biaya_admin')->default(0);
            $table->unsignedBigInteger('total')->comment('harga_sewa_snapshot + biaya_tambahan + biaya_admin');
            $table->unsignedBigInteger('dp_nominal')->default(0);
            $table->unsignedBigInteger('deposit_nominal')->default(0)->comment('Terpisah dari total & omzet');
            $table->enum('deposit_status', [
                'tidak_ada',
                'belum_dititip',
                'dititip',
                'dikembalikan',
                'dipotong',
            ])->default('tidak_ada');
            $table->text('deposit_catatan')->nullable();
            $table->dateTime('batas_dp_at')->nullable();
            $table->date('batas_pelunasan_at')->nullable();
            $table->text('catatan_tamu')->nullable();
            $table->text('catatan_internal')->nullable();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikonfirmasi_at')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->unsignedBigInteger('refund_nominal')->default(0);
            $table->timestamp('telegram_notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'checkin_date'], 'idx_bookings_status_checkin');
            $table->index(['villa_id', 'checkin_date', 'checkout_date', 'guest_wa_draft', 'status'], 'idx_bookings_dedup');
            $table->index('guest_id', 'idx_bookings_guest');
        });

        Schema::create('booking_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('villa_id')->constrained('villas')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedBigInteger('harga');
            $table->timestamps();

            $table->unique(['villa_id', 'tanggal'], 'uk_booking_nights_villa_tanggal');
            $table->index('booking_id', 'idx_bn_booking');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_dates CHECK (checkout_date > checkin_date)');
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_malam CHECK (malam >= 1)');
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_tamu CHECK (jumlah_tamu >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_nights');
        Schema::dropIfExists('bookings');
    }
};
