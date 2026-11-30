<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DepartureController as AdminDepartureController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Admin\TripRequestController as AdminTripRequestController;
use App\Http\Controllers\Admin\FilmRequestController as AdminFilmRequestController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\ReviewRequestController as AdminReviewRequestController;
use App\Http\Controllers\Admin\TomorrowController as AdminTomorrowController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use App\Http\Controllers\Admin\TourController as AdminTourController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\TripRequestController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyBookingController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\FilmRequestController;
use App\Http\Controllers\GuidesController;
use App\Http\Controllers\TourController;
use Illuminate\Support\Facades\Route;

Route::post('/assistant/recommend', [AssistantController::class, 'recommend'])
    ->middleware('throttle:30,1')
    ->name('assistant.recommend');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware(['throttle:10,1', 'spam']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/my-bookings', [MyBookingController::class, 'index'])->name('bookings.mine');
    Route::patch('/my-bookings/{booking}/cancel', [MyBookingController::class, 'cancel'])->name('bookings.mine.cancel');
});

Route::get('/tours', [TourController::class, 'index'])->name('tours.index');
Route::get('/tours/{tour:slug}', [TourController::class, 'show'])->name('tours.show');
Route::get('/tours/{tour:slug}/book', [BookingController::class, 'create'])->name('bookings.create');
Route::post('/tours/{tour:slug}/bookings', [BookingController::class, 'store'])
    ->middleware(['throttle:60,1', 'spam'])
    ->name('bookings.store');
Route::get('/booking/{booking:reference}', [BookingController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('bookings.show');
Route::post('/booking/{booking:reference}/review', [ReviewController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('bookings.review');
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::inertia('/privacy', 'Privacy')->name('privacy');
Route::post('/booking/{booking:reference}/photos', [GalleryController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('bookings.photos');

Route::get('/guides', [GuidesController::class, 'index'])->name('guides.index');
Route::get('/film-your-journey', [FilmRequestController::class, 'create'])->name('film.create');
Route::post('/film-your-journey', [FilmRequestController::class, 'store'])
    ->middleware(['throttle:30,1', 'spam'])
    ->name('film.store');

Route::get('/plan-your-trip', [TripRequestController::class, 'create'])->name('plan-trip.create');
Route::post('/plan-your-trip', [TripRequestController::class, 'store'])
    ->middleware(['throttle:30,1', 'spam'])
    ->name('plan-trip.store');

Route::get('/academy', [AcademyController::class, 'index'])->name('academy.index');
Route::get('/academy/glyphs', [AcademyController::class, 'glyphs'])->name('academy.glyphs');
Route::get('/academy/lessons/{lesson:slug}', [AcademyController::class, 'lesson'])->name('academy.lesson');
Route::get('/academy/name', [AcademyController::class, 'name'])->name('academy.name');
Route::get('/academy/quiz', [AcademyController::class, 'quiz'])->name('academy.quiz');
Route::post('/academy/quiz/check', [AcademyController::class, 'check'])
    ->middleware('throttle:30,1')
    ->name('academy.quiz.check');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('/trip-requests', [AdminTripRequestController::class, 'index'])->name('trip-requests.index');
    Route::get('/announcement', [AdminAnnouncementController::class, 'edit'])->name('announcement.edit');
    Route::put('/announcement', [AdminAnnouncementController::class, 'update'])->name('announcement.update');
    Route::get('/review-requests', [AdminReviewRequestController::class, 'index'])->name('review-requests.index');
    Route::get('/tomorrow', [AdminTomorrowController::class, 'index'])->name('tomorrow.index');
    Route::get('/film-requests', [AdminFilmRequestController::class, 'index'])->name('film-requests.index');
    Route::patch('/film-requests/{filmRequest}', [AdminFilmRequestController::class, 'update'])->name('film-requests.update');
    Route::delete('/film-requests/{filmRequest}', [AdminFilmRequestController::class, 'destroy'])->name('film-requests.destroy');
    Route::patch('/trip-requests/{tripRequest}/status', [AdminTripRequestController::class, 'updateStatus'])->name('trip-requests.status');
    Route::delete('/trip-requests/{tripRequest}', [AdminTripRequestController::class, 'destroy'])->name('trip-requests.destroy');

    Route::get('/settings', [AdminSiteSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSiteSettingController::class, 'update'])->name('settings.update');
    Route::get('/gallery', [AdminGalleryController::class, 'index'])->name('gallery.index');
    Route::patch('/gallery/{photo}/toggle', [AdminGalleryController::class, 'toggle'])->name('gallery.toggle');
    Route::delete('/gallery/{photo}', [AdminGalleryController::class, 'destroy'])->name('gallery.destroy');
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/toggle', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
    Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking:reference}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking:reference}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.status');

    Route::get('/tours', [AdminTourController::class, 'index'])->name('tours.index');
    Route::get('/tours/create', [AdminTourController::class, 'create'])->name('tours.create');
    Route::post('/tours', [AdminTourController::class, 'store'])->name('tours.store');
    Route::get('/tours/{tour:slug}/edit', [AdminTourController::class, 'edit'])->name('tours.edit');
    Route::put('/tours/{tour:slug}', [AdminTourController::class, 'update'])->name('tours.update');
    Route::delete('/tours/{tour:slug}', [AdminTourController::class, 'destroy'])->name('tours.destroy');
    Route::patch('/tours/{tour:slug}/toggle', [AdminTourController::class, 'toggle'])->name('tours.toggle');

    Route::post('/tours/{tour:slug}/departures', [AdminDepartureController::class, 'store'])->name('tours.departures.store');
    Route::patch('/tours/{tour:slug}/departures/{departure}/toggle', [AdminDepartureController::class, 'toggle'])->name('tours.departures.toggle');
    Route::delete('/tours/{tour:slug}/departures/{departure}', [AdminDepartureController::class, 'destroy'])->name('tours.departures.destroy');

    Route::get('/destinations', [AdminDestinationController::class, 'index'])->name('destinations.index');
    Route::get('/destinations/{destination:slug}/edit', [AdminDestinationController::class, 'edit'])->name('destinations.edit');
    Route::put('/destinations/{destination:slug}', [AdminDestinationController::class, 'update'])->name('destinations.update');
});

Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/{destination:slug}', [DestinationController::class, 'show'])->name('destinations.show');
