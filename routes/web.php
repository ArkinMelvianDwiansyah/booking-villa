<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AmenityController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CalendarController as AdminCalendarController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TutorialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VillaController as AdminVillaController;
use App\Http\Controllers\Api\CalendarController as ApiCalendarController;
use App\Http\Controllers\Api\DraftController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\VillaController as PublicVillaController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/villa', [PublicVillaController::class, 'index'])->name('villas.index');
Route::get('/villa/{slug}', [PublicVillaController::class, 'show'])->name('villas.show');
Route::get('/tentang', [PageController::class, 'about'])->name('pages.about');
Route::get('/kontak', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/kebijakan', [PageController::class, 'policy'])->name('pages.policy');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// API JSON Publik
Route::prefix('api')->group(function () {
    Route::get('/villas/{slug}/calendar', [ApiCalendarController::class, 'show'])
        ->middleware('throttle:public-calendar')
        ->name('api.villas.calendar');

    Route::post('/quote', [QuoteController::class, 'store'])
        ->middleware('throttle:public-quote')
        ->name('api.quote');

    Route::post('/drafts', [DraftController::class, 'store'])
        ->middleware('throttle:public-drafts')
        ->name('api.drafts.store');
});

// Autentikasi Admin
Route::redirect('/login', '/admin/login');
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/kalender', [AdminCalendarController::class, 'index'])->name('calendar.index');

        // Villa, Foto, Fasilitas, Override, Blok, Ulasan
        Route::get('/villas', [AdminVillaController::class, 'index'])->name('villas.index');
        Route::get('/villas/create', [AdminVillaController::class, 'create'])->name('villas.create');
        Route::post('/villas', [AdminVillaController::class, 'store'])->name('villas.store');
        Route::get('/villas/{villa}/edit', [AdminVillaController::class, 'edit'])->name('villas.edit');
        Route::put('/villas/{villa}', [AdminVillaController::class, 'update'])->name('villas.update');

        Route::post('/villas/{villa}/photos', [AdminVillaController::class, 'uploadPhotos'])->name('villas.photos.store');
        Route::post('/villas/{villa}/photos/{photo}/cover', [AdminVillaController::class, 'setCoverPhoto'])->name('villas.photos.cover');
        Route::post('/villas/{villa}/photos/reorder', [AdminVillaController::class, 'reorderPhotos'])->name('villas.photos.reorder');
        Route::delete('/villas/{villa}/photos/{photo}', [AdminVillaController::class, 'destroyPhoto'])->name('villas.photos.destroy');

        Route::post('/villas/{villa}/overrides', [AdminVillaController::class, 'storeOverride'])->name('villas.overrides.store');
        Route::delete('/villas/{villa}/overrides/{override}', [AdminVillaController::class, 'destroyOverride'])->name('villas.overrides.destroy');

        Route::post('/villas/{villa}/blocks', [AdminVillaController::class, 'storeBlock'])->name('villas.blocks.store');
        Route::delete('/villas/{villa}/blocks/{block}', [AdminVillaController::class, 'destroyBlock'])->name('villas.blocks.destroy');

        Route::post('/villas/{villa}/reviews', [AdminVillaController::class, 'storeReview'])->name('villas.reviews.store');
        Route::post('/villas/{villa}/reviews/{review}/toggle', [AdminVillaController::class, 'toggleReview'])->name('villas.reviews.toggle');
        Route::delete('/villas/{villa}/reviews/{review}', [AdminVillaController::class, 'destroyReview'])->name('villas.reviews.destroy');

        Route::resource('/amenities', AmenityController::class)->except(['show', 'create', 'edit']);

        // Booking & Transaksi
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [AdminBookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [AdminBookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/waiting-payment', [AdminBookingController::class, 'waitingPayment'])->name('bookings.waiting');
        Route::post('/bookings/{booking}/confirm-dp', [AdminBookingController::class, 'confirmDp'])->name('bookings.confirm-dp');
        Route::post('/bookings/{booking}/issue-code', [AdminBookingController::class, 'issueCode'])->name('bookings.issue-code');
        Route::post('/bookings/{booking}/payments', [AdminBookingController::class, 'recordPayment'])->name('bookings.payments.store');
        Route::patch('/bookings/{booking}/fees', [AdminBookingController::class, 'updateFees'])->name('bookings.fees.update');
        Route::patch('/bookings/{booking}/deposit', [AdminBookingController::class, 'updateDeposit'])->name('bookings.deposit.update');
        Route::post('/bookings/{booking}/reschedule', [AdminBookingController::class, 'reschedule'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/checkin', [AdminBookingController::class, 'checkin'])->name('bookings.checkin');
        Route::post('/bookings/{booking}/complete', [AdminBookingController::class, 'complete'])->name('bookings.complete');
        Route::post('/bookings/{booking}/expire', [AdminBookingController::class, 'expire'])->name('bookings.expire');
        Route::patch('/bookings/{booking}/internal-note', [AdminBookingController::class, 'updateInternalNote'])->name('bookings.note.update');
        Route::get('/bookings/{booking}/wa-template/{code}', [AdminBookingController::class, 'waTemplate'])->name('bookings.wa-template');

        // Tamu & Dokumen KTP / Bukti Bayar Privat
        Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
        Route::get('/guests/{guest}', [GuestController::class, 'show'])->name('guests.show');
        Route::put('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');

        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}/view', [DocumentController::class, 'view'])
            ->middleware('signed')
            ->name('documents.view');
        Route::get('/payments/{payment}/proof', [DocumentController::class, 'paymentProof'])
            ->middleware('signed')
            ->name('payments.proof');

        // Route Khusus Owner
        Route::middleware('role:owner')->group(function () {
            Route::delete('/villas/{villa}', [AdminVillaController::class, 'destroy'])->name('villas.destroy');
            Route::delete('/bookings/{booking}', [AdminBookingController::class, 'destroy'])->name('bookings.destroy');
            Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/test-telegram', [SettingController::class, 'testTelegram'])->name('settings.test-telegram');

            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        });

        Route::get('/tutorial', [TutorialController::class, 'index'])->name('tutorial');
    });
});
