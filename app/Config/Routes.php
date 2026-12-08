<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =========================================================================
// Public Routes (PRD 10.1 & 10.2)
// =========================================================================
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// =========================================================================
// Authentication Routes (FR-001 s.d. FR-004)
// =========================================================================
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout');
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('auth/forgot-password', 'AuthController::sendResetToken');
$routes->get('reset-password/(:segment)', 'AuthController::resetPasswordForm/$1');
$routes->post('auth/reset-password', 'AuthController::processResetPassword');

// =========================================================================
// Customer Portal Routes (PRD 9.2 & 10.2)
// =========================================================================
$routes->group('customer', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'CustomerController::index');
    $routes->get('profile', 'CustomerController::profile');
    $routes->post('profile', 'CustomerController::updateProfile');
    $routes->post('profile/password', 'CustomerController::changePassword');

    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

    $routes->post('payments', 'PaymentController::store');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulateGateway/$1');

    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
});

// =========================================================================
// Admin & Organizer Management Routes (PRD 9.3, 9.4 & 10.2)
// =========================================================================
$routes->group('admin', ['filter' => 'role:admin,organizer'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'DashboardController::admin');

    // Events CRUD (FR-008..015)
    $routes->get('events', 'EventController::adminIndex');
    $routes->get('events/create', 'EventController::create');
    $routes->post('events', 'EventController::store');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->post('events/(:num)/update', 'EventController::update/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->post('events/(:num)/delete', 'EventController::delete/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');

    // Ticket Categories CRUD (FR-018..025)
    $routes->get('tickets', 'TicketController::index');
    $routes->post('tickets', 'TicketController::store');
    $routes->post('tickets/(:num)/update', 'TicketController::update/$1');
    $routes->post('tickets/(:num)/toggle', 'TicketController::toggle/$1');
    $routes->post('tickets/(:num)/delete', 'TicketController::delete/$1');

    // Bookings, Payments, E-Tickets
    $routes->get('bookings', 'BookingController::adminIndex');
    $routes->get('bookings/(:segment)', 'BookingController::adminShow/$1');
    $routes->post('bookings/release-expired', 'BookingController::releaseExpired');

    $routes->get('payments', 'PaymentController::adminIndex');
    $routes->post('payments/(:num)/verify', 'PaymentController::verify/$1');

    $routes->get('etickets', 'ETicketController::adminIndex');
    $routes->get('etickets/(:segment)/pdf', 'ETicketController::pdf/$1');

    // Reports & Export PDF / Excel (FR-061..068)
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export/pdf', 'ReportController::exportPdf');
    $routes->get('reports/export/excel', 'ReportController::exportExcel');

    // QR Check-In (Admin & Organizer juga berhak - PRD Bab 3)
    $routes->get('checkin', 'ValidationController::index');
    $routes->post('checkin/scan', 'ValidationController::scan');
});

// Super Admin Only Routes (Users, Event Categories, Settings)
$routes->group('admin', ['filter' => 'role:admin'], static function (RouteCollection $routes) {
    $routes->get('users', 'UserController::index');
    $routes->post('users', 'UserController::store');
    $routes->post('users/(:num)/update', 'UserController::update/$1');
    $routes->post('users/(:num)/toggle', 'UserController::toggleStatus/$1');
    $routes->post('users/(:num)/delete', 'UserController::delete/$1');
    $routes->post('users/assign-officer', 'UserController::assignOfficer');
    $routes->post('users/remove-officer/(:num)', 'UserController::removeOfficer/$1');

    $routes->get('categories', 'EventCategoryController::index');
    $routes->post('categories', 'EventCategoryController::store');
    $routes->post('categories/(:num)/update', 'EventCategoryController::update/$1');
    $routes->post('categories/(:num)/delete', 'EventCategoryController::delete/$1');

    $routes->get('settings', 'SettingController::index');
    $routes->post('settings', 'SettingController::update');
});

// =========================================================================
// Organizer Dedicated Dashboard Alias
// =========================================================================
$routes->group('organizer', ['filter' => 'role:organizer,admin'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'DashboardController::organizer');
});

// =========================================================================
// Ticket Officer QR Validation Portal (FR-052..060)
// =========================================================================
$routes->group('officer', ['filter' => 'role:officer,organizer,admin'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'DashboardController::officer');
    $routes->get('checkin', 'ValidationController::index');
    $routes->post('checkin/scan', 'ValidationController::scan');
});

// =========================================================================
// Payment Gateway Webhook (Signature-verified, CSRF-exempt - PRD 10.2 & 11.5)
// =========================================================================
$routes->post('webhooks/payment', 'PaymentController::webhook');
