<?php

/**
 * AFRITRAVEL - Web Routes
 *
 * Convention:  [ControllerClass::class, 'method']
 * Middleware:  Defined in /middlewares/
 */

use Controllers\AuthController;
use Controllers\BookingController;
use Controllers\DestinationController;
use Controllers\EventController;
use Controllers\HotelController;
use Controllers\MessageController;
use Controllers\OperatorOnboardingController;
use Controllers\PaymentController;
use Controllers\ProfileController;
use Controllers\ReviewController;
use Controllers\SearchController;
use Controllers\TourController;
use Controllers\AdminController;
use Controllers\AdminApprovalController;
use Controllers\AdminReportController;
use Controllers\AdminUserController;
use Controllers\AvailabilityController;
use Middlewares\AuthMiddleware;
use Middlewares\GuestMiddleware;
use Middlewares\AdminMiddleware;
use Middlewares\OperatorMiddleware;

// ─────────────────────────────────────────────
// HOME / PUBLIC
// ─────────────────────────────────────────────
$router->get('/', [TourController::class, 'home'])->name('home');
$router->get('/about', fn() => Core\View::render('pages.about'))->name('about');
$router->get('/contact', fn() => Core\View::render('pages.contact'))->name('contact');
$router->post('/contact', [MessageController::class, 'contactSubmit'])->name('contact.submit');

// ─────────────────────────────────────────────
// AUTH (guests only)
// ─────────────────────────────────────────────
$router->group(['prefix' => '', 'middleware' => [GuestMiddleware::class]], function ($r) use (
    $router, AuthController
) {
    $router->get('/register', [AuthController::class, 'showRegister'])->name('register');
    $router->post('/register', [AuthController::class, 'register'])->name('register.submit');
    $router->get('/login', [AuthController::class, 'showLogin'])->name('login');
    $router->post('/login', [AuthController::class, 'login'])->name('login.submit');
    $router->get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.forgot');
    $router->post('/forgot-password', [AuthController::class, 'sendReset'])->name('password.forgot.submit');
    $router->get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    $router->post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset.submit');
});

// Auth (requires login)
$router->post('/logout', [AuthController::class, 'logout'])->name('logout');
$router->get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('email.verify');
$router->post('/email/resend', [AuthController::class, 'resendVerification'])->name('email.resend');

// ─────────────────────────────────────────────
// SEARCH
// ─────────────────────────────────────────────
$router->get('/search', [SearchController::class, 'index'])->name('search');

// ─────────────────────────────────────────────
// DESTINATIONS
// ─────────────────────────────────────────────
$router->get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
$router->get('/destinations/{slug}', [DestinationController::class, 'show'])->name('destinations.show');

// ─────────────────────────────────────────────
// TOURS
// ─────────────────────────────────────────────
$router->get('/tours', [TourController::class, 'index'])->name('tours.index');
$router->get('/tours/{slug}', [TourController::class, 'show'])->name('tours.show');

// ─────────────────────────────────────────────
// HOTELS
// ─────────────────────────────────────────────
$router->get('/hotels', [HotelController::class, 'index'])->name('hotels.index');
$router->get('/hotels/{slug}', [HotelController::class, 'show'])->name('hotels.show');
$router->get('/hotels/{hotelSlug}/rooms', [HotelController::class, 'rooms'])->name('hotels.rooms');

// ─────────────────────────────────────────────
// EVENTS
// ─────────────────────────────────────────────
$router->get('/events', [EventController::class, 'index'])->name('events.index');
$router->get('/events/{slug}', [EventController::class, 'show'])->name('events.show');

// ─────────────────────────────────────────────
// AVAILABILITY CHECK (AJAX)
// ─────────────────────────────────────────────
$router->post('/availability/tour', [AvailabilityController::class, 'checkTour'])->name('availability.tour');
$router->post('/availability/hotel', [AvailabilityController::class, 'checkHotel'])->name('availability.hotel');
$router->post('/availability/event', [AvailabilityController::class, 'checkEvent'])->name('availability.event');

// ─────────────────────────────────────────────
// AUTHENTICATED USER ROUTES
// ─────────────────────────────────────────────
$router->group(['prefix' => '', 'middleware' => [AuthMiddleware::class]], function ($r) use (
    $router,
    BookingController, PaymentController, ProfileController,
    ReviewController, MessageController
) {
    // — Profile ——————————————————————————————
    $router->get('/profile',               [ProfileController::class, 'show'])->name('profile');
    $router->get('/profile/edit',          [ProfileController::class, 'edit'])->name('profile.edit');
    $router->post('/profile/edit',         [ProfileController::class, 'update'])->name('profile.update');
    $router->post('/profile/avatar',       [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    $router->post('/profile/password',     [ProfileController::class, 'updatePassword'])->name('profile.password');
    $router->get('/profile/favourites',    [ProfileController::class, 'favourites'])->name('profile.favourites');
    $router->post('/favourites/toggle',    [ProfileController::class, 'toggleFavourite'])->name('favourites.toggle');

    // — Bookings ——————————————————————————————
    $router->get('/bookings',                     [BookingController::class, 'index'])->name('bookings.index');
    $router->get('/bookings/{reference}',         [BookingController::class, 'show'])->name('bookings.show');
    $router->get('/book/tour/{scheduleId}',       [BookingController::class, 'bookTour'])->name('book.tour');
    $router->get('/book/hotel/{roomId}',          [BookingController::class, 'bookHotel'])->name('book.hotel');
    $router->get('/book/event/{ticketId}',        [BookingController::class, 'bookEvent'])->name('book.event');
    $router->post('/bookings/store',              [BookingController::class, 'store'])->name('bookings.store');
    $router->post('/bookings/{reference}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    $router->get('/bookings/success',             [BookingController::class, 'success'])->name('bookings.success');
    $router->get('/bookings/cancel',              [BookingController::class, 'cancelled'])->name('bookings.cancelled');
    $router->get('/bookings/failed',              [BookingController::class, 'failed'])->name('bookings.failed');

    // — Payments ——————————————————————————————
    $router->post('/payments/initiate', [PaymentController::class, 'initiate'])->name('payments.initiate');
    $router->get('/payments/verify',    [PaymentController::class, 'verify'])->name('payments.verify');

    // — Reviews ——————————————————————————————
    $router->get('/reviews/create/{type}/{id}', [ReviewController::class, 'create'])->name('reviews.create');
    $router->post('/reviews',                   [ReviewController::class, 'store'])->name('reviews.store');
    $router->delete('/reviews/{id}',            [ReviewController::class, 'destroy'])->name('reviews.destroy');

    // — Messages ——————————————————————————————
    $router->get('/messages',                       [MessageController::class, 'index'])->name('messages.index');
    $router->get('/messages/{threadId}',            [MessageController::class, 'show'])->name('messages.show');
    $router->post('/messages/{threadId}/reply',     [MessageController::class, 'reply'])->name('messages.reply');
    $router->post('/messages/start/{operatorId}',   [MessageController::class, 'start'])->name('messages.start');
});

// ─────────────────────────────────────────────
// OPERATOR ONBOARDING
// ─────────────────────────────────────────────
$router->group(['prefix' => '/become-operator', 'middleware' => [AuthMiddleware::class]], function ($r) use (
    $router, OperatorOnboardingController
) {
    $router->get('/',        [OperatorOnboardingController::class, 'step1'])->name('operator.step1');
    $router->post('/step1',  [OperatorOnboardingController::class, 'saveStep1'])->name('operator.step1.save');
    $router->get('/step2',   [OperatorOnboardingController::class, 'step2'])->name('operator.step2');
    $router->post('/step2',  [OperatorOnboardingController::class, 'saveStep2'])->name('operator.step2.save');
    $router->get('/step3',   [OperatorOnboardingController::class, 'step3'])->name('operator.step3');
    $router->post('/step3',  [OperatorOnboardingController::class, 'saveStep3'])->name('operator.step3.save');
    $router->get('/pending', [OperatorOnboardingController::class, 'pending'])->name('operator.pending');
});

// ─────────────────────────────────────────────
// OPERATOR DASHBOARD
// ─────────────────────────────────────────────
$router->group(['prefix' => '/operator', 'middleware' => [AuthMiddleware::class, OperatorMiddleware::class]], function ($r) use (
    $router,
    TourController, HotelController, EventController,
    AvailabilityController, ReviewController, BookingController
) {
    $router->get('/dashboard',  [TourController::class, 'operatorDashboard'])->name('operator.dashboard');

    // — Tours ————————————————————————————————
    $router->get('/tours',              [TourController::class, 'operatorIndex'])->name('operator.tours');
    $router->get('/tours/create',       [TourController::class, 'create'])->name('operator.tours.create');
    $router->post('/tours',             [TourController::class, 'store'])->name('operator.tours.store');
    $router->get('/tours/{id}/edit',    [TourController::class, 'edit'])->name('operator.tours.edit');
    $router->post('/tours/{id}',        [TourController::class, 'update'])->name('operator.tours.update');
    $router->delete('/tours/{id}',      [TourController::class, 'destroy'])->name('operator.tours.destroy');
    $router->get('/tours/{id}/schedules', [TourController::class, 'schedules'])->name('operator.tours.schedules');
    $router->post('/tours/{id}/schedules', [TourController::class, 'addSchedule'])->name('operator.tours.schedules.add');

    // — Hotels ————————————————————————————————
    $router->get('/hotels',              [HotelController::class, 'operatorIndex'])->name('operator.hotels');
    $router->get('/hotels/create',       [HotelController::class, 'create'])->name('operator.hotels.create');
    $router->post('/hotels',             [HotelController::class, 'store'])->name('operator.hotels.store');
    $router->get('/hotels/{id}/edit',    [HotelController::class, 'edit'])->name('operator.hotels.edit');
    $router->post('/hotels/{id}',        [HotelController::class, 'update'])->name('operator.hotels.update');
    $router->delete('/hotels/{id}',      [HotelController::class, 'destroy'])->name('operator.hotels.destroy');
    $router->get('/hotels/{id}/rooms',   [HotelController::class, 'manageRooms'])->name('operator.hotels.rooms');
    $router->post('/hotels/{id}/rooms',  [HotelController::class, 'addRoom'])->name('operator.hotels.rooms.add');
    $router->get('/rooms/{id}/availability', [AvailabilityController::class, 'manage'])->name('operator.rooms.availability');
    $router->post('/rooms/{id}/availability', [AvailabilityController::class, 'update'])->name('operator.rooms.availability.update');

    // — Events ————————————————————————————————
    $router->get('/events',             [EventController::class, 'operatorIndex'])->name('operator.events');
    $router->get('/events/create',      [EventController::class, 'create'])->name('operator.events.create');
    $router->post('/events',            [EventController::class, 'store'])->name('operator.events.store');
    $router->get('/events/{id}/edit',   [EventController::class, 'edit'])->name('operator.events.edit');
    $router->post('/events/{id}',       [EventController::class, 'update'])->name('operator.events.update');
    $router->delete('/events/{id}',     [EventController::class, 'destroy'])->name('operator.events.destroy');

    // — Bookings (operator view) ——————————————
    $router->get('/bookings',           [BookingController::class, 'operatorIndex'])->name('operator.bookings');
    $router->get('/bookings/{ref}',     [BookingController::class, 'operatorShow'])->name('operator.bookings.show');
    $router->post('/bookings/{ref}/confirm', [BookingController::class, 'confirm'])->name('operator.bookings.confirm');

    // — Reviews (operator view) ———————————————
    $router->get('/reviews',            [ReviewController::class, 'operatorIndex'])->name('operator.reviews');
    $router->post('/reviews/{id}/reply', [ReviewController::class, 'operatorReply'])->name('operator.reviews.reply');
});

// ─────────────────────────────────────────────
// ADMIN PANEL
// ─────────────────────────────────────────────
$router->group(['prefix' => '/admin', 'middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function ($r) use (
    $router,
    AdminController, AdminApprovalController, AdminReportController, AdminUserController,
    TourController, HotelController, EventController, DestinationController, ReviewController
) {
    $router->get('/dashboard',  [AdminController::class, 'dashboard'])->name('admin.dashboard');

    // — Operator Approvals ————————————————————
    $router->get('/operators',                        [AdminApprovalController::class, 'index'])->name('admin.operators');
    $router->get('/operators/{id}',                   [AdminApprovalController::class, 'show'])->name('admin.operators.show');
    $router->post('/operators/{id}/approve',          [AdminApprovalController::class, 'approve'])->name('admin.operators.approve');
    $router->post('/operators/{id}/reject',           [AdminApprovalController::class, 'reject'])->name('admin.operators.reject');
    $router->post('/operators/{id}/suspend',          [AdminApprovalController::class, 'suspend'])->name('admin.operators.suspend');
    $router->post('/operators/{id}/reinstate',        [AdminApprovalController::class, 'reinstate'])->name('admin.operators.reinstate');

    // — Users ——————————————————————————————————
    $router->get('/users',              [AdminUserController::class, 'index'])->name('admin.users');
    $router->get('/users/{id}',         [AdminUserController::class, 'show'])->name('admin.users.show');
    $router->post('/users/{id}/ban',    [AdminUserController::class, 'ban'])->name('admin.users.ban');
    $router->post('/users/{id}/unban',  [AdminUserController::class, 'unban'])->name('admin.users.unban');

    // — Destinations ——————————————————————————
    $router->get('/destinations',           [DestinationController::class, 'adminIndex'])->name('admin.destinations');
    $router->get('/destinations/create',    [DestinationController::class, 'create'])->name('admin.destinations.create');
    $router->post('/destinations',          [DestinationController::class, 'store'])->name('admin.destinations.store');
    $router->get('/destinations/{id}/edit', [DestinationController::class, 'edit'])->name('admin.destinations.edit');
    $router->post('/destinations/{id}',     [DestinationController::class, 'update'])->name('admin.destinations.update');
    $router->delete('/destinations/{id}',   [DestinationController::class, 'destroy'])->name('admin.destinations.destroy');

    // — Reviews Moderation ————————————————————
    $router->get('/reviews',               [ReviewController::class, 'adminIndex'])->name('admin.reviews');
    $router->post('/reviews/{id}/approve', [ReviewController::class, 'approve'])->name('admin.reviews.approve');
    $router->post('/reviews/{id}/reject',  [ReviewController::class, 'reject'])->name('admin.reviews.reject');
    $router->delete('/reviews/{id}',       [ReviewController::class, 'adminDestroy'])->name('admin.reviews.destroy');

    // — Reports ———————————————————————————————
    $router->get('/reports',              [AdminReportController::class, 'index'])->name('admin.reports');
    $router->get('/reports/revenue',      [AdminReportController::class, 'revenue'])->name('admin.reports.revenue');
    $router->get('/reports/bookings',     [AdminReportController::class, 'bookings'])->name('admin.reports.bookings');
    $router->get('/reports/operators',    [AdminReportController::class, 'operators'])->name('admin.reports.operators');
    $router->get('/reports/export/{type}', [AdminReportController::class, 'export'])->name('admin.reports.export');
});

// ─────────────────────────────────────────────
// WEBHOOKS (no CSRF — signed by gateway)
// ─────────────────────────────────────────────
use Controllers\WebhookController;
$router->post('/webhooks/paystack',    [WebhookController::class, 'paystack'])->name('webhooks.paystack');
$router->post('/webhooks/flutterwave', [WebhookController::class, 'flutterwave'])->name('webhooks.flutterwave');
$router->post('/webhooks/stripe',      [WebhookController::class, 'stripe'])->name('webhooks.stripe');
$router->post('/webhooks/mpesa',       [WebhookController::class, 'mpesa'])->name('webhooks.mpesa');