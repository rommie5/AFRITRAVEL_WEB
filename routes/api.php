<?php

/**
 * AFRITRAVEL - API Routes
 *
 * All routes here are prefixed /api/v1
 * Responses are always JSON.
 * Auth: Bearer token via personal_access_tokens table.
 */

use Controllers\AuthController;
use Controllers\TourController;
use Controllers\HotelController;
use Controllers\EventController;
use Controllers\DestinationController;
use Controllers\BookingController;
use Controllers\PaymentController;
use Controllers\ReviewController;
use Controllers\SearchController;
use Controllers\AvailabilityController;
use Controllers\ProfileController;
use Controllers\MessageController;
use Controllers\AdminController;
use Controllers\AdminReportController;
use Controllers\AdminUserController;
use Controllers\AdminApprovalController;
use Middlewares\AuthMiddleware;
use Middlewares\AdminMiddleware;
use Middlewares\OperatorMiddleware;

$router->group(['prefix' => '/api/v1'], function ($r) use (
    $router,
    AuthController, TourController, HotelController, EventController,
    DestinationController, BookingController, PaymentController,
    ReviewController, SearchController, AvailabilityController,
    ProfileController, MessageController,
    AdminController, AdminReportController, AdminUserController, AdminApprovalController
) {

    // ─────────────────────────────────────────────
    // PUBLIC API
    // ─────────────────────────────────────────────

    // Auth
    $router->post('/auth/register',       [AuthController::class, 'apiRegister'])->name('api.auth.register');
    $router->post('/auth/login',          [AuthController::class, 'apiLogin'])->name('api.auth.login');
    $router->post('/auth/forgot-password', [AuthController::class, 'apiForgot'])->name('api.auth.forgot');
    $router->post('/auth/reset-password', [AuthController::class, 'apiReset'])->name('api.auth.reset');

    // Search
    $router->get('/search',              [SearchController::class, 'api'])->name('api.search');

    // Destinations
    $router->get('/destinations',        [DestinationController::class, 'apiIndex'])->name('api.destinations.index');
    $router->get('/destinations/{slug}', [DestinationController::class, 'apiShow'])->name('api.destinations.show');

    // Tours
    $router->get('/tours',               [TourController::class, 'apiIndex'])->name('api.tours.index');
    $router->get('/tours/{slug}',        [TourController::class, 'apiShow'])->name('api.tours.show');
    $router->get('/tours/{id}/schedules', [TourController::class, 'apiSchedules'])->name('api.tours.schedules');

    // Hotels
    $router->get('/hotels',              [HotelController::class, 'apiIndex'])->name('api.hotels.index');
    $router->get('/hotels/{slug}',       [HotelController::class, 'apiShow'])->name('api.hotels.show');
    $router->get('/hotels/{id}/rooms',   [HotelController::class, 'apiRooms'])->name('api.hotels.rooms');

    // Events
    $router->get('/events',              [EventController::class, 'apiIndex'])->name('api.events.index');
    $router->get('/events/{slug}',       [EventController::class, 'apiShow'])->name('api.events.show');
    $router->get('/events/{id}/tickets', [EventController::class, 'apiTickets'])->name('api.events.tickets');

    // Availability
    $router->get('/availability/tour/{scheduleId}',   [AvailabilityController::class, 'apiTour'])->name('api.availability.tour');
    $router->get('/availability/hotel/{roomId}',       [AvailabilityController::class, 'apiHotel'])->name('api.availability.hotel');
    $router->get('/availability/event/{ticketId}',     [AvailabilityController::class, 'apiEvent'])->name('api.availability.event');

    // Reviews (public read)
    $router->get('/reviews/{type}/{id}', [ReviewController::class, 'apiIndex'])->name('api.reviews.index');

    // ─────────────────────────────────────────────
    // AUTHENTICATED API
    // ─────────────────────────────────────────────
    $router->group(['prefix' => '', 'middleware' => [AuthMiddleware::class]], function ($r) use (
        $router,
        AuthController, BookingController, PaymentController,
        ReviewController, ProfileController, MessageController
    ) {
        // Auth
        $router->post('/auth/logout',  [AuthController::class, 'apiLogout'])->name('api.auth.logout');
        $router->get('/auth/me',       [ProfileController::class, 'apiMe'])->name('api.auth.me');

        // Profile
        $router->get('/profile',       [ProfileController::class, 'apiShow'])->name('api.profile');
        $router->put('/profile',       [ProfileController::class, 'apiUpdate'])->name('api.profile.update');
        $router->post('/profile/avatar', [ProfileController::class, 'apiUpdateAvatar'])->name('api.profile.avatar');
        $router->put('/profile/password', [ProfileController::class, 'apiUpdatePassword'])->name('api.profile.password');

        // Favourites
        $router->get('/favourites',         [ProfileController::class, 'apiFavourites'])->name('api.favourites');
        $router->post('/favourites/toggle', [ProfileController::class, 'apiToggleFavourite'])->name('api.favourites.toggle');

        // Bookings
        $router->get('/bookings',                    [BookingController::class, 'apiIndex'])->name('api.bookings.index');
        $router->post('/bookings',                   [BookingController::class, 'apiStore'])->name('api.bookings.store');
        $router->get('/bookings/{reference}',        [BookingController::class, 'apiShow'])->name('api.bookings.show');
        $router->post('/bookings/{reference}/cancel', [BookingController::class, 'apiCancel'])->name('api.bookings.cancel');

        // Payments
        $router->post('/payments/initiate', [PaymentController::class, 'apiInitiate'])->name('api.payments.initiate');
        $router->get('/payments/verify',    [PaymentController::class, 'apiVerify'])->name('api.payments.verify');

        // Reviews (write)
        $router->post('/reviews',        [ReviewController::class, 'apiStore'])->name('api.reviews.store');
        $router->delete('/reviews/{id}', [ReviewController::class, 'apiDestroy'])->name('api.reviews.destroy');

        // Messages
        $router->get('/messages',                       [MessageController::class, 'apiIndex'])->name('api.messages.index');
        $router->get('/messages/{threadId}',            [MessageController::class, 'apiShow'])->name('api.messages.show');
        $router->post('/messages/{threadId}/reply',     [MessageController::class, 'apiReply'])->name('api.messages.reply');
        $router->post('/messages/start/{operatorId}',   [MessageController::class, 'apiStart'])->name('api.messages.start');

        // ─────────────────────────────────────────
        // OPERATOR API
        // ─────────────────────────────────────────
        $router->group(['prefix' => '/operator', 'middleware' => [OperatorMiddleware::class]], function ($r) use (
            $router,
            TourController, HotelController, EventController,
            BookingController, ReviewController, AvailabilityController
        ) {
            // Tours
            $router->get('/tours',               [TourController::class, 'apiOperatorIndex'])->name('api.operator.tours');
            $router->post('/tours',              [TourController::class, 'apiStore'])->name('api.operator.tours.store');
            $router->get('/tours/{id}',          [TourController::class, 'apiOperatorShow'])->name('api.operator.tours.show');
            $router->put('/tours/{id}',          [TourController::class, 'apiUpdate'])->name('api.operator.tours.update');
            $router->delete('/tours/{id}',       [TourController::class, 'apiDestroy'])->name('api.operator.tours.destroy');
            $router->post('/tours/{id}/schedules', [TourController::class, 'apiAddSchedule'])->name('api.operator.tours.schedules.add');
            $router->delete('/tours/{id}/schedules/{scheduleId}', [TourController::class, 'apiRemoveSchedule'])->name('api.operator.tours.schedules.destroy');

            // Hotels
            $router->get('/hotels',              [HotelController::class, 'apiOperatorIndex'])->name('api.operator.hotels');
            $router->post('/hotels',             [HotelController::class, 'apiStore'])->name('api.operator.hotels.store');
            $router->put('/hotels/{id}',         [HotelController::class, 'apiUpdate'])->name('api.operator.hotels.update');
            $router->delete('/hotels/{id}',      [HotelController::class, 'apiDestroy'])->name('api.operator.hotels.destroy');
            $router->post('/hotels/{id}/rooms',  [HotelController::class, 'apiAddRoom'])->name('api.operator.rooms.store');
            $router->put('/rooms/{id}',          [HotelController::class, 'apiUpdateRoom'])->name('api.operator.rooms.update');
            $router->delete('/rooms/{id}',       [HotelController::class, 'apiDestroyRoom'])->name('api.operator.rooms.destroy');
            $router->post('/rooms/{id}/availability', [AvailabilityController::class, 'apiUpdate'])->name('api.operator.availability.update');

            // Events
            $router->get('/events',              [EventController::class, 'apiOperatorIndex'])->name('api.operator.events');
            $router->post('/events',             [EventController::class, 'apiStore'])->name('api.operator.events.store');
            $router->put('/events/{id}',         [EventController::class, 'apiUpdate'])->name('api.operator.events.update');
            $router->delete('/events/{id}',      [EventController::class, 'apiDestroy'])->name('api.operator.events.destroy');

            // Bookings
            $router->get('/bookings',            [BookingController::class, 'apiOperatorIndex'])->name('api.operator.bookings');
            $router->post('/bookings/{ref}/confirm', [BookingController::class, 'apiConfirm'])->name('api.operator.bookings.confirm');

            // Reviews
            $router->get('/reviews',             [ReviewController::class, 'apiOperatorIndex'])->name('api.operator.reviews');
            $router->post('/reviews/{id}/reply', [ReviewController::class, 'apiReply'])->name('api.operator.reviews.reply');
        });

        // ─────────────────────────────────────────
        // ADMIN API
        // ─────────────────────────────────────────
        $router->group(['prefix' => '/admin', 'middleware' => [AdminMiddleware::class]], function ($r) use (
            $router,
            AdminController, AdminReportController, AdminUserController, AdminApprovalController,
            ReviewController
        ) {
            $router->get('/stats',              [AdminController::class, 'apiStats'])->name('api.admin.stats');
            $router->get('/operators',          [AdminApprovalController::class, 'apiIndex'])->name('api.admin.operators');
            $router->post('/operators/{id}/approve',  [AdminApprovalController::class, 'apiApprove'])->name('api.admin.operators.approve');
            $router->post('/operators/{id}/reject',   [AdminApprovalController::class, 'apiReject'])->name('api.admin.operators.reject');
            $router->post('/operators/{id}/suspend',  [AdminApprovalController::class, 'apiSuspend'])->name('api.admin.operators.suspend');
            $router->get('/users',              [AdminUserController::class, 'apiIndex'])->name('api.admin.users');
            $router->post('/users/{id}/ban',    [AdminUserController::class, 'apiBan'])->name('api.admin.users.ban');
            $router->post('/users/{id}/unban',  [AdminUserController::class, 'apiUnban'])->name('api.admin.users.unban');
            $router->get('/reviews',            [ReviewController::class, 'apiAdminIndex'])->name('api.admin.reviews');
            $router->post('/reviews/{id}/approve', [ReviewController::class, 'apiApprove'])->name('api.admin.reviews.approve');
            $router->post('/reviews/{id}/reject',  [ReviewController::class, 'apiReject'])->name('api.admin.reviews.reject');
            $router->get('/reports/revenue',    [AdminReportController::class, 'apiRevenue'])->name('api.admin.reports.revenue');
            $router->get('/reports/bookings',   [AdminReportController::class, 'apiBookings'])->name('api.admin.reports.bookings');
        });
    });
});